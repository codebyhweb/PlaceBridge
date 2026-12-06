<?php

namespace app\services;

use app\models\AttachmentLetter;
use app\models\User;

/**
 * Renders the attachment-request letter to a standalone HTML document.
 * Used by the on-screen viewer, the print endpoint and the PDF export.
 */
class LetterRenderer
{
    public static function body(AttachmentLetter $letter, User $student, float $scale = 1.0): string
    {
        ob_start();
        $L = $letter;
        $scale = max(0.5, min(3.0, $scale));
        require \core\Application::$ROOT_DIR . '/resources/views/letters/attachment-request.php';
        return (string) ob_get_clean();
    }

    /**
     * Render for PDF, growing the type until the letter fills the A4 page.
     *
     * dompdf has no "fit to page" switch, so we binary-search the scale factor
     * using the only reliable signal it exposes: the resulting page count. We
     * want the largest scale that still fits on a single page.
     */
    public static function pdfHtml(AttachmentLetter $letter, User $student): string
    {
        $cacheKey = self::fitCacheKey($letter);
        $cached   = self::cacheGet($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $html = self::fitToPage($letter, $student);

        self::cachePut($cacheKey, $html);

        return $html;
    }

    /**
     * Cache key for a fitted letter.
     *
     * Includes a hash of the letter template and the laid-out content, so editing
     * the template (CSS/layout fixes) or the letter's own fields always produces
     * a fresh fit instead of serving a stale render built with the old markup.
     */
    private static function fitCacheKey(AttachmentLetter $letter): string
    {
        $id = (string) ($letter->uuid ?: $letter->id);

        $template = \core\Application::$ROOT_DIR . '/resources/views/letters/attachment-request.php';
        $stamp = is_file($template)
            ? (string) filemtime($template) . '-' . (string) filesize($template)
            : '0';

        $content = md5(implode('|', [
            (string) $letter->organisation_name,
            (string) $letter->organisation_address,
            (string) $letter->organisation_city,
            (string) $letter->attention,
            (string) $letter->duration_months,
            (string) $letter->letter_date,
            (string) $letter->reference,
            (string) $letter->body_override,
        ]));

        return 'letter_fit_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $id)
            . '_' . substr(md5($stamp), 0, 8)
            . '_' . substr($content, 0, 8);
    }

    private static function cachePath(string $key): string
    {
        $dir = \core\Application::$ROOT_DIR . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return $dir . '/' . $key . '.html';
    }

    private static function cacheGet(string $key): ?string
    {
        $path = self::cachePath($key);
        if (!is_file($path) || filemtime($path) < time() - 86400) {
            return null;
        }

        $html = @file_get_contents($path);

        return is_string($html) && $html !== '' ? $html : null;
    }

    private static function cachePut(string $key, string $html): void
    {
        @file_put_contents(self::cachePath($key), $html);
    }

    /** Discard every cached fitted render for a letter (call after an edit). */
    public static function forget(AttachmentLetter $letter): void
    {
        $id = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string) ($letter->uuid ?: $letter->id));
        foreach (glob(self::cachePath('letter_fit_' . $id . '_*')) ?: [] as $file) {
            @unlink($file);
        }
        // Legacy key (pre-template-hash cache).
        $legacy = self::cachePath('letter_fit_' . (string) ($letter->uuid ?: $letter->id));
        if (is_file($legacy)) {
            @unlink($legacy);
        }
    }

    private static function fitToPage(AttachmentLetter $letter, User $student): string
    {
        // Binary-search the largest scale that still fits one A4 page. The
        // page-count signal is binary, so we bracket an overflowing upper bound
        // first, then bisect. ~8 renders total.
        $lo = 1.0;
        $loHtml = self::html($letter, $student, true, $lo);

        if (self::pageCount($loHtml) > 1) {
            // Even the base size overflows; shrink rather than grow.
            for ($s = 0.95; $s >= 0.6; $s -= 0.05) {
                $h = self::html($letter, $student, true, $s);
                if (self::pageCount($h) <= 1) {
                    return $h;
                }
            }

            return $loHtml;
        }

        // Find an upper bound that overflows.
        $hi = $lo;
        $hiHtml = $loHtml;
        for ($s = 1.10; $s <= 2.00; $s += 0.10) {
            $h = self::html($letter, $student, true, $s);
            if (self::pageCount($h) > 1) {
                $hi = $s;
                $hiHtml = $h;
                break;
            }
            $lo = $s;
            $loHtml = $h;
            $hi = $s + 0.10;
        }

        if ($hi <= $lo) {
            return $loHtml;
        }

        for ($i = 0; $i < 5; $i++) {
            $mid = ($lo + $hi) / 2;
            $h = self::html($letter, $student, true, $mid);

            if (self::pageCount($h) <= 1) {
                $lo = $mid;
                $loHtml = $h;
            } else {
                $hi = $mid;
            }
        }

        return $loHtml;
    }

    /** Page count produced by an HTML string at A4 portrait. */
    private static function pageCount(string $html): int
    {
        try {
            $dompdf = self::makeDompdf();
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            return (int) $dompdf->getCanvas()->get_page_count();
        } catch (\Throwable $e) {
            return 99;
        }
    }

    private static function makeDompdf(): \Dompdf\Dompdf
    {
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'serif');

        return new \Dompdf\Dompdf($options);
    }

    public static function html(AttachmentLetter $letter, User $student, bool $forPdf = false, float $scale = 1.0): string
    {
        $body = self::body($letter, $student, $scale);

        $printBtn = $forPdf ? '' : <<<'HTML'
        <div class="acu-toolbar">
            <button type="button" onclick="acuPrintLetter()">Print</button>
        </div>
HTML;

        // dompdf applies padding on top of `width` (it does not implement
        // box-sizing: border-box reliably), so a 210mm sheet with 13mm padding
        // produced a 236mm content box that ran off the right edge. The PDF sheet
        // is therefore sized to the printable area (210mm - 2*13mm = 184mm) and
        // padding is applied on the outside via margins instead.
        $sheetCss = $forPdf
            ? '.acu-sheet {
                  width: 184mm;
                  min-height: 0;
                  margin: 8mm auto 6mm auto;
                  padding: 0;
                  background: #fff;
                  box-shadow: none;
              }'
            : '.acu-sheet {
                  width: 210mm;
                  min-height: 297mm;
                  margin: 18px auto;
                  padding: 12mm 16mm;
                  background: #fff;
                  box-sizing: border-box;
                  box-shadow: 0 10px 40px -12px rgba(16,24,40,.28);
              }';

        // dompdf ignores @media print, so the PDF must carry a white page from the
        // start. The on-screen viewer used a tinted canvas, but browsers with dark
        // mode / forced colours repainted the PDF preview with it too, so the page
        // is now white in every target.
        $pageBg = '#fff';

        return '<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=210mm">
