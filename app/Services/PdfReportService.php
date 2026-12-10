<?php

namespace App\Services;

class PdfReportService
{
    private const PORTRAIT_WIDTH = 612.0;
    private const PORTRAIT_HEIGHT = 792.0;
    private const LANDSCAPE_WIDTH = 792.0;
    private const LANDSCAPE_HEIGHT = 612.0;

    private const MARGIN_X = 36.0;
    private const FOOTER_LINE_Y = 36.0;
    private const FOOTER_TEXT_Y = 22.0;
    private const TABLE_BOTTOM_Y = 48.0;

    private const COLOR_NAVY = '0.106 0.141 0.325';       // #1b2453
    private const COLOR_GOLD = '0.961 0.651 0.137';       // #f5a623
    private const COLOR_META_BG = '0.945 0.961 0.976';    // #f1f5f9
    private const COLOR_ZEBRA = '0.973 0.980 0.988';      // #f8fafc
    private const COLOR_WHITE = '1.000 1.000 1.000';      // #ffffff
    private const COLOR_BORDER = '0.886 0.910 0.941';     // #e2e8f0
    private const COLOR_BORDER_DARK = '0.796 0.835 0.882'; // #cbd5e1
    private const COLOR_TEXT_PRIMARY = '0.059 0.090 0.165'; // #0f172a
    private const COLOR_TEXT_SECONDARY = '0.278 0.333 0.412'; // #475569
    private const COLOR_TEXT_MUTED = '0.392 0.455 0.545'; // #64748b
    private const COLOR_HEADER_SUB = '0.847 0.878 0.941'; // #d8e0f0

    /**
     * Generate a multi-page institutional NU Laguna SDAO PDF report (Letter 612x792 or Landscape 792x612).
     *
     * @param string $title Main report title (e.g. "Enrollment Document Archiving Report")
     * @param string $subtitle Subtitle (e.g. "Student Development and Activities Office - NU Laguna")
     * @param array<string, string> $meta Key-value metadata (e.g. ['Generated' => '...', 'Filter Scope' => '...'])
     * @param array<int, array{label: string, value: string, sub?: string}> $kpis Up to 4 KPI summary cards
     * @param array<int, array{label: string, width: float, align?: string}> $columns Table columns (widths sum to printable width)
     * @param array<int, array<int, string>> $rows Table rows matching $columns order
     * @param string|null $footerNote Optional footer compliance/provenance note
     * @param bool $landscape Use landscape (792x612) if true, portrait (612x792) if false
     * @return string Raw binary PDF-1.4 bytes
     */
    public function generateTableReport(
        string $title,
        string $subtitle,
        array $meta = [],
        array $kpis = [],
        array $columns = [],
        array $rows = [],
        ?string $footerNote = null,
        bool $landscape = false
    ): string {
        $pageWidth = $landscape ? self::LANDSCAPE_WIDTH : self::PORTRAIT_WIDTH;
        $pageHeight = $landscape ? self::LANDSCAPE_HEIGHT : self::PORTRAIT_HEIGHT;
        $printableWidth = $pageWidth - (self::MARGIN_X * 2);

        $normalizedColumns = $this->normalizeColumns($columns, $printableWidth);

        $pages = [];
        $currentStream = '';
        $cursorY = $pageHeight;

        // Page 1 banner
        $cursorY = $this->drawFirstPageHeader($currentStream, $pageWidth, $pageHeight, $printableWidth, $title, $subtitle);

        // Metadata strip (Page 1)
        if (! empty($meta)) {
            $cursorY = $this->drawMetaStrip($currentStream, $printableWidth, $cursorY, $meta, $landscape);
        }

        // KPI summary cards (Page 1)
        if (! empty($kpis)) {
            $cursorY = $this->drawKpiCards($currentStream, $printableWidth, $cursorY, array_slice(array_values($kpis), 0, 4));
        }

        // Table section
        if (! empty($normalizedColumns)) {
            // Ensure enough space for table header + at least one row
            if ($cursorY - 48.0 < self::TABLE_BOTTOM_Y) {
                $pages[] = $currentStream;
                $currentStream = '';
                $cursorY = $this->drawContinuationHeader($currentStream, $pageWidth, $pageHeight, $printableWidth, $title);
            }

            $cursorY = $this->drawTableHeader($currentStream, $printableWidth, $cursorY, $normalizedColumns);

            if (empty($rows)) {
                $cursorY = $this->drawEmptyState($currentStream, $printableWidth, $cursorY);
            } else {
                foreach (array_values($rows) as $rowIndex => $row) {
                    $cellLines = [];
                    $maxLinesInRow = 1;

                    foreach ($normalizedColumns as $colIndex => $col) {
                        $rawValue = isset($row[$colIndex]) ? (string) $row[$colIndex] : '';
                        $cellMaxWidth = max(12.0, $col['width'] - 12.0);
                        $lines = $this->wrapText($rawValue, $cellMaxWidth, 8.0, false, 2);
                        $cellLines[$colIndex] = $lines;
                        $maxLinesInRow = max($maxLinesInRow, count($lines));
                    }

                    $lineHeight = 10.5;
                    $rowHeight = ($maxLinesInRow * $lineHeight) + 9.5;

                    if ($cursorY - $rowHeight < self::TABLE_BOTTOM_Y) {
                        $pages[] = $currentStream;
                        $currentStream = '';
                        $cursorY = $this->drawContinuationHeader($currentStream, $pageWidth, $pageHeight, $printableWidth, $title);
                        $cursorY = $this->drawTableHeader($currentStream, $printableWidth, $cursorY, $normalizedColumns);
                    }

                    $cursorY = $this->drawTableRow(
                        $currentStream,
                        $printableWidth,
                        $cursorY,
                        $rowHeight,
                        $lineHeight,
                        $normalizedColumns,
                        $cellLines,
                        $rowIndex % 2 === 1
                    );
                }
            }
        } elseif (empty($rows)) {
            $cursorY = $this->drawEmptyState($currentStream, $printableWidth, $cursorY);
        }

        $pages[] = $currentStream;

        // Append footer with "Page X of Y" to every page
        $totalPages = count($pages);
        $resolvedFooter = ($footerNote !== null && trim($footerNote) !== '')
            ? $footerNote
            : 'NU Laguna - Student Development and Activities Office (SDAOne)';

        foreach ($pages as $index => &$stream) {
            $this->drawFooter($stream, $pageWidth, $printableWidth, $resolvedFooter, $index + 1, $totalPages);
        }
        unset($stream);

        return $this->compilePdf($pages, $pageWidth, $pageHeight, $title);
    }

