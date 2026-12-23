<?php

namespace App\Services;

use App\Models\ReviewSession;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;

class DocxReportExporter
{
    public function export(ReviewSession $session): string
    {
        $session->loadMissing(['journalRubric', 'output', 'findings', 'user', 'parentSession']);

        Settings::setOutputEscapingEnabled(true);

        $phpWord = new PhpWord;
        $phpWord->setDefaultFontName('Calibri');
        $phpWord->setDefaultFontSize(10.5);

        $section = $phpWord->addSection([
            'marginTop' => 1134,
            'marginBottom' => 1134,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $section->addText(
            'Laporan Reviu Forensik Bestari.ai',
            ['bold' => true, 'size' => 16, 'color' => '0F4C3A'],
            ['spaceAfter' => 100]
        );

        $section->addText(
            'Dokumen evaluasi mitra bestari terstruktur untuk pengunggahan ke OJS.',
            ['italic' => true, 'size' => 9.5, 'color' => '4B5563'],
            ['spaceAfter' => 240]
        );

        $metaTable = $section->addTable([
            'borderSize' => 6,
            'borderColor' => 'D6D3CD',
            'cellMargin' => 100,
        ]);

        $metaRows = [
            ['Kode Naskah', $session->manuscript_code],
            ['Putaran Reviu', 'Putaran '.$session->round_number.($session->parentSession ? ' (Revisi dari '.$session->parentSession->manuscript_code.')' : '')],
            ['Target Jurnal / Tier', $session->tierLabel()],
            ['Disiplin Ilmu', $session->discipline],
            ['Rubrik Evaluasi', $session->journalRubric?->name ?? 'Rubrik Standar Bestari'],
            ['Rekomendasi Final', $session->recommendationLabel()],
            ['Bahasa Laporan', $session->output_language === 'en' ? 'English' : 'Bahasa Indonesia'],
            ['Tanggal Ekspor', now()->format('d/m/Y H:i')],
            ['Status Zero-Retention', $session->isPurged() ? 'Naskah telah di-purge' : 'Tersimpan sementara'],
        ];

        if (filled($session->user?->institution)) {
            $metaRows[] = ['Institusi Reviewer', (string) $session->user->institution];
        }

        foreach ($metaRows as [$label, $value]) {
            $metaTable->addRow();
            $metaTable->addCell(3200, ['bgColor' => 'F3F0EA'])->addText($label, ['bold' => true, 'size' => 9.5, 'color' => '1A1F24']);
            $metaTable->addCell(6000)->addText((string) $value, ['size' => 9.5, 'color' => '1A1F24']);
        }

        $section->addTextBreak(1);
        $section->addText(
            '1. Penilaian Rubrik OJS',
            ['bold' => true, 'size' => 13, 'color' => '1E3A5F'],
            ['spaceBefore' => 160, 'spaceAfter' => 120]
        );

        $scores = $session->output?->rubric_scores ?? [];
        if (is_array($scores) && $scores !== []) {
            $rubricTable = $section->addTable([
                'borderSize' => 6,
                'borderColor' => 'D6D3CD',
                'cellMargin' => 90,
            ]);

            $rubricTable->addRow();
            $rubricTable->addCell(2800, ['bgColor' => '1E3A5F'])->addText('Kriteria', ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF']);
            $rubricTable->addCell(1400, ['bgColor' => '1E3A5F'])->addText('Skor', ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF'], ['alignment' => Jc::CENTER]);
            $rubricTable->addCell(5000, ['bgColor' => '1E3A5F'])->addText('Justifikasi Reviewer', ['bold' => true, 'size' => 9.5, 'color' => 'FFFFFF']);

            foreach ($scores as $row) {
                $rubricTable->addRow();
                $rubricTable->addCell(2800)->addText((string) ($row['label'] ?? '-'), ['bold' => true, 'size' => 9.5]);
                $rubricTable->addCell(1400)->addText(
                    ((string) ($row['score'] ?? '-')).' / '.((string) ($row['max_score'] ?? 5)),
                    ['bold' => true, 'size' => 9.5, 'color' => '0F4C3A'],
                    ['alignment' => Jc::CENTER]
                );
                $rubricTable->addCell(5000)->addText((string) ($row['justification'] ?? '-'), ['size' => 9.5]);
            }
        } else {
            $section->addText('Belum ada skor rubrik yang tersimpan.', ['italic' => true, 'color' => '4B5563']);
        }

        $section->addTextBreak(1);
        $section->addText(
            '2. Comments to Author',
            ['bold' => true, 'size' => 13, 'color' => '1E3A5F'],
            ['spaceBefore' => 160, 'spaceAfter' => 120]
        );

        $this->renderMarkdownIntoSection($section, (string) ($session->output?->comments_to_author ?? ''));

        $includedFindings = $session->findings->where('is_included_in_report', true);
        if ($includedFindings->isNotEmpty()) {
            $section->addTextBreak(1);
            $section->addText(
                'Lampiran Temuan Terpilih (Verbatim-Anchored)',
                ['bold' => true, 'size' => 11.5, 'color' => '0F4C3A'],
                ['spaceBefore' => 140, 'spaceAfter' => 100]
            );

            foreach ($includedFindings as $index => $finding) {
                $num = $index + 1;
                $tags = array_filter([
                    $finding->severityLabel(),
                    $finding->pillarLabel(),
                    $finding->section_reference,
                    $finding->is_deterministic ? 'Deterministik' : null,
                    $finding->resolutionLabel(),
                ]);
                $section->addText(
                    "{$num}. [".implode(' | ', $tags).']',
                    ['bold' => true, 'size' => 9.5, 'color' => '1A1F24'],
                    ['spaceBefore' => 80, 'spaceAfter' => 40]
                );
                if (filled($finding->verbatim_quote)) {
                    $section->addText(
                        'Kutipan: "'.$finding->verbatim_quote.'"',
                        ['italic' => true, 'size' => 9, 'color' => '4B5563'],
                        ['leftIndent' => 280, 'spaceAfter' => 40]
                    );
                }
                $section->addText(
                    (string) ($finding->suggested_comment ?: $finding->forensic_analysis),
                    ['size' => 9.5, 'color' => '1A1F24'],
                    ['leftIndent' => 280, 'spaceAfter' => 60]
                );
            }
        }

        $confidentialSection = $phpWord->addSection([
            'marginTop' => 1134,
            'marginBottom' => 1134,
            'marginLeft' => 1134,
            'marginRight' => 1134,
        ]);

        $confidentialSection->addText(
            '3. Confidential Comments to Editor',
            ['bold' => true, 'size' => 13, 'color' => 'B45309'],
            ['spaceAfter' => 80]
        );
        $confidentialSection->addText(
            'RAHASIA: Bagian ini hanya untuk Editor Jurnal dan tidak dibagikan kepada penulis.',
            ['bold' => true, 'italic' => true, 'size' => 9, 'color' => 'B45309'],
            ['spaceAfter' => 160]
        );

        $this->renderMarkdownIntoSection($confidentialSection, (string) ($session->output?->confidential_to_editor ?? ''));

        $exportDir = storage_path('app/private/exports');
        File::ensureDirectoryExists($exportDir);

        $filename = 'bestari-review-'.Str::slug($session->manuscript_code).'-'.now()->format('Ymd-His').'.docx';
        $fullPath = $exportDir.DIRECTORY_SEPARATOR.$filename;

        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($fullPath);

        return $fullPath;
    }

    protected function renderMarkdownIntoSection($section, string $markdown): void
    {
        $content = trim($markdown);
        if ($content === '') {
            $section->addText('Belum ada isi laporan pada bagian ini.', ['italic' => true, 'color' => '4B5563']);

            return;
        }

        $lines = preg_split("/\r\n|\r|\n/", $content) ?: [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                $section->addTextBreak(1);

                continue;
            }

            if (preg_match('/^###\s+(.+)$/', $trimmed, $m) === 1) {
                $section->addText($this->stripInlineMarkdown($m[1]), ['bold' => true, 'size' => 10.5, 'color' => '1A1F24'], ['spaceBefore' => 100, 'spaceAfter' => 40]);
            } elseif (preg_match('/^##\s+(.+)$/', $trimmed, $m) === 1) {
                $section->addText($this->stripInlineMarkdown($m[1]), ['bold' => true, 'size' => 11.5, 'color' => '0F4C3A'], ['spaceBefore' => 120, 'spaceAfter' => 60]);
            } elseif (preg_match('/^#\s+(.+)$/', $trimmed, $m) === 1) {
                $section->addText($this->stripInlineMarkdown($m[1]), ['bold' => true, 'size' => 12.5, 'color' => '1E3A5F'], ['spaceBefore' => 140, 'spaceAfter' => 80]);
            } elseif (preg_match('/^[-*]\s+(.+)$/', $trimmed, $m) === 1) {
                $section->addListItem($this->stripInlineMarkdown($m[1]), 0, ['size' => 10]);
            } else {
                $section->addText($this->stripInlineMarkdown($trimmed), ['size' => 10, 'color' => '1A1F24'], ['spaceAfter' => 70]);
            }
        }
    }

    protected function stripInlineMarkdown(string $text): string
    {
        $text = preg_replace('/\*\*(.+?)\*\*/', '$1', $text) ?? $text;
        $text = preg_replace('/__(.+?)__/', '$1', $text) ?? $text;
        $text = preg_replace('/`(.+?)`/', '$1', $text) ?? $text;

        return trim($text);
    }
}