<title>IT Placement Request</title>
<style>
  html, body { margin: 0; padding: 0; background: #fff; color: #111; color-scheme: light; }
  body { font-family: "Times New Roman", Times, serif; }
  ' . $sheetCss . '
  .acu-toolbar {
      position: fixed; top: 14px; right: 14px; z-index: 10;
      display: flex; gap: 8px;
  }
  .acu-toolbar button {
      font-family: system-ui, sans-serif;
      font-size: 13px; font-weight: 700;
      border: 0; border-radius: 10px;
      background: #1a3f9e; color: #fff;
      padding: 10px 18px; cursor: pointer;
  }
  .acu-toolbar button:hover { background: #14337f; }
  /* --- print screen: always the real A4 sheet, never a mobile reflow --- */
  @page { size: A4 portrait; margin: 8mm 13mm 6mm 13mm; }
  body { min-width: 210mm; }
  .acu-sheet {
      width: 210mm !important;
      min-height: 297mm !important;
      margin: 12mm auto !important;
      padding: 8mm 13mm 6mm 13mm !important;
      box-sizing: border-box !important;
      background: #fff !important;
      box-shadow: 0 10px 40px -12px rgba(16,24,40,.28) !important;
  }
  @media (max-width: 900px) {
      body { min-width: 210mm; }
      .acu-sheet {
          width: 210mm !important;
          min-height: 297mm !important;
          margin: 0 auto !important;
          padding: 8mm 13mm 6mm 13mm !important;
      }
  }
  /*
     Print output: the @page rule already supplies the margins, so the sheet is
     printed edge-to-edge with no padding of its own. Adding both doubled the
     inset; setting @page margin:0 forced the browser dialog to "Margins: None",
     which then clipped the right side.
  */
  @media print {
      html, body { background: #fff !important; margin: 0 !important; padding: 0 !important; min-width: 0 !important; }
      .acu-sheet {
          width: auto !important;
          min-height: 0 !important;
          margin: 0 !important;
          padding: 0 !important;
          box-sizing: border-box !important;
          background: #fff !important;
          box-shadow: none !important;
      }
      .acu-toolbar { display: none !important; }
  }
</style>
</head>
<body>
' . $printBtn . '
<div class="acu-sheet">' . $body . '</div>
' . ($forPdf ? '' : <<<'JS'
<script>
  /* Print the sheet as soon as the page is ready (once only). */
  function acuPrintLetter() { window.focus(); window.print(); }
  (function () {
      var done = false;
      var go = function () { if (done) return; done = true; setTimeout(acuPrintLetter, 350); };
      if (document.readyState === 'complete') { go(); }
      else { window.addEventListener('load', go); }
  })();
</script>
JS) . '
</body>
</html>';
    }
}