    private function drawFirstPageHeader(
        string &$stream,
        float $pageWidth,
        float $pageHeight,
        float $printableWidth,
        string $title,
        string $subtitle
    ): float {
        $bannerHeight = 76.0;
        $accentHeight = 4.0;
        $bannerBottomY = $pageHeight - $bannerHeight;
        $accentBottomY = $bannerBottomY - $accentHeight;

        // Navy top banner
        $stream .= $this->rectFill(0.0, $bannerBottomY, $pageWidth, $bannerHeight, self::COLOR_NAVY);
        // Gold accent bar
        $stream .= $this->rectFill(0.0, $accentBottomY, $pageWidth, $accentHeight, self::COLOR_GOLD);

        // Institutional brand kicker
        $stream .= $this->drawText(
            'NU LAGUNA | SDAOne Portal',
            self::MARGIN_X,
            $pageHeight - 23.0,
            8.5,
            'F2',
            self::COLOR_GOLD
        );

        // Main report title
        $fittedTitle = $this->truncateText($title, $printableWidth, 16.0, true);
        $stream .= $this->drawText(
            $fittedTitle,
            self::MARGIN_X,
            $pageHeight - 45.0,
            16.0,
            'F2',
            self::COLOR_WHITE
        );

        // Subtitle
        $fittedSubtitle = $this->truncateText($subtitle, $printableWidth, 9.5, false);
        $stream .= $this->drawText(
            $fittedSubtitle,
            self::MARGIN_X,
            $pageHeight - 62.0,
            9.5,
            'F1',
            self::COLOR_HEADER_SUB
        );

        return $accentBottomY - 12.0;
    }

