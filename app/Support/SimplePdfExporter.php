<?php

namespace App\Support;

/**
 * Generator PDF 1.4 ringan tanpa ketergantungan paket eksternal.
 * Menghasilkan file PDF A4 Landscape yang rapi untuk laporan rekapan pemesanan.
 */
class SimplePdfExporter
{
    /**
     * @param  array<int, array<int, string>>  $summaryRows
     * @param  array<int, string>  $headers
     * @param  array<int, float>  $colWidths
     * @param  array<int, array<int, string>>  $rows
     */
    public static function buildTableReport(
        string $brand,
        string $title,
        string $period,
        array $summaryRows,
        array $headers,
        array $colWidths,
        array $rows
    ): string {
        // A4 Landscape: 842 x 595 pt
        $pageW = 842.0;
        $pageH = 595.0;
        $marginX = 28.0;
        $bottomY = 34.0;

        $pages = [];
        $currentStream = '';
        $y = $pageH - 34.0;
        $pageNum = 1;

        $startPage = function (bool $withHeader) use (&$currentStream, &$y, &$pageNum, $pageW, $pageH, $marginX, $brand, $title, $period, $summaryRows, $headers, $colWidths): void {
            $currentStream = '';
            $y = $pageH - 34.0;

            if ($withHeader) {
                $currentStream .= self::text($marginX, $y, strtoupper($brand).' - '.$title, 14, true);
                $y -= 16;
                $currentStream .= self::text($marginX, $y, 'Periode: '.$period.'   |   Dicetak: '.now()->format('d M Y H:i'), 9, false);
                $y -= 10;
                $currentStream .= self::line($marginX, $y, $pageW - $marginX, $y);
                $y -= 16;

                foreach ($summaryRows as $pair) {
                    $lineText = implode('   |   ', $pair);
                    $currentStream .= self::text($marginX, $y, $lineText, 8.5, false);
                    $y -= 13;
                }
                $y -= 6;
            } else {
                $currentStream .= self::text($marginX, $y, strtoupper($brand).' - '.$title.' (Lanjutan - Hal. '.$pageNum.')', 10, true);
                $y -= 16;
            }

            // Header tabel
            $currentStream .= self::rectFill($marginX, $y - 14, $pageW - ($marginX * 2), 18, 0.92, 0.95, 0.99);
            $x = $marginX + 3;
            foreach ($headers as $idx => $h) {
                $w = $colWidths[$idx] ?? 60;
                $currentStream .= self::text($x, $y - 8, self::fit($h, $w, 7.5), 7.5, true);
                $x += $w;
            }
            $currentStream .= self::line($marginX, $y - 14, $pageW - $marginX, $y - 14);
            $y -= 24;
        };

        $startPage(true);

        if (count($rows) === 0) {
            $currentStream .= self::text($marginX + 4, $y, 'Tidak ada data booking pada periode yang dipilih.', 9, false);
        } else {
            foreach ($rows as $rowIndex => $row) {
                if ($y < $bottomY + 14) {
                    $pages[] = $currentStream;
                    $pageNum++;
                    $startPage(false);
                }

                if ($rowIndex % 2 === 1) {
                    $currentStream .= self::rectFill($marginX, $y - 5, $pageW - ($marginX * 2), 15, 0.97, 0.98, 0.99);
                }

                $x = $marginX + 3;
                foreach ($row as $idx => $cell) {
                    $w = $colWidths[$idx] ?? 60;
                    $currentStream .= self::text($x, $y, self::fit($cell, $w, 7.2), 7.2, false);
                    $x += $w;
                }
                $y -= 15;
            }
        }

        $pages[] = $currentStream;

        return self::compilePdf($pages, $pageW, $pageH);
    }

    private static function fit(string $text, float $widthPt, float $fontSize): string
    {
        $clean = self::sanitize($text);
        $maxChars = max(3, (int) floor(($widthPt - 6) / ($fontSize * 0.52)));

        if (strlen($clean) <= $maxChars) {
            return $clean;
        }

        return substr($clean, 0, max(1, $maxChars - 2)).'..';
    }

    private static function sanitize(string $text): string
    {
        $text = str_replace(["\r", "\n", "\t"], ' ', $text);
        $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
        $clean = is_string($converted) && $converted !== '' ? $converted : preg_replace('/[^\x20-\x7E]/', '', $text);

        return trim((string) $clean);
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private static function text(float $x, float $y, string $text, float $size, bool $bold): string
    {
        $font = $bold ? '/F2' : '/F1';

        return sprintf(
            "BT %s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $x,
            $y,
            self::escape(self::sanitize($text))
        );
    }

    private static function line(float $x1, float $y1, float $x2, float $y2): string
    {
        return sprintf("0.75 0.78 0.84 RG 0.6 w %.2F %.2F m %.2F %.2F l S\n", $x1, $y1, $x2, $y2);
    }

    private static function rectFill(float $x, float $y, float $w, float $h, float $r, float $g, float $b): string
    {
        return sprintf("%.2F %.2F %.2F rg %.2F %.2F %.2F %.2F re f 0 0 0 rg\n", $r, $g, $b, $x, $y, $w, $h);
    }

    /**
     * @param  array<int, string>  $pageStreams
     */
    private static function compilePdf(array $pageStreams, float $pageW, float $pageH): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Regular, 4: Font Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';

        $pageObjIds = [];
        $nextId = 5;

        foreach ($pageStreams as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageObjIds[] = $pageId;

            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.0F %.0F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $pageW,
                $pageH,
                $contentId
            );
        }

        $kids = implode(' ', array_map(fn (int $id) => "{$id} 0 R", $pageObjIds));
        $objects[2] = '<< /Type /Pages /Kids ['.$kids.'] /Count '.count($pageObjIds).' >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";

        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
