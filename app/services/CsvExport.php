<?php

namespace app\services;

/**
 * Central CSV export engine for the office screens.
 *
 * Every export shares the same rules:
 *   - a stable header row,
 *   - UTF-8 with a BOM so Excel opens accented names correctly,
 *   - `=""`-style protection for values that Excel would otherwise turn into
 *     formulas (a name starting with `=`, `+`, `-` or `@`),
 *   - a filename stamped with the date so repeat downloads never overwrite.
 */
class CsvExport
{
    /**
     * Stream a CSV download. Ends the request.
     *
     * @param string   $filename  Base filename; the date and .csv are appended.
     * @param string[] $header    Column headings.
     * @param iterable $rows      Each row is a list of already-scalar values.
     * @param array    $meta      Optional ['title' => '...', 'filters' => [...]] preamble lines.
     */
    public static function download(string $filename, array $header, iterable $rows, array $meta = []): void
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) ?: 'export';
        if (!str_ends_with(strtolower($filename), '.csv')) {
            $filename .= '-' . date('Ymd-His') . '.csv';
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $out = fopen('php://output', 'w');

        // BOM keeps Excel from mangling non-ASCII characters.
        fwrite($out, "\xEF\xBB\xBF");

        if (!empty($meta['title'])) {
            self::line($out, [$meta['title']]);
            foreach (($meta['filters'] ?? []) as $k => $v) {
                if ($v !== '' && $v !== null) {
                    self::line($out, [$k . ': ' . $v]);
                }
            }
            if (!empty($meta['filters'])) {
                self::line($out, []);
            }
        }

        self::line($out, $header);
        foreach ($rows as $row) {
            self::line($out, array_map([self::class, 'cell'], (array) $row));
        }

        fclose($out);
        exit;
    }

    /**
     * Write one row, passing the escape parameter explicitly (PHP 8.4 deprecates
     * relying on the default).
     */
    private static function line($handle, array $values): void
    {
        fputcsv($handle, $values, ',', '"', '');
    }

    /**
     * Neutralise spreadsheet formula injection and normalise nulls to ''.
     */
    private static function cell($value): string
    {
        $value = (string) ($value ?? '');
        // Trim CR/LF out of multi-line text so one record stays on one line.
        $value = str_replace(["\r\n", "\r"], ' ', $value);
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t"], true)) {
            return "'" . $value;
        }
        return $value;
    }
}