    private function drawContinuationHeader(
        string &$stream,
        float $pageWidth,
        float $pageHeight,
        float $printableWidth,
        string $title
    ): float {
        $bannerHeight = 44.0;
        $accentHeight = 3.0;
        $bannerBottomY = $pageHeight - $bannerHeight;
        $accentBottomY = $bannerBottomY - $accentHeight;

        $stream .= $this->rectFill(0.0, $bannerBottomY, $pageWidth, $bannerHeight, self::COLOR_NAVY);
        $stream .= $this->rectFill(0.0, $accentBottomY, $pageWidth, $accentHeight, self::COLOR_GOLD);

        $stream .= $this->drawText(
            'NU LAGUNA | SDAOne Portal',
            self::MARGIN_X,
            $pageHeight - 17.0,
            7.5,
            'F2',
            self::COLOR_GOLD
        );

        $contTitle = $this->truncateText($title . ' (Continued)', $printableWidth, 11.5, true);
        $stream .= $this->drawText(
            $contTitle,
            self::MARGIN_X,
            $pageHeight - 33.0,
            11.5,
            'F2',
            self::COLOR_WHITE
        );

        return $accentBottomY - 12.0;
    }

    /**
     * @param array<string, string> $meta
     */
    private function drawMetaStrip(
        string &$stream,
        float $printableWidth,
        float $cursorY,
        array $meta,
        bool $landscape
    ): float {
        $items = [];
        foreach ($meta as $key => $value) {
            $items[] = [
                'key' => (string) $key,
                'value' => (string) $value,
            ];
        }

        $cols = $landscape ? 3 : 2;
        if (count($items) === 1) {
            $cols = 1;
        }

        $rowsCount = (int) ceil(count($items) / $cols);
        $rowHeight = 15.0;
        $paddingY = 7.0;
        $boxHeight = ($rowsCount * $rowHeight) + ($paddingY * 2) - 2.0;
        $boxBottomY = $cursorY - $boxHeight;

        $stream .= $this->rectFill(self::MARGIN_X, $boxBottomY, $printableWidth, $boxHeight, self::COLOR_META_BG);
        $stream .= $this->rectStroke(self::MARGIN_X, $boxBottomY, $printableWidth, $boxHeight, self::COLOR_BORDER, 0.75);

        $colWidth = ($printableWidth - 16.0) / $cols;

        foreach ($items as $idx => $item) {
            $colIdx = $idx % $cols;
            $rowIdx = intdiv($idx, $cols);
            $x = self::MARGIN_X + 8.0 + ($colIdx * $colWidth);
            $y = $cursorY - $paddingY - 9.0 - ($rowIdx * $rowHeight);

            $label = strtoupper($item['key']) . ': ';
            $labelWidth = $this->estimateTextWidth($label, 7.5, true);
            $valueMaxWidth = max(24.0, $colWidth - $labelWidth - 8.0);
            $value = $this->truncateText($item['value'], $valueMaxWidth, 8.0, false);

            $stream .= $this->drawText($label, $x, $y, 7.5, 'F2', self::COLOR_TEXT_MUTED);
            $stream .= $this->drawText($value, $x + $labelWidth, $y, 8.0, 'F1', self::COLOR_TEXT_PRIMARY);
        }

        return $boxBottomY - 10.0;
    }

    /**
     * @param array<int, array{label: string, value: string, sub?: string}> $kpis
     */
    private function drawKpiCards(
        string &$stream,
        float $printableWidth,
        float $cursorY,
        array $kpis
    ): float {
        $count = count($kpis);
        if ($count === 0) {
            return $cursorY;
        }

        $gap = 10.0;
        $cardWidth = ($printableWidth - ($gap * ($count - 1))) / $count;
        $cardHeight = 54.0;
        $cardBottomY = $cursorY - $cardHeight;

        foreach ($kpis as $idx => $kpi) {
            $x = self::MARGIN_X + ($idx * ($cardWidth + $gap));
            $accentColor = ($idx === 0) ? self::COLOR_GOLD : self::COLOR_NAVY;

            // Card background & border
            $stream .= $this->rectFill($x, $cardBottomY, $cardWidth, $cardHeight, self::COLOR_WHITE);
            $stream .= $this->rectStroke($x, $cardBottomY, $cardWidth, $cardHeight, self::COLOR_BORDER_DARK, 0.75);
            // Top accent strip
            $stream .= $this->rectFill($x, $cursorY - 3.0, $cardWidth, 3.0, $accentColor);

            $innerWidth = max(20.0, $cardWidth - 16.0);

            // Label
            $label = $this->truncateText(strtoupper((string) ($kpi['label'] ?? '')), $innerWidth, 7.0, true);
            $stream .= $this->drawText($label, $x + 8.0, $cursorY - 15.0, 7.0, 'F2', self::COLOR_TEXT_MUTED);

            // Primary value
            $value = $this->truncateText((string) ($kpi['value'] ?? ''), $innerWidth, 14.5, true);
            $stream .= $this->drawText($value, $x + 8.0, $cursorY - 34.0, 14.5, 'F2', self::COLOR_NAVY);

            // Optional subtext
            if (isset($kpi['sub']) && trim((string) $kpi['sub']) !== '') {
                $sub = $this->truncateText((string) $kpi['sub'], $innerWidth, 7.0, false);
                $stream .= $this->drawText($sub, $x + 8.0, $cursorY - 46.5, 7.0, 'F1', self::COLOR_TEXT_SECONDARY);
            }
        }

        return $cardBottomY - 12.0;
    }

