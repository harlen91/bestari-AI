<?php

namespace App\Services;

use App\Exceptions\ManuscriptParsingException;
use PhpOffice\PhpWord\Element\AbstractElement;
use PhpOffice\PhpWord\Element\ListItem;
use PhpOffice\PhpWord\Element\ListItemRun;
use PhpOffice\PhpWord\Element\PreserveText;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\Text;
use PhpOffice\PhpWord\Element\TextBreak;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\Element\Title;
use PhpOffice\PhpWord\IOFactory;
use Smalot\PdfParser\Parser as PdfParser;
use Throwable;

class ManuscriptParserService
{
    public const SECTIONS = [
        'abstract',
        'introduction',
        'methods',
        'results_discussion',
        'conclusion',
        'references',
    ];

    public function parse(string $absolutePath, string $extension): array
    {
        if (! is_file($absolutePath)) {
            throw new ManuscriptParsingException('Berkas naskah tidak ditemukan pada penyimpanan privat.');
        }

        $ext = strtolower(ltrim($extension, '.'));

        $rawText = match ($ext) {
            'pdf' => $this->extractPdfText($absolutePath),
            'docx' => $this->extractDocxText($absolutePath),
            default => throw new ManuscriptParsingException("Format berkas .{$ext} tidak didukung. Gunakan .pdf atau .docx."),
        };

        $normalized = $this->normalizeText($rawText);

        if (mb_strlen($normalized) < 200) {
            throw new ManuscriptParsingException(
                'Teks yang berhasil diekstrak terlalu sedikit (kurang dari 200 karakter). Pastikan PDF bukan hasil pindaian gambar tanpa lapisan teks.'
            );
        }

        $sections = $this->splitIntoImrad($normalized);
        $result = [];

        foreach (self::SECTIONS as $sectionName) {
            $text = trim($sections[$sectionName] ?? '');
            $metadata = [
                'char_count' => mb_strlen($text),
                'word_count' => $text === '' ? 0 : count(preg_split('/\s+/u', $text) ?: []),
            ];

            if ($sectionName === 'references') {
                $metadata = array_merge($metadata, $this->analyzeReferences($text));
            }

            $result[$sectionName] = [
                'raw_text' => $text,
                'extracted_metadata' => $metadata,
            ];
        }

        return $result;
    }

    protected function extractPdfText(string $absolutePath): string
    {
        try {
            $parser = new PdfParser;
            $pdf = $parser->parseFile($absolutePath);

            return $pdf->getText();
        } catch (Throwable $e) {
            throw new ManuscriptParsingException('Gagal membaca berkas PDF: '.$e->getMessage());
        }
    }

    protected function extractDocxText(string $absolutePath): string
    {
        try {
            $phpWord = IOFactory::load($absolutePath);
            $lines = [];

            foreach ($phpWord->getSections() as $section) {
                foreach ($section->getElements() as $element) {
                    $this->extractElementText($element, $lines);
                }
            }

            return implode("\n", $lines);
        } catch (Throwable $e) {
            throw new ManuscriptParsingException('Gagal membaca berkas DOCX: '.$e->getMessage());
        }
    }

    protected function extractElementText(AbstractElement $element, array &$lines): void
    {
        if ($element instanceof Title) {
            $text = $element->getText();
            if (is_string($text)) {
                $lines[] = trim($text);
            } elseif ($text instanceof TextRun) {
                $this->extractElementText($text, $lines);
            }

            return;
        }

        if ($element instanceof Text) {
            $lines[] = $element->getText();

            return;
        }

        if ($element instanceof PreserveText) {
            $parts = $element->getText();
            $lines[] = is_array($parts) ? implode(' ', $parts) : (string) $parts;

            return;
        }

        if ($element instanceof TextBreak) {
            $lines[] = '';

            return;
        }

        if ($element instanceof TextRun || $element instanceof ListItemRun) {
            $buffer = [];
            foreach ($element->getElements() as $child) {
                if ($child instanceof Text) {
                    $buffer[] = $child->getText();
                } elseif ($child instanceof PreserveText) {
                    $parts = $child->getText();
                    $buffer[] = is_array($parts) ? implode(' ', $parts) : (string) $parts;
                }
            }
            $joined = trim(implode('', $buffer));
            if ($joined !== '') {
                $lines[] = $joined;
            }

            return;
        }

        if ($element instanceof ListItem) {
            $textObj = $element->getTextObject();
            if ($textObj instanceof Text) {
                $lines[] = '- '.$textObj->getText();
            }

            return;
        }

        if ($element instanceof Table) {
            foreach ($element->getRows() as $row) {
                $cells = [];
                foreach ($row->getCells() as $cell) {
                    $cellLines = [];
                    foreach ($cell->getElements() as $cellElement) {
                        $this->extractElementText($cellElement, $cellLines);
                    }
                    $cellText = trim(implode(' ', array_filter($cellLines)));
                    if ($cellText !== '') {
                        $cells[] = $cellText;
                    }
                }
                if ($cells !== []) {
                    $lines[] = implode(' | ', $cells);
                }
            }
        }
    }

    protected function normalizeText(string $text): string
    {
        $text = str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $text);
        $text = preg_replace('/[ \t]+/', ' ', $text) ?? $text;
        $text = preg_replace("/\n{3,}/", "\n\n", $text) ?? $text;

