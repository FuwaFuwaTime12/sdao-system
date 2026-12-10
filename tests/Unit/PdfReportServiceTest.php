<?php

namespace Tests\Unit;

use App\Services\PdfReportService;
use PHPUnit\Framework\TestCase;

class PdfReportServiceTest extends TestCase
{
    private PdfReportService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PdfReportService();
    }

    public function test_single_page_report_generates_valid_pdf_with_content(): void
    {
        $pdf = $this->service->generateTableReport(
            title: 'Enrollment Document Archiving Report',
            subtitle: 'Student Development and Activities Office - NU Laguna',
            meta: [
                'Generated' => 'December 10, 2026',
                'Filter Scope' => 'All Programs',
            ],
            kpis: [
                ['label' => 'Total Students', 'value' => '120', 'sub' => 'Active roster'],
                ['label' => 'Compliance Rate', 'value' => '85%', 'sub' => '102 compliant'],
                ['label' => 'Incomplete', 'value' => '18', 'sub' => 'Needs follow-up'],
                ['label' => 'Archived Files', 'value' => '540', 'sub' => 'Out of 600 expected'],
            ],
            columns: [
                ['label' => 'Student ID', 'width' => 90, 'align' => 'left'],
                ['label' => 'Student Name', 'width' => 180, 'align' => 'left'],
                ['label' => 'Program', 'width' => 150, 'align' => 'left'],
                ['label' => 'Status', 'width' => 120, 'align' => 'right'],
            ],
            rows: [
                ['2024-10001', 'Dela Cruz, Juan', 'BS Computer Science', 'Complete (5/5)'],
                ['2024-10002', 'Santos, Maria Clara', 'BS Information Technology', 'Partial (3/5)'],
            ],
            footerNote: 'Confidential - For SDAO Official Use Only',
            landscape: false
        );

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 612 792]', $pdf);
        $this->assertStringContainsString('NU LAGUNA | SDAOne Portal', $pdf);
        $this->assertStringContainsString('Enrollment Document Archiving Report', $pdf);
        $this->assertStringContainsString('TOTAL STUDENTS', $pdf);
        $this->assertStringContainsString('85%', $pdf);
        $this->assertStringContainsString('Dela Cruz, Juan', $pdf);
        $this->assertStringContainsString('Santos, Maria Clara', $pdf);
        $this->assertStringContainsString('Confidential - For SDAO Official Use Only', $pdf);
        $this->assertStringContainsString('Page 1 of 1', $pdf);
        $this->assertSame(1, preg_match_all('/\/Type \/Page\b/', $pdf));

        $this->assertValidXrefTable($pdf);
    }

    public function test_multi_page_report_paginates_and_repeats_headers(): void
    {
        $rows = [];
        for ($i = 1; $i <= 65; $i++) {
            $rows[] = [
                sprintf('2024-%05d', $i),
                "Student Name {$i}",
                'BS Computer Science',
                $i % 2 === 0 ? 'Complete' : 'Incomplete',
            ];
        }

        $pdf = $this->service->generateTableReport(
            title: 'Multi-Page Compliance Audit',
            subtitle: 'Student Development and Activities Office - NU Laguna',
            meta: ['Scope' => 'Full Cohort'],
            kpis: [
                ['label' => 'Total Records', 'value' => '65'],
            ],
            columns: [
                ['label' => 'Student ID', 'width' => 100],
                ['label' => 'Name', 'width' => 200],
                ['label' => 'Program', 'width' => 140],
                ['label' => 'Compliance', 'width' => 100, 'align' => 'center'],
            ],
            rows: $rows,
            landscape: false
        );

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', $pdf);

        $pageCount = preg_match_all('/\/Type \/Page\b/', $pdf);
        $this->assertGreaterThanOrEqual(2, $pageCount);
        $this->assertStringContainsString("/Count {$pageCount}", $pdf);
        $this->assertStringContainsString("Page 1 of {$pageCount}", $pdf);
        $this->assertStringContainsString("Page 2 of {$pageCount}", $pdf);
        $this->assertStringContainsString('Multi-Page Compliance Audit \\(Continued\\)', $pdf);
        $this->assertStringContainsString('Student Name 1', $pdf);
        $this->assertStringContainsString('Student Name 65', $pdf);

        $this->assertValidXrefTable($pdf);
    }

    public function test_empty_rows_renders_graceful_empty_state(): void
    {
        $pdf = $this->service->generateTableReport(
            title: 'Filtered Archiving Report',
            subtitle: 'NU Laguna SDAO',
            meta: ['Filter' => 'Missing Only'],
            kpis: [],
            columns: [
                ['label' => 'Student ID', 'width' => 120],
                ['label' => 'Student Name', 'width' => 240],
                ['label' => 'Status', 'width' => 180],
            ],
            rows: [],
            footerNote: null,
            landscape: true
        );

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', $pdf);
        $this->assertStringContainsString('/MediaBox [0 0 792 612]', $pdf);
        $this->assertStringContainsString('No records match the selected criteria.', $pdf);
        $this->assertStringContainsString('Page 1 of 1', $pdf);

        $this->assertValidXrefTable($pdf);
    }

    public function test_special_characters_and_unicode_are_escaped_and_transliterated(): void
    {
        $pdf = $this->service->generateTableReport(
            title: 'Special Chars (Test) – Overview • 2026',
            subtitle: 'NU Laguna — SDAO\\Archive',
            meta: ['Notes' => 'Parentheses (a) & backslash \\'],
            kpis: [
                ['label' => 'Budget • PHP', 'value' => '₱50,000', 'sub' => 'Q1 – Q2'],
            ],
            columns: [
                ['label' => 'Item (Code)', 'width' => 180],
                ['label' => 'Description', 'width' => 360],
            ],
            rows: [
                ['(test)', 'Bullet • En-dash – Em-dash — Backslash \\ Niño'],
            ]
        );

        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringEndsWith('%%EOF', $pdf);

        // Escaped PDF parentheses and backslashes
        $this->assertStringContainsString('\\(test\\)', $pdf);
        $this->assertStringContainsString('Special Chars \\(Test\\) - Overview * 2026', $pdf);
        $this->assertStringContainsString('NU Laguna - SDAO\\\\Archive', $pdf);
        $this->assertStringContainsString('PHP 50,000', $pdf);
        $this->assertStringContainsString('Nino', $pdf);

        // Raw non-ASCII bytes should not appear in the generated PDF
        $this->assertSame(0, preg_match('/[^\x09\x0A\x0D\x20-\x7E]/', $pdf));

        $this->assertValidXrefTable($pdf);
    }

    /**
     * Assert that startxref points to the xref table and every object offset points to its exact "N 0 obj" header.
     */
    private function assertValidXrefTable(string $pdf): void
    {
        $this->assertMatchesRegularExpression('/startxref\n(\d+)\n%%EOF$/', $pdf);
        preg_match('/startxref\n(\d+)\n%%EOF$/', $pdf, $matches);
        $xrefOffset = (int) $matches[1];

        $this->assertSame('xref', substr($pdf, $xrefOffset, 4));

        $xrefSection = substr($pdf, $xrefOffset);
        preg_match_all('/^(\d{10}) 00000 n $/m', $xrefSection, $entryMatches);
        $this->assertNotEmpty($entryMatches[1]);

        foreach ($entryMatches[1] as $index => $offsetStr) {
            $objNum = $index + 1;
            $offset = (int) $offsetStr;
            $expectedHeader = $objNum . ' 0 obj';
            $this->assertSame(
                $expectedHeader,
                substr($pdf, $offset, strlen($expectedHeader)),
                "Xref offset for object {$objNum} did not match."
            );
        }
    }
}