    /**
     * @param array<int, array{label: string, width: float, align: string}> $columns
     */
    private function drawTableHeader(
        string &$stream,
        float $printableWidth,
        float $cursorY,
        array $columns
    ): float {
        $headerHeight = 23.0;
        $headerBottomY = $cursorY - $headerHeight;

        $stream .= $this->rectFill(self::MARGIN_X, $headerBottomY, $printableWidth, $headerHeight, self::COLOR_NAVY);

        $x = self::MARGIN_X;
        $textY = $headerBottomY + 8.0;

        foreach ($columns as $col) {
            $cellMaxWidth = max(12.0, $col['width'] - 12.0);
            $label = $this->truncateText($col['label'], $cellMaxWidth, 8.0, true);
            $textX = $this->alignedX($x, $col['width'], $label, 8.0, true, $col['align']);

            $stream .= $this->drawText($label, $textX, $textY, 8.0, 'F2', self::COLOR_WHITE);
            $x += $col['width'];
        }

        return $headerBottomY;
    }

    /**
     * @param array<int, array{label: string, width: float, align: string}> $columns
     * @param array<int, array<int, string>> $cellLines
     */
    private function drawTableRow(
        string &$stream,
        float $printableWidth,
        float $cursorY,
        float $rowHeight,
        float $lineHeight,
        array $columns,
        array $cellLines,
        bool $isZebra
    ): float {
        $rowBottomY = $cursorY - $rowHeight;

        if ($isZebra) {
            $stream .= $this->rectFill(self::MARGIN_X, $rowBottomY, $printableWidth, $rowHeight, self::COLOR_ZEBRA);
        }

        // Bottom horizontal divider & outer vertical borders
        $stream .= $this->drawLine(self::MARGIN_X, $rowBottomY, self::MARGIN_X + $printableWidth, $rowBottomY, self::COLOR_BORDER, 0.5);
        $stream .= $this->drawLine(self::MARGIN_X, $cursorY, self::MARGIN_X, $rowBottomY, self::COLOR_BORDER, 0.5);
        $stream .= $this->drawLine(self::MARGIN_X + $printableWidth, $cursorY, self::MARGIN_X + $printableWidth, $rowBottomY, self::COLOR_BORDER, 0.5);

        $x = self::MARGIN_X;
        $firstLineY = $cursorY - 12.0;

        foreach ($columns as $colIndex => $col) {
            $lines = $cellLines[$colIndex] ?? [''];
            foreach ($lines as $lineIdx => $lineText) {
                if ($lineText === '') {
                    continue;
                }
                $textY = $firstLineY - ($lineIdx * $lineHeight);
                $textX = $this->alignedX($x, $col['width'], $lineText, 8.0, false, $col['align']);
                $stream .= $this->drawText($lineText, $textX, $textY, 8.0, 'F1', self::COLOR_TEXT_PRIMARY);
            }
            $x += $col['width'];
        }

        return $rowBottomY;
    }

    private function drawEmptyState(string &$stream, float $printableWidth, float $cursorY): float
    {
        $boxHeight = 36.0;
        $boxBottomY = $cursorY - $boxHeight;
        $message = 'No records match the selected criteria.';

        $stream .= $this->rectFill(self::MARGIN_X, $boxBottomY, $printableWidth, $boxHeight, self::COLOR_ZEBRA);
        $stream .= $this->rectStroke(self::MARGIN_X, $boxBottomY, $printableWidth, $boxHeight, self::COLOR_BORDER, 0.75);

        $textX = $this->alignedX(self::MARGIN_X, $printableWidth, $message, 9.5, false, 'center');
        $stream .= $this->drawText($message, $textX, $boxBottomY + 14.0, 9.5, 'F3', self::COLOR_TEXT_MUTED);

        return $boxBottomY;
    }