        return trim($text);
    }

    protected function splitIntoImrad(string $text): array
    {
        $buckets = array_fill_keys(self::SECTIONS, []);
        $lines = explode("\n", $text);
        $currentSection = 'abstract';
        $detectedSections = 0;

        $patterns = [
            'abstract' => '/^(?:\d+[\.\)]\s*)?(?:abstract|abstrak|intisari)\s*:?$/iu',
            'introduction' => '/^(?:\d+[\.\)]\s*|[IVX]+[\.\)]\s*)?(?:introduction|pendahuluan|latar\s+belakang)\s*:?$/iu',
            'methods' => '/^(?:\d+[\.\)]\s*|[IVX]+[\.\)]\s*)?(?:methods?|methodology|materials?\s+and\s+methods?|research\s+methods?|metode|metodologi|metode\s+penelitian|bahan\s+dan\s+metode)\s*:?$/iu',
            'results_discussion' => '/^(?:\d+[\.\)]\s*|[IVX]+[\.\)]\s*)?(?:results?\s+and\s+discussion|results?|discussion|findings|experimental\s+results?|hasil\s+dan\s+pembahasan|hasil|pembahasan)\s*:?$/iu',
            'conclusion' => '/^(?:\d+[\.\)]\s*|[IVX]+[\.\)]\s*)?(?:conclusions?|concluding\s+remarks|kesimpulan|simpulan(?:\s+dan\s+saran)?|penutup)\s*:?$/iu',
            'references' => '/^(?:\d+[\.\)]\s*|[IVX]+[\.\)]\s*)?(?:references|bibliography|daftar\s+pustaka|rujukan|pustaka)\s*:?$/iu',
        ];

        $seen = [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            $matched = null;

            if ($trimmed !== '' && mb_strlen($trimmed) <= 80) {
                foreach ($patterns as $section => $regex) {
                    if (preg_match($regex, $trimmed) === 1) {
                        $matched = $section;
                        break;
                    }
                }
            }

            if ($matched !== null) {
                $currentSection = $matched;
                if (! isset($seen[$matched])) {
                    $seen[$matched] = true;
                    $detectedSections++;
                }

                continue;
            }

            if ($trimmed !== '') {
                $buckets[$currentSection][] = $trimmed;
            }
        }

        if ($detectedSections < 2) {
            return $this->proportionalFallback($text);
        }

        $result = [];
        foreach (self::SECTIONS as $section) {
            $result[$section] = implode("\n\n", $buckets[$section]);
        }

        return $result;
    }

    protected function proportionalFallback(string $text): array
    {
        $paragraphs = array_values(array_filter(array_map('trim', preg_split("/\n{2,}/", $text) ?: [])));
        $total = count($paragraphs);

        if ($total < 6) {
            $chunks = array_chunk(preg_split('/\s+/u', $text) ?: [], max(1, (int) ceil(str_word_count($text) / 6)));
            $result = [];
            foreach (self::SECTIONS as $index => $section) {
                $result[$section] = isset($chunks[$index]) ? implode(' ', $chunks[$index]) : '';
            }

            return $result;
        }

        $slices = [
            'abstract' => [0, max(1, (int) round($total * 0.1))],
            'introduction' => [max(1, (int) round($total * 0.1)), max(1, (int) round($total * 0.2))],
            'methods' => [max(2, (int) round($total * 0.3)), max(1, (int) round($total * 0.2))],
            'results_discussion' => [max(3, (int) round($total * 0.5)), max(1, (int) round($total * 0.25))],
            'conclusion' => [max(4, (int) round($total * 0.75)), max(1, (int) round($total * 0.1))],
        ];

        $result = [];
        $usedEnd = 0;

        foreach ($slices as $section => [$start, $length]) {
            $safeStart = min($start, max(0, $total - 1));
            $safeLength = max(0, min($length, $total - $safeStart));
            $result[$section] = implode("\n\n", array_slice($paragraphs, $safeStart, $safeLength));
            $usedEnd = max($usedEnd, $safeStart + $safeLength);
        }

        $result['references'] = implode("\n\n", array_slice($paragraphs, min($usedEnd, $total)));

        return $result;
    }

    protected function analyzeReferences(string $referencesText): array
    {
        if (trim($referencesText) === '') {
            return [
                'total_references' => 0,
                'recent_references_2022_2026' => 0,
                'recent_ratio_percent' => 0.0,
                'years_detected' => [],
            ];
        }

        $entries = array_values(array_filter(
            array_map('trim', preg_split("/\n+/u", $referencesText) ?: []),
            fn (string $line): bool => mb_strlen($line) >= 20
        ));

        preg_match_all('/\b(19[5-9]\d|20[0-2]\d)\b/', $referencesText, $matches);
        $years = array_map('intval', $matches[1] ?? []);
        $recentYears = array_filter($years, fn (int $year): bool => $year >= 2022 && $year <= 2026);

        $totalRefs = max(count($entries), count($years) > 0 ? 1 : 0);
        $recentCount = count($recentYears);
        $denominator = max(1, count($years));

        return [
            'total_references' => $totalRefs,
            'total_year_mentions' => count($years),
            'recent_references_2022_2026' => $recentCount,
            'recent_ratio_percent' => count($years) > 0 ? round(($recentCount / $denominator) * 100, 1) : 0.0,
            'years_detected' => array_values(array_slice(array_unique($years), 0, 40)),
        ];
    }
}
