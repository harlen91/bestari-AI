<?php

namespace App\Services;

use Illuminate\Support\Str;

class CitationCrossCheckService
{
    public function analyze(array $sections): array
    {
        $referencesText = trim((string) ($sections['references'] ?? ''));

        $bodyParts = [];
        foreach (['abstract', 'introduction', 'methods', 'results_discussion', 'conclusion'] as $name) {
            $chunk = trim((string) ($sections[$name] ?? ''));
            if ($chunk !== '') {
                $bodyParts[] = $chunk;
            }
        }
        $bodyText = implode("\n\n", $bodyParts);

        $referenceLines = $this->splitReferenceEntries($referencesText);
        if ($referenceLines === [] && $bodyText === '') {
            return $this->emptyResult();
        }

        $numericRefs = $this->extractNumericReferences($referenceLines);
        $numericInText = $this->extractNumericInTextCitations($bodyText);

        $authorYearRefs = $this->extractAuthorYearReferences($referenceLines);
        $authorYearInText = $this->extractAuthorYearInTextCitations($bodyText);

        $useNumeric = ($numericRefs !== [] && $numericInText !== [])
            || ($numericRefs !== [] && count($numericRefs) >= count($authorYearRefs) && $authorYearInText === [])
            || ($numericInText !== [] && $authorYearInText === []);

        if ($useNumeric && ($numericRefs !== [] || $numericInText !== [])) {
            return $this->compareNumeric($numericInText, $numericRefs, count($referenceLines));
        }

        if ($authorYearRefs !== [] || $authorYearInText !== []) {
            return $this->compareAuthorYear($authorYearInText, $authorYearRefs, count($referenceLines));
        }

        return [
            'style' => 'unknown',
            'in_text_count' => 0,
            'reference_count' => count($referenceLines),
            'orphan_citations' => [],
            'uncited_references' => [],
        ];
    }

    protected function emptyResult(): array
    {
        return [
            'style' => 'unknown',
            'in_text_count' => 0,
            'reference_count' => 0,
            'orphan_citations' => [],
            'uncited_references' => [],
        ];
    }

    protected function splitReferenceEntries(string $referencesText): array
    {
        if ($referencesText === '') {
            return [];
        }

        $lines = preg_split("/\r\n|\r|\n/u", $referencesText) ?: [];

        return array_values(array_filter(
            array_map('trim', $lines),
            fn (string $line): bool => mb_strlen($line) >= 15
        ));
    }

    protected function extractNumericReferences(array $lines): array
    {
        $refs = [];

        foreach ($lines as $line) {
            if (preg_match('/^\[(\d{1,3})\]\s*(.+)$/u', $line, $m) === 1) {
                $num = (int) $m[1];
                $refs[$num] = $this->shortenSnippet("[{$num}] {$m[2]}");
            } elseif (preg_match('/^(\d{1,3})[\.\)]\s+([A-Z\p{L}].+)$/u', $line, $m) === 1) {
                $num = (int) $m[1];
                $refs[$num] = $this->shortenSnippet("[{$num}] {$m[2]}");
            }
        }

        ksort($refs);

        return $refs;
    }

    protected function extractNumericInTextCitations(string $bodyText): array
    {
        if ($bodyText === '') {
            return [];
        }

        $numbers = [];

        if (preg_match_all('/\[(\d{1,3}(?:\s*(?:,|;|–|-)\s*\d{1,3})*)\]/u', $bodyText, $matches)) {
            foreach ($matches[1] as $group) {
                $tokens = preg_split('/\s*[,;]\s*/u', trim($group)) ?: [];
                foreach ($tokens as $token) {
                    if (preg_match('/^(\d{1,3})\s*[–-]\s*(\d{1,3})$/u', $token, $range) === 1) {
                        $start = (int) $range[1];
                        $end = (int) $range[2];
                        if ($start > 0 && $end >= $start && ($end - $start) <= 50) {
                            for ($i = $start; $i <= $end; $i++) {
                                $numbers[$i] = true;
                            }
                        }
                    } elseif (ctype_digit($token)) {
                        $num = (int) $token;
                        if ($num > 0 && $num <= 500) {
                            $numbers[$num] = true;
                        }
                    }
                }
            }
        }

        $keys = array_keys($numbers);
        sort($keys);

        return $keys;
    }

    protected function compareNumeric(array $inTextNumbers, array $refMap, int $rawRefCount): array
    {
        $refNumbers = array_keys($refMap);
        $inTextSet = array_flip($inTextNumbers);

        $orphans = [];
        foreach ($inTextNumbers as $num) {
            if (! isset($refMap[$num])) {
                $orphans[] = "[{$num}]";
            }
        }

        $uncited = [];
        foreach ($refNumbers as $num) {
            if (! isset($inTextSet[$num])) {
                $uncited[] = $refMap[$num];
            }
        }

        return [
            'style' => 'numeric',
            'in_text_count' => count($inTextNumbers),
            'reference_count' => $refMap !== [] ? count($refMap) : $rawRefCount,
            'orphan_citations' => array_slice($orphans, 0, 25),
            'uncited_references' => array_slice($uncited, 0, 25),
        ];
    }

