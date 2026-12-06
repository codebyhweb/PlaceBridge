<?php
/**
 * Small view helpers for form controls.
 *
 * Loaded once per request from partials/head.php.
 */

if (!function_exists('pw_field')) {
    /**
     * Render a password input wrapped with a show/hide (eye) toggle.
     *
     * @param string $name         input name attribute
     * @param array  $opts         id, class, placeholder, autocomplete, required,
     *                             value, disabled, minlength, wrapClass, aria
     * @return string              ready-to-echo HTML
     */
    function pw_field(string $name, array $opts = []): string
    {
        $id    = (string) ($opts['id'] ?? $name);
        $id    = preg_replace('/[^A-Za-z0-9_\-]/', '_', $id) ?: 'pw';
        $wrap  = (string) ($opts['wrapClass'] ?? 'relative');
        $class = (string) ($opts['class'] ?? '');

        $attrs = [
            'id'                => $id,
            'name'              => $name,
            'type'              => 'password',
            'autocomplete'      => (string) ($opts['autocomplete'] ?? 'current-password'),
            'placeholder'       => (string) ($opts['placeholder'] ?? ''),
            'value'             => (string) ($opts['value'] ?? ''),
            'class'             => trim($class . ' pw-input'),
            'aria-label'        => (string) ($opts['aria'] ?? ''),
        ];

        if (!empty($opts['required']))      { $attrs['required'] = 'required'; }
        if (!empty($opts['disabled']))      { $attrs['disabled'] = 'disabled'; }
        if (!empty($opts['minlength']))     { $attrs['minlength'] = (int) $opts['minlength']; }
        if (!empty($opts['autofocus']))     { $attrs['autofocus'] = 'autofocus'; }

        $html = '<div class="' . e($wrap) . '" data-pw-wrap>';
        $html .= '<input';
        foreach ($attrs as $k => $v) {
            if ($v === '') {
                continue;
            }
            $html .= ' ' . $k . '="' . e($v) . '"';
        }
        $html .= ' data-pw-toggle="1">';

        $html .= '<button type="button" data-pw-toggle-btn aria-label="Show password" title="Show password" tabindex="-1"'
               . ' class="absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg text-muted-2 hover:bg-canvas-2 hover:text-ink">'
               . '<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
               . '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/>'
               . '<circle cx="12" cy="12" r="3"/>'
               . '</svg>'
               . '</button>';

        $html .= '</div>';

        return $html;
    }
}
