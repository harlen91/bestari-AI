<?php

namespace App\Support;

class VerbatimQuoteValidator
{
    public static function normalize(string $text): string
    {
        $normalized = mb_strtolower(trim($text));
        $normalized = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s+/u', ' ', $normalized) ?? $normalized;

        return trim($normalized);
    }

    public static function isAnchored(string $quote, array $chunkTexts): bool
    {
        $trimmed = trim($quote);
        if (mb_strlen($trimmed) < 15) {
            return false;
        }

        $normalizedQuote = self::normalize($trimmed);
        if ($normalizedQuote === '') {
            return false;
        }

        foreach ($chunkTexts as $text) {
            if (! is_string($text) || trim($text) === '') {
                continue;
            }

            if (mb_stripos($text, $trimmed) !== false) {
                return true;
            }

            if (str_contains(self::normalize($text), $normalizedQuote)) {
                return true;
            }
        }

        return false;
    }

    public static function findBestSection(string $quote, array $chunksBySection, string $fallbackSection): string
    {
        $trimmed = trim($quote);
        $normalizedQuote = self::normalize($trimmed);

        foreach ($chunksBySection as $section => $text) {
            if (! is_string($text) || trim($text) === '') {
                continue;
            }

            if (mb_stripos($text, $trimmed) !== false || ($normalizedQuote !== '' && str_contains(self::normalize($text), $normalizedQuote))) {
                return (string) $section;
            }
        }

        return $fallbackSection;
    }
}