    private function drawFooter(
        string &$stream,
        float $pageWidth,
        float $printableWidth,
        string $footerNote,
        int $pageNum,
        int $totalPages
    ): void {
        $stream .= $this->drawLine(
            self::MARGIN_X,
            self::FOOTER_LINE_Y,
            $pageWidth - self::MARGIN_X,
            self::FOOTER_LINE_Y,
            self::COLOR_BORDER_DARK,
            0.6
        );

        $pageLabel = sprintf('Page %d of %d', $pageNum, $totalPages);
        $pageLabelWidth = $this->estimateTextWidth($pageLabel, 8.0, true);
        $noteMaxWidth = max(60.0, $printableWidth - $pageLabelWidth - 16.0);
        $fittedNote = $this->truncateText($footerNote, $noteMaxWidth, 7.5, false);

        $stream .= $this->drawText($fittedNote, self::MARGIN_X, self::FOOTER_TEXT_Y, 7.5, 'F1', self::COLOR_TEXT_MUTED);
        $stream .= $this->drawText(
            $pageLabel,
            $pageWidth - self::MARGIN_X - $pageLabelWidth,
            self::FOOTER_TEXT_Y,
            8.0,
            'F2',
            self::COLOR_TEXT_SECONDARY
        );
    }

    /**
     * Normalize column definitions so widths always fit the printable width cleanly.
     *
     * @param array<int, array{label: string, width: float, align?: string}> $columns
     * @return array<int, array{label: string, width: float, align: string}>
     */
    private function normalizeColumns(array $columns, float $printableWidth): array
    {
        if (empty($columns)) {
            return [];
        }

        $columns = array_values($columns);
        $totalWidth = 0.0;
        foreach ($columns as $col) {
            $totalWidth += max(0.0, (float) ($col['width'] ?? 0.0));
        }

        $normalized = [];
        $count = count($columns);

        foreach ($columns as $col) {
            $rawWidth = max(0.0, (float) ($col['width'] ?? 0.0));
            if ($totalWidth <= 0.0) {
                $width = $printableWidth / $count;
            } elseif (abs($totalWidth - $printableWidth) > 0.5) {
                $width = ($rawWidth / $totalWidth) * $printableWidth;
            } else {
                $width = $rawWidth;
            }

            $align = strtolower((string) ($col['align'] ?? 'left'));
            if (! in_array($align, ['left', 'center', 'right'], true)) {
                $align = 'left';
            }

            $normalized[] = [
                'label' => (string) ($col['label'] ?? ''),
                'width' => $width,
                'align' => $align,
            ];
        }

        return $normalized;
    }

    /**
     * Compile content streams into a valid PDF 1.4 binary document with accurate xref offsets.
     *
     * @param array<int, string> $pages
     */
    private function compilePdf(array $pages, float $pageWidth, float $pageHeight, string $title): string
    {
        $objects = [];
        $pageObjectNumbers = [];

        // Reserve 1 = Catalog, 2 = Pages, 3 = F1, 4 = F2, 5 = F3
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = ''; // populated after page objects are created
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';

        $nextObjNum = 6;
        $widthStr = $this->fmt($pageWidth);
        $heightStr = $this->fmt($pageHeight);

        foreach ($pages as $stream) {
            $pageObjNum = $nextObjNum++;
            $contentObjNum = $nextObjNum++;
            $pageObjectNumbers[] = $pageObjNum;

            $objects[$pageObjNum] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>',
                $widthStr,
                $heightStr,
                $contentObjNum
            );

            $objects[$contentObjNum] = sprintf(
                "<< /Length %d >>\nstream\n%sendstream",
                strlen($stream),
                $stream
            );
        }

        $kidsRef = implode(' ', array_map(static fn (int $num): string => $num . ' 0 R', $pageObjectNumbers));
        $objects[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', $kidsRef, count($pageObjectNumbers));

        $infoObjNum = $nextObjNum++;
        $objects[$infoObjNum] = sprintf(
            '<< /Title (%s) /Creator (SDAOne Portal) /Producer (NU Laguna SDAO PdfReportService) >>',
            $this->escapePdfString($title)
        );

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }

