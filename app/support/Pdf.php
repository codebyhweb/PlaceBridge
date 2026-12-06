<?php

namespace app\support;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Small wrapper around dompdf for server-generated documents (receipts,
 * certificates, ITF Form 8, placement lists).
 *
 * Unlike core\PDF it never enables remote resources, so images are embedded as
 * data: URIs by the calling view and nothing is fetched over the network.
 */
class Pdf
{
    private static function options(): Options
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', self::root());
        return $options;
    }

    public static function root(): string
    {
        return \core\Application::$ROOT_DIR ?? dirname(__DIR__, 2);
    }

    /** Render HTML to a PDF byte string. */
    public static function render(string $html, string $orientation = 'portrait'): string
    {
        $dompdf = new Dompdf(self::options());
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', $orientation);
        $dompdf->render();
        return (string) $dompdf->output();
    }

    /**
     * Stream a PDF to the browser and stop.
     *
     * $disposition = 'inline'|'attachment'. The filename is sanitised so a
     * student name can never rewrite response headers.
     */
    public static function stream(string $html, string $filename, string $disposition = 'inline', string $orientation = 'portrait'): void
    {
        self::sendHeaders(self::render($html, $orientation), $filename, $disposition);
    }

    public static function sendHeaders(string $bytes, string $filename, string $disposition = 'inline'): void
    {
        $safe = preg_replace('/[^A-Za-z0-9._\- ]+/', '_', $filename) ?: 'document.pdf';
        if (!str_ends_with(strtolower($safe), '.pdf')) {
            $safe .= '.pdf';
        }
        $disposition = $disposition === 'attachment' ? 'attachment' : 'inline';

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($bytes));
        header('Content-Disposition: ' . $disposition . '; filename="' . $safe . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $bytes;
        exit;
    }

    /**
     * Wrap body HTML in a minimal A4 document shell.
     *
     * @param array{css?: string, title?: string} $opts
     */
    public static function document(string $bodyHtml, array $opts = []): string
    {
        $css = $opts['css'] ?? '';
        $title = $opts['title'] ?? 'Document';
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</title>'
            . '<style>
                @page { margin: 14mm 14mm; }
                body { font-family: "DejaVu Sans", sans-serif; font-size: 11px; color: #111; }
                table { border-collapse: collapse; width: 100%; }
                .muted { color: #666; }
                .right { text-align: right; }
                .center { text-align: center; }
                .h1 { font-size: 17px; font-weight: bold; }
                .h2 { font-size: 13px; font-weight: bold; }
                .rule { border-top: 1px solid #333; margin: 8px 0; }
                .box { border: 1px solid #ccc; padding: 8px; }
                ' . $css . '
            </style></head><body>' . $bodyHtml . '</body></html>';
    }

    /** Data URI for a local image, or '' when the file is missing. */
    public static function dataUri(string $relativePath): string
    {
        $path = self::root() . '/' . ltrim($relativePath, '/');
        if (!is_file($path)) {
            return '';
        }
        $mime = match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'svg' => 'image/svg+xml',
            default => 'application/octet-stream',
        };
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }
}
