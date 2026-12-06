<?php
/**
 * Standalone fatal-error renderer.
 *
 * Registered from index.php BEFORE the framework boots, so a fatal in the
 * bootstrap, the router, a controller or a layout still produces a readable
 * page instead of an empty 500 (a blank screen). Applies on the production
 * host too, where display_errors is normally off.
 */

if (PHP_SAPI === 'cli') {
    return;
}

/**
 * True when APP_DEBUG is on. DotEnv may load after this file, so read both
 * the real environment and $_SERVER.
 */
function acu_fatal_is_debug(): bool
{
    foreach ([getenv('APP_DEBUG'), $_SERVER['APP_DEBUG'] ?? null, $_ENV['APP_DEBUG'] ?? null] as $v) {
        if ($v !== null && $v !== false && strtolower((string) $v) === 'true') {
            return true;
        }
    }
    return false;
}

/**
 * Render the failure page once. Later calls are ignored so a fatal inside the
 * handler itself cannot loop.
 */
function acu_fatal_render(string $rawMessage, bool $isDebug, string $lead): void
{
    static $done = false;
    if ($done || headers_sent()) {
        return;
    }
    $done = true;

    @ini_set('display_errors', '0');
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }

    $detail = 'A server error occurred. The details were written to storage/logs.';
    if ($isDebug) {
        $detail = $rawMessage;
    }

    echo render_fatal_page($rawMessage, $detail, $isDebug, $lead);
}

// 1. Uncaught exceptions that reach the very top (bootstrap, CLI-less entry, etc.).
set_exception_handler(static function (\Throwable $e): void {
    acu_fatal_render(
        sprintf('%s in %s on line %d', $e->getMessage(), $e->getFile(), $e->getLine()),
        acu_fatal_is_debug(),
        'The page failed while loading.'
    );
});

// 2. Hard fatals (E_ERROR / E_PARSE / ...) which never reach an exception handler.
register_shutdown_function(static function (): void {
    $err = error_get_last();
    if ($err === null || !in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        return;
    }

    $isDebug = acu_fatal_is_debug();
    $raw     = $err['message'];
    if ($isDebug) {
        $raw = sprintf(
            '%s in %s on line %d',
            $err['message'],
            str_replace(ROOT_DIR . DIRECTORY_SEPARATOR, '', $err['file']),
            $err['line']
        );
    }

    acu_fatal_render($raw, $isDebug, 'The page failed while loading.');
});

/**
 * Shared HTML for the fatal page. Kept dependency-free on purpose.
 */
function render_fatal_page(string $rawMessage, string $detail, bool $isDebug, string $lead): string
{
    $h = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Map the most common production causes to an actionable line.
    $hint = '';
    if (stripos($rawMessage, 'Access denied') !== false || stripos($rawMessage, 'SQLSTATE[HY000] [1045]') !== false) {
        $hint = 'The database rejected the credentials in .env (DB_USER / DB_PASSWORD / DB_NAME).';
    } elseif (stripos($rawMessage, "doesn't exist") !== false || stripos($rawMessage, 'Unknown database') !== false) {
        $hint = 'A table or the database itself is missing — run "php nexa migrate".';
    } elseif (stripos($rawMessage, 'No such file or directory') !== false) {
        $hint = 'A required file or directory is missing on the server (check storage/ and the .env path).';
    }

    return '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Something went wrong</title><style>'
        . 'html,body{margin:0;height:100%;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#eef1f7;color:#101828}'
        . '.w{min-height:100%;display:grid;place-items:center;padding:24px}'
        . '.c{max-width:560px;width:100%;background:#fff;border:1px solid #e7ebf3;border-radius:20px;padding:32px;box-shadow:0 18px 40px -28px rgba(26,63,158,.45)}'
        . '.t{font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:#b42318}'
        . 'h1{margin:8px 0 6px;font-size:21px;letter-spacing:-.01em}'
        . 'p{margin:0;font-size:14px;line-height:1.55;color:#475467}'
        . '.h{margin-top:18px;padding:12px 14px;border-radius:12px;background:#fef0c7;color:#b54708;font-size:13px;font-weight:600}'
        . 'pre{margin-top:18px;padding:14px;border-radius:12px;background:#fbfcfe;border:1px solid #e0e5ee;overflow:auto;font-size:12px;color:#344054;white-space:pre-wrap}'
        . '.a{margin-top:20px;display:flex;gap:10px;flex-wrap:wrap}'
        . 'a,button{font:inherit;font-size:13.5px;font-weight:800;padding:10px 18px;border-radius:12px;cursor:pointer;text-decoration:none}'
        . '.p{background:#1a3f9e;color:#fff;border:0}a.s{background:#fff;color:#344054;border:1px solid #e0e5ee}'
        . '</style></head><body><div class="w"><div class="c">'
        . '<div class="t">Error</div><h1>' . $h($lead) . '</h1>'
        . '<p>' . $h($detail) . '</p>'
        . ($hint !== '' ? '<div class="h">Possible cause: ' . $h($hint) . '</div>' : '')
        . '<div class="a"><a class="p" href="/manage/dashboard">Back to dashboard</a>'
        . '<a class="s" href="/">Home</a>'
        . '<button class="s" onclick="location.reload()">Try again</button></div>'
        . ($isDebug ? '<pre>' . $h($rawMessage) . '</pre>' : '')
        . '</div></div></body></html>';
}