        $totalObjects = count($objects) + 1;
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . $totalObjects . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i < $totalObjects; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= sprintf(
            "trailer\n<< /Size %d /Root 1 0 R /Info %d 0 R >>\nstartxref\n%d\n%%%%EOF",
            $totalObjects,
            $infoObjNum,
            $xrefOffset
        );

        return $pdf;
    }

    private function rectFill(float $x, float $y, float $w, float $h, string $rgb): string
    {
        return sprintf(
            "%s rg %s %s %s %s re f\n",
            $rgb,
            $this->fmt($x),
            $this->fmt($y),
            $this->fmt($w),
            $this->fmt($h)
        );
    }

    private function rectStroke(float $x, float $y, float $w, float $h, string $rgb, float $lineWidth): string
    {
        return sprintf(
            "%s RG %s w %s %s %s %s re S\n",
            $rgb,
            $this->fmt($lineWidth),
            $this->fmt($x),
            $this->fmt($y),
            $this->fmt($w),
            $this->fmt($h)
        );
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2, string $rgb, float $lineWidth): string
    {
        return sprintf(
            "%s RG %s w %s %s m %s %s l S\n",
            $rgb,
            $this->fmt($lineWidth),
            $this->fmt($x1),
            $this->fmt($y1),
            $this->fmt($x2),
            $this->fmt($y2)
        );
    }

    private function drawText(string $text, float $x, float $y, float $fontSize, string $fontKey, string $rgb): string
    {
        return sprintf(
            "BT /%s %s Tf %s rg %s %s Td (%s) Tj ET\n",
            $fontKey,
            $this->fmt($fontSize),
            $rgb,
            $this->fmt($x),
            $this->fmt($y),
            $this->escapePdfString($text)
        );
    }

    private function alignedX(
        float $colX,
        float $colWidth,
        string $text,
        float $fontSize,
        bool $bold,
        string $align
    ): float {
        $padding = 6.0;
        $textWidth = $this->estimateTextWidth($text, $fontSize, $bold);

        if ($align === 'right') {
            return max($colX + $padding, $colX + $colWidth - $padding - $textWidth);
        }

        if ($align === 'center') {
            return max($colX + $padding, $colX + (($colWidth - $textWidth) / 2.0));
        }

        return $colX + $padding;
    }

    /**
     * Wrap text into at most $maxLines lines within $maxWidth, truncating the final line with "..." if needed.
     *
     * @return array<int, string>
     */
    private function wrapText(string $text, float $maxWidth, float $fontSize, bool $bold = false, int $maxLines = 2): array
    {
        $clean = $this->sanitizeText($text);
        if ($clean === '') {
            return [''];
        }

        if ($this->estimateTextWidth($clean, $fontSize, $bold) <= $maxWidth) {
            return [$clean];
        }

        $words = preg_split('/\s+/', $clean, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $lines = [];
        $currentLine = '';

        foreach ($words as $index => $word) {
            $candidate = ($currentLine === '') ? $word : ($currentLine . ' ' . $word);

            if ($this->estimateTextWidth($candidate, $fontSize, $bold) <= $maxWidth) {
                $currentLine = $candidate;
                continue;
            }

            if ($currentLine !== '') {
                if (count($lines) + 1 >= $maxLines) {
                    $remaining = implode(' ', array_slice($words, $index));
                    $lines[] = $this->truncateText($currentLine . ' ' . $remaining, $maxWidth, $fontSize, $bold);

                    return $lines;
                }
                $lines[] = $this->truncateText($currentLine, $maxWidth, $fontSize, $bold);
                $currentLine = $word;
            } else {
                // Single word wider than maxWidth
                if (count($lines) + 1 >= $maxLines) {
                    $lines[] = $this->truncateText($word, $maxWidth, $fontSize, $bold);

                    return $lines;
                }
                $chunk = $this->takeFittingPrefix($word, $maxWidth, $fontSize, $bold);
                $lines[] = $chunk;
                $currentLine = substr($word, strlen($chunk));
            }
        }

        if ($currentLine !== '') {
            if (count($lines) >= $maxLines) {
                $lines[$maxLines - 1] = $this->truncateText($lines[$maxLines - 1] . ' ' . $currentLine, $maxWidth, $fontSize, $bold);
            } else {
                $lines[] = $this->truncateText($currentLine, $maxWidth, $fontSize, $bold);
            }
        }

        return empty($lines) ? [''] : $lines;
    }

    private function truncateText(string $text, float $maxWidth, float $fontSize, bool $bold = false): string
    {
        $clean = $this->sanitizeText($text);
        if ($clean === '' || $this->estimateTextWidth($clean, $fontSize, $bold) <= $maxWidth) {
            return $clean;
        }

        $ellipsis = '...';
        $ellipsisWidth = $this->estimateTextWidth($ellipsis, $fontSize, $bold);
        $targetWidth = max(0.0, $maxWidth - $ellipsisWidth);

        $prefix = $this->takeFittingPrefix($clean, $targetWidth, $fontSize, $bold);

        return rtrim($prefix) . $ellipsis;
    }

    private function takeFittingPrefix(string $cleanAscii, float $maxWidth, float $fontSize, bool $bold): string
    {
        $len = strlen($cleanAscii);
        $accWidth = 0.0;
        $end = 0;

        for ($i = 0; $i < $len; $i++) {
            $charWidth = $this->estimateCharWidth($cleanAscii[$i], $fontSize, $bold);
            if ($accWidth + $charWidth > $maxWidth) {
                break;
            }
            $accWidth += $charWidth;
            $end = $i + 1;
        }

        return substr($cleanAscii, 0, $end);
    }

    private function estimateTextWidth(string $text, float $fontSize, bool $bold = false): float
    {
        $clean = $this->sanitizeText($text);
        $len = strlen($clean);
        $width = 0.0;

        for ($i = 0; $i < $len; $i++) {
            $width += $this->estimateCharWidth($clean[$i], $fontSize, $bold);
        }

        return $width;
    }

    private function estimateCharWidth(string $char, float $fontSize, bool $bold): float
    {
        static $narrow = "ilIjtfr.,:;'!| ";
        static $wide = "mwMW@%&";

        if (strpos($narrow, $char) !== false) {
            $factor = 0.29;
        } elseif (strpos($wide, $char) !== false) {
            $factor = 0.84;
        } elseif ($char >= 'A' && $char <= 'Z') {
            $factor = 0.68;
        } elseif ($char >= '0' && $char <= '9') {
            $factor = 0.56;
        } else {
            $factor = 0.53;
        }

        if ($bold) {
            $factor *= 1.06;
        }

        return $fontSize * $factor;
    }

    /**
     * Transliterate Unicode punctuation/symbols/accents into clean ASCII for Type1 Helvetica rendering.
     */
    private function sanitizeText(string $text): string
    {
        static $replacements = [
            "\r\n" => ' ',
            "\r" => ' ',
            "\n" => ' ',
            "\t" => ' ',
            "\u{00A0}" => ' ',
            '•' => '*',
            '●' => '*',
            '▪' => '*',
            '·' => '*',
            '–' => '-',
            '—' => '-',
            '−' => '-',
            '‘' => "'",
            '’' => "'",
            '“' => '"',
            '”' => '"',
            '…' => '...',
            '×' => 'x',
            '÷' => '/',
            '≥' => '>=',
            '≤' => '<=',
            '≠' => '!=',
            '±' => '+/-',
            '₱' => 'PHP ',
            'ñ' => 'n',
            'Ñ' => 'N',
            'á' => 'a', 'à' => 'a', 'â' => 'a', 'ä' => 'a', 'ã' => 'a',
            'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ã' => 'A',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
            'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
            'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
            'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ö' => 'o', 'õ' => 'o',
            'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Ö' => 'O', 'Õ' => 'O',
            'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
            'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        ];

        $normalized = strtr($text, $replacements);
        $ascii = preg_replace('/[^\x20-\x7E]/', ' ', $normalized) ?? '';

        return trim(preg_replace('/ {2,}/', ' ', $ascii) ?? '');
    }

    /**
     * Escape a sanitized string for safe embedding inside PDF literal string parentheses `(...)`.
     */
    private function escapePdfString(string $text): string
    {
        $clean = $this->sanitizeText($text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    private function fmt(float $value): string
    {
        $formatted = number_format($value, 2, '.', '');
        $trimmed = rtrim(rtrim($formatted, '0'), '.');

        return $trimmed === '-0' ? '0' : $trimmed;
    }
}