    protected function extractAuthorYearReferences(array $lines): array
    {
        $refs = [];

        foreach ($lines as $line) {
            $cleaned = preg_replace('/^(?:\[\d{1,3}\]|\d{1,3}[\.\)])\s+/u', '', $line) ?? $line;

            if (preg_match('/\b((?:19|20)\d{2})[a-z]?\b/u', $cleaned, $yearMatch) !== 1) {
                continue;
            }
            $year = $yearMatch[1];

            if (preg_match('/^([\p{L}][\p{L}\'\-]{1,40})/u', $cleaned, $authorMatch) !== 1) {
                continue;
            }
            $surname = $this->normalizeAuthor($authorMatch[1]);
            if (mb_strlen($surname) < 2) {
                continue;
            }

            $key = "{$surname}_{$year}";
            $refs[$key] = $this->shortenSnippet($cleaned);
        }

        return $refs;
    }

    protected function extractAuthorYearInTextCitations(string $bodyText): array
    {
        if ($bodyText === '') {
            return [];
        }

        $citations = [];

        // Parenthetical citations: (Author, 2024), (Author et al., 2024; Smith & Doe, 2023)
        if (preg_match_all('/\(([^()]{4,180}?(?:19|20)\d{2}[a-z]?[^()]*)\)/u', $bodyText, $parenMatches)) {
            foreach ($parenMatches[1] as $inside) {
                $parts = preg_split('/\s*;\s*/u', trim($inside)) ?: [];
                foreach ($parts as $part) {
                    $part = trim($part);
                    $part = preg_replace('/^(?:see|cf\.|e\.g\.,|i\.e\.,|lihat)\s+/iu', '', $part) ?? $part;

                    if (preg_match('/^([\p{L}][\p{L}\'\-]{1,40})(?:\s+et\s+al\.?|\s+(?:&|and|dan)\s+[\p{L}][\p{L}\'\-]{1,40})?,?\s*((?:19|20)\d{2})[a-z]?/iu', $part, $m) === 1) {
                        $authorRaw = $m[1];
                        $year = $m[2];
                        $key = $this->normalizeAuthor($authorRaw)."_{$year}";
                        $citations[$key] = "({$authorRaw}, {$year})";
                    }
                }
            }
        }

        // Narrative citations: Author (2024), Author et al. (2024), Author and Doe (2023)
        if (preg_match_all('/\b([A-Z\p{Lu}][\p{L}\'\-]{1,40})(?:\s+et\s+al\.?|\s+(?:&|and|dan)\s+[A-Z\p{Lu}][\p{L}\'\-]{1,40})?\s*\(((?:19|20)\d{2})[a-z]?\)/u', $bodyText, $narrMatches, PREG_SET_ORDER)) {
            foreach ($narrMatches as $m) {
                $authorRaw = $m[1];
                $year = $m[2];
                $skipWords = ['tabel', 'table', 'gambar', 'figure', 'fig', 'persamaan', 'equation', 'tahun', 'year', 'sejak', 'since'];
                if (in_array(mb_strtolower($authorRaw), $skipWords, true)) {
                    continue;
                }
                $key = $this->normalizeAuthor($authorRaw)."_{$year}";
                $citations[$key] = "{$authorRaw} ({$year})";
            }
        }

        return $citations;
    }

    protected function compareAuthorYear(array $inTextMap, array $refMap, int $rawRefCount): array
    {
        $orphans = [];
        foreach ($inTextMap as $key => $label) {
            if (! isset($refMap[$key])) {
                $orphans[] = $label;
            }
        }

        $uncited = [];
        foreach ($refMap as $key => $snippet) {
            if (! isset($inTextMap[$key])) {
                $uncited[] = $snippet;
            }
        }

        return [
            'style' => 'author_year',
            'in_text_count' => count($inTextMap),
            'reference_count' => $refMap !== [] ? count($refMap) : $rawRefCount,
            'orphan_citations' => array_slice($orphans, 0, 25),
            'uncited_references' => array_slice($uncited, 0, 25),
        ];
    }

    protected function normalizeAuthor(string $surname): string
    {
        $ascii = Str::ascii($surname);

        return strtolower(preg_replace('/[^a-z]/i', '', $ascii) ?? $ascii);
    }

    protected function shortenSnippet(string $text): string
    {
        $collapsed = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);

        return Str::limit($collapsed, 120);
    }
}
