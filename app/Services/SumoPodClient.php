<?php

namespace App\Services;

use App\Exceptions\SumoPodException;
use Exception;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use JsonException;
use Throwable;

class SumoPodClient
{
    public function chatJson(string $model, string $systemPrompt, string $userPrompt): array
    {
        return $this->chatJsonWithUsage($model, $systemPrompt, $userPrompt)['data'];
    }

    public function resolveEffectiveTimeout(?int $phpMaxExecutionTime = null, ?int $configuredTimeout = null): int
    {
        $configured = max(10, $configuredTimeout ?? (int) config('services.sumopod.timeout', 90));
        $phpLimit = $phpMaxExecutionTime ?? (int) ini_get('max_execution_time');

        if ($phpLimit > 0) {
            return max(10, min($configured, $phpLimit - 5));
        }

        return $configured;
    }

    public function chatJsonWithUsage(string $model, string $systemPrompt, string $userPrompt): array
    {
        $baseUrl = rtrim((string) config('services.sumopod.base_url'), '/');
        $apiKey = (string) config('services.sumopod.api_key');

        if ($baseUrl === '' || $apiKey === '') {
            throw new SumoPodException('Konfigurasi SumoPod API belum lengkap pada server.');
        }

        if (PHP_SAPI !== 'cli' && function_exists('set_time_limit')) {
            $targetLimit = max(30, (int) config('bestari.stage_time_limit', 120));
            $currentLimit = (int) ini_get('max_execution_time');
            if ($currentLimit > 0 && $currentLimit < $targetLimit) {
                @set_time_limit($targetLimit);
            }
        }

        $timeout = $this->resolveEffectiveTimeout();
        $connectTimeout = min(15, $timeout);
        $startedAt = hrtime(true);

        try {
            $request = Http::withToken($apiKey)
                ->acceptJson()
                ->connectTimeout($connectTimeout)
                ->timeout($timeout);

            if ($timeout >= 40) {
                $request = $request->retry(
                    2,
                    500,
                    function (Exception $exception): bool {
                        return $exception instanceof RequestException
                            && in_array($exception->response->status(), [429, 502, 503, 504], true);
                    },
                    false
                );
            }

            $response = $request->post($baseUrl.'/chat/completions', [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => 0.1,
                'response_format' => ['type' => 'json_object'],
            ]);
        } catch (Throwable $e) {
            $message = $e->getMessage();
            if (stripos($message, 'timed out') !== false || stripos($message, 'cURL error 28') !== false) {
                throw new SumoPodException('Permintaan ke model AI melewati batas waktu ('.$timeout.' detik). Silakan klik "Ulangi dari Tahap Gagal" untuk melanjutkan.');
            }

            throw new SumoPodException('Koneksi ke gateway model AI gagal: '.$message);
        }

        $durationMs = (int) round((hrtime(true) - $startedAt) / 1_000_000);

        if (! $response->successful()) {
            throw new SumoPodException('Gateway model AI mengembalikan status HTTP '.$response->status().'.');
        }

        $body = $response->json() ?? [];
        $content = data_get($body, 'choices.0.message.content');

        if (! is_string($content) || trim($content) === '') {
            throw new SumoPodException('Respons model AI kosong atau tidak memuat konten.');
        }

        $cleanJson = $this->stripCodeFences($content);

        try {
            $decoded = json_decode($cleanJson, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new SumoPodException('Respons model AI tidak berformat JSON valid: '.$e->getMessage());
        }

        if (! is_array($decoded)) {
            throw new SumoPodException('Struktur JSON respons model AI bukan objek atau array valid.');
        }

        $promptTokens = max(0, (int) data_get($body, 'usage.prompt_tokens', 0));
        $completionTokens = max(0, (int) data_get($body, 'usage.completion_tokens', 0));
        $totalTokens = max(0, (int) data_get($body, 'usage.total_tokens', $promptTokens + $completionTokens));

        if ($totalTokens === 0 && ($promptTokens > 0 || $completionTokens > 0)) {
            $totalTokens = $promptTokens + $completionTokens;
        }

        return [
            'data' => $decoded,
            'usage' => [
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens' => $totalTokens,
            ],
            'duration_ms' => max(0, $durationMs),
            'model' => $model,
            'estimated_cost_usd' => $this->estimateCostUsd($model, $promptTokens, $completionTokens),
        ];
    }

    public function estimateCostUsd(string $model, int $promptTokens, int $completionTokens): float
    {
        $pricingMap = config('bestari.llm_pricing', []);
        $rate = $pricingMap[$model] ?? $pricingMap['default'] ?? ['input_per_1m' => 0.15, 'output_per_1m' => 0.60];

        $inputCost = ($promptTokens / 1_000_000) * (float) ($rate['input_per_1m'] ?? 0.15);
        $outputCost = ($completionTokens / 1_000_000) * (float) ($rate['output_per_1m'] ?? 0.60);

        return round($inputCost + $outputCost, 6);
    }

    protected function stripCodeFences(string $content): string
    {
        $trimmed = trim($content);

        if (preg_match('/^```(?:json)?\s*(.*?)\s*```$/is', $trimmed, $matches) === 1) {
            return trim($matches[1]);
        }

        return $trimmed;
    }
}
