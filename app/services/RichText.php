<?php

namespace app\services;

/**
 * RichText - allow-list sanitizer for student-authored logbook entries.
 *
 * The browser editor (assets/vendor/lite-editor) already limits what it sends,
 * but a request can be forged with any tool, so every stored value passes
 * through here first. Allowed markup is deliberately tiny: bold, italics,
 * underline, bullet/numbered lists, paragraphs and line breaks.
 *
 * Two entry points, because a submitted value and a stored value are NOT the
 * same thing:
 *   clean()      - editor POST: entity-decode once, then parse.
 *   fromStored() - database read: parse as-is (never decodes).
 *
 * Excluding "<" and ">" from the decode table means escaped text such as
 * "&lt;script&gt;" can never become live markup, on this save or a later one.
 */
final class RichText
{
    /** Inline tags: input tag => output tag. */
    private const INLINE = [
        'b' => 'b', 'strong' => 'b',
        'i' => 'i', 'em' => 'i',
        'u' => 'u',
    ];

    /** Block tags that survive as-is. */
    private const BLOCK = ['ul', 'ol', 'li', 'p', 'br'];

    /** Tags whose entire contents are thrown away. */
    private const DROP_WITH_CONTENT = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'head', 'title'];

    /**
     * Entity map used by clean() only. Deliberately excludes the angle-bracket
     * entities: text must never be promoted to markup.
     */
    private const ENTITIES = [
        '&amp;'    => '&',
        '&quot;'   => '"',
        '&#039;'   => "'",
        '&#39;'    => "'",
        '&apos;'   => "'",
        '&nbsp;'   => "\u{00A0}",
        '&hellip;' => "\u{2026}",
        '&mdash;'  => "\u{2014}",
        '&ndash;'  => "\u{2013}",
        '&lsquo;'  => "\u{2018}",
        '&rsquo;'  => "\u{2019}",
        '&ldquo;'  => "\u{201C}",
        '&rdquo;'  => "\u{201D}",
    ];

    /** Hard ceiling for one stored entry (visible characters). */
    public const MAX_CHARS = 20000;

    /** True when the value already looks like rich-text markup. */
    public static function isHtml(?string $value): bool
    {
        return $value !== null && self::hasTag((string) $value);
    }

    /**
     * Sanitize the HTML a form submitted from the rich-text editor.
     *
     * The editor escapes its text, so "&amp;" arrives for "&" and "&lt;" for
     * "<". Decode the known set once, then apply the allow-list.
     */
    public static function clean(?string $html): string
    {
        $html = (string) $html;
        if (trim($html) === '') {
            return '';
        }

        $decoded = strtr($html, self::ENTITIES);

        // Parse first: even "text" fragments can contain real tags that must be
        // dropped or unwrapped. Everything else is plain text.
        if (!self::hasTag($decoded)) {
            return self::fromPlainText($decoded);
        }

        $clean = trim(self::walk($decoded));

        // Tags were consumed and nothing printable is left (e.g. only a <script>).
        if ($clean === '') {
            return '';
        }

        return self::tidy($clean);
    }

    /**
     * Sanitize a value read back from the database.
     *
     * Stored values are already in the editor's (escaped) form, so they are
     * parsed directly. Decoding here would strip the escapes and turn
     * "&lt;script&gt;" into a real script tag.
     */
    public static function fromStored(?string $stored): string
    {
        $stored = (string) $stored;
        if (trim($stored) === '') {
            return '';
        }
        if (!self::hasTag($stored)) {
            return self::fromPlainText($stored);
        }

        $clean = self::walk($stored);
        if (!self::hasTag($clean)) {
            return self::fromPlainText($stored);
        }

        return self::tidy(trim($clean));
    }

    /** Convert plain text (newlines) into escaped paragraphs. */
    public static function fromPlainText(string $text): string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
        if ($text === '') {
            return '';
        }
        $lines = array_map(static fn (string $l): string => self::escape($l), explode("\n", $text));
        return '<p>' . implode('</p><p>', $lines) . '</p>';
    }

    /** Character count of the visible text, used for the length limit. */
    public static function textLength(string $html): int
    {
        if ($html === '') {
            return 0;
        }
        $text = strip_tags(str_replace(['<br>', '</p>', '</li>'], ' ', $html));
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return mb_strlen(trim($text));
    }

    /**
     * Render stored HTML for the page.
     *
     * Values are re-sanitized on the way out, so a row written by any other
     * code path still cannot inject markup. Legacy plain-text rows become
     * paragraphs.
     */
    public static function render(?string $stored): string
    {
        return self::normalizeLists(self::fromStored($stored));
    }

    /** render() flattened to a single line, for tables and previews. */
    public static function excerpt(?string $stored, int $length = 110): string
    {
        $stored = (string) $stored;
        if (trim($stored) === '') {
            return '';
        }
        $text = self::isHtml($stored)
            ? self::plainText(self::fromStored($stored))
            : $stored;
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        return mb_strimwidth($text, 0, $length, "\u{2026}");
    }

    /** Visible text of sanitized HTML. */
    public static function plainText(string $html): string
    {
        $text = str_replace(
            ['<br>', '</p>', '</li>', '</ul>', '</ol>'],
            [' ', ' ', ' ', ' ', ' '],
            $html
        );
        return html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /* ------------------------------------------------------------------ */

    /**
     * True when the string contains anything tag-like.
     *
     * Deliberately broad: <script>, <div> and <span> are tags too, and a value
     * carrying one of them must go through the sanitizer, not the plain-text
     * path (which would escape it and lose the structure we want to unwrap).
     */
    private static function hasTag(string $value): bool
    {
        return preg_match('/<\/?[a-z][a-z0-9]*\b/i', $value) === 1;
    }

    /**
     * Recursive descent over the markup string. Everything unrecognised is
     * either dropped (dangerous) or unwrapped (harmless but unwanted).
     */
    private static function walk(string $html): string
    {
        $out = '';
        $offset = 0;
        $length = strlen($html);

        while ($offset < $length) {
            $lt = strpos($html, '<', $offset);
            if ($lt === false) {
                $out .= self::escapeText(substr($html, $offset));
                break;
            }
            if ($lt > $offset) {
                $out .= self::escapeText(substr($html, $offset, $lt - $offset));
            }

            // Comment: <!-- ... -->
            if (substr($html, $lt, 4) === '<!--') {
                $end = strpos($html, '-->', $lt);
                $offset = $end === false ? $length : $end + 3;
                continue;
            }

            // Doctype / processing instruction: drop.
            if (substr($html, $lt, 2) === '<!' || substr($html, $lt, 2) === '<?') {
                $end = strpos($html, '>', $lt);
                $offset = $end === false ? $length : $end + 1;
                continue;
            }

            $gt = strpos($html, '>', $lt);
            if ($gt === false) {
                // Unclosed '<' - treat the remainder as text.
                $out .= self::escapeText(substr($html, $lt));
                break;
            }

            $raw = substr($html, $lt + 1, $gt - $lt - 1);
            $closing = false;
            if ($raw !== '' && $raw[0] === '/') {
                $closing = true;
                $raw = substr($raw, 1);
            }
            if (str_ends_with(rtrim($raw), '/')) {
                $raw = rtrim(substr($raw, 0, -1));
            }
            $name = strtolower((string) preg_replace('/[^a-z0-9].*$/is', '', $raw));
            $offset = $gt + 1;

            if ($name === '' || !preg_match('/^[a-z][a-z0-9]*$/', $name)) {
                // Not a tag after all - "5 < 7" is text, keep it escaped.
                $out .= self::escapeText('<' . substr($html, $lt + 1, $gt - $lt - 1) . '>');
                continue;
            }

            if ($closing) {
                // Close tag with no opener: drop it, keep the text.
                continue;
            }

            if (in_array($name, self::DROP_WITH_CONTENT, true)) {
                $offset = self::takeInner($html, $offset, $name)['end'];
                continue;
            }

            // Void elements.
            if (in_array($name, ['br', 'hr', 'img', 'input', 'meta', 'link', 'col', 'wbr'], true)) {
                if ($name === 'br') {
                    $out .= '<br>';
                }
                continue;
            }

            $inner = self::takeInner($html, $offset, $name);
            $offset = $inner['end'];
            $children = self::walk($inner['html']);

            if ($name === 'b' || $name === 'strong') {
                $out .= self::wrapInline('b', $children);
            } elseif ($name === 'i' || $name === 'em') {
                $out .= self::wrapInline('i', $children);
            } elseif ($name === 'u') {
                $out .= self::wrapInline('u', $children);
            } elseif ($name === 'p' || $name === 'div') {
                // A <div> is a paragraph break for every WYSIWYG that emits one.
                $out .= self::paragraph($children);
            } elseif ($name === 'ul' || $name === 'ol') {
                $out .= '<' . $name . '>' . $children . '</' . $name . '>';
            } elseif ($name === 'li') {
                $out .= '<li>' . trim($children) . '</li>';
            } else {
                // span/table/h1/... - keep the (already sanitized) children.
                $out .= $children;
            }
        }

        return $out;
    }

    /** A block of text becomes a paragraph unless it is block markup already. */
    private static function paragraph(string $inner): string
    {
        if ($inner === '' || preg_match('/^\s*<(?:p|ul|ol|li|div)\b/i', $inner) === 1) {
            return $inner;
        }
        return '<p>' . $inner . '</p>';
    }

    /** Inline tags only wrap content when there is content. */
    private static function wrapInline(string $tag, string $inner): string
    {
        if (trim(strip_tags($inner)) === '') {
            return $inner;
        }
        return '<' . $tag . '>' . $inner . '</' . $tag . '>';
    }

    /**
     * Return the inner markup of a non-void element and the offset just past
     * its matching close tag. Nested same-name elements are counted.
     *
     * @return array{html:string,end:int}
     */
    private static function takeInner(string $html, int $start, string $name): array
    {
        $pattern = '/<\/?' . preg_quote($name, '/') . '\b[^>]*>/i';
        $depth = 1;
        $cursor = $start;
        while ($depth > 0 && preg_match($pattern, $html, $m, PREG_OFFSET_CAPTURE, $cursor)) {
            $tag = $m[0][0];
            $pos = $m[0][1];
            if (str_starts_with($tag, '</')) {
                $depth--;
                if ($depth === 0) {
                    return ['html' => substr($html, $start, $pos - $start), 'end' => $pos + strlen($tag)];
                }
            } else {
                $depth++;
            }
            $cursor = $pos + strlen($tag);
        }
        return ['html' => substr($html, $start), 'end' => strlen($html)];
    }

    /** Collapse empty blocks, excess breaks and whitespace-only paragraphs. */
    private static function tidy(string $html): string
    {
        $html = preg_replace('/<(p|li)>\s*<\/(p|li)>/i', '', $html) ?? $html;
        $html = preg_replace('/(<br>\s*){3,}/i', '<br><br>', $html) ?? $html;
        $html = preg_replace('/<p>\s*(<br>\s*)*<\/p>/i', '', $html) ?? $html;
        $html = preg_replace('/<(ul|ol)>\s*<\/(ul|ol)>/i', '', $html) ?? $html;
        $html = trim($html);

        if ($html === '' || trim(strip_tags(str_replace('<br>', ' ', $html))) === '') {
            return '';
        }

        $html = preg_replace('/^(<br>\s*)+/i', '', $html) ?? $html;
        $html = preg_replace('/(\s*<br>)+$/i', '', $html) ?? $html;

        return trim($html);
    }

    /**
     * Loose <li> elements get wrapped, and lists keep only <li> children, so
     * the rendered HTML stays valid even for hand-edited rows.
     */
    private static function normalizeLists(string $html): string
    {
        return preg_replace_callback('/<(ul|ol)>(.*?)<\/\1>/is', static function (array $m): string {
            preg_match_all('/<li>(.*?)<\/li>/is', $m[2], $items);
            if (empty($items[0])) {
                return '';
            }
            return '<' . $m[1] . '>' . implode('', $items[0]) . '</' . $m[1] . '>';
        }, $html) ?? $html;
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Escape raw text without double-escaping existing entities.
     *
     * The editor sends "&amp;" / "&lt;" for text it already encoded, and the
     * database stores that same form. Escaping the whole string would turn
     * "&lt;" into "&amp;lt;" on every save, so each entity is split out first
     * and copied through untouched. Only real "&" characters are re-escaped.
     */
    private static function escapeText(string $text): string
    {
        $parts = preg_split('/(&(?:#\d{1,7}|#x[0-9a-f]{1,6}|[a-z][a-z0-9]{1,31});)/i', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return self::escape($text);
        }
        $out = '';
        foreach ($parts as $i => $part) {
            // Odd indexes are the captured entities themselves.
            $out .= $i % 2 === 1 ? $part : self::escape($part);
        }
        return $out;
    }
}
