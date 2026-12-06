<?php
/**
 * Shared <head> for every Acuplace screen.
 * Tailwind Play CDN + the ACU design tokens from the UI prototypes.
 * Pass $title before including.
 */
$pageTitle = $title ?? 'SIWES';
?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= e($pageTitle) ?> — Ajayi Crowther University SIWES</title>
<link rel="icon" href="/assets/img/icon-192.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      fontFamily: { sans: ['Manrope', 'system-ui', 'sans-serif'] },
      colors: {
        navy:  { DEFAULT: '#1a3f9e', dark: '#14337f', light: '#e9eefb' },
        gold:  { DEFAULT: '#d8a92a', dark: '#a07a1e', soft: '#fbf1d8' },
        ink:   { DEFAULT: '#101828', 2: '#344054', 3: '#475467' },
        muted: { DEFAULT: '#667085', 2: '#98a2b3' },
        line:  { DEFAULT: '#e7ebf3', 2: '#e0e5ee', soft: '#f1f3f8' },
        canvas:{ DEFAULT: '#eef1f7', 2: '#f4f6fb', 3: '#fbfcfe' },
        okc:   { DEFAULT: '#12a150', text: '#12784a', bg: '#e7f6ee' },
        warnc: { DEFAULT: '#b54708', bg: '#fef0c7' },
        dangc: { DEFAULT: '#b42318', bg: '#fee4e2' },
      },
      borderRadius: { xl2: '20px', xl3: '22px' },
      boxShadow: { card: '0 1px 2px rgba(16,24,40,.04)' },
    }
  }
}
</script>
<style>
  html, body { margin: 0; padding: 0; }
  body { font-family: 'Manrope', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
  input:focus, textarea:focus, select:focus { outline: none; }
  @keyframes acuFade { from { opacity: 0; transform: translateY(6px); } to { opacity: 1; transform: translateY(0); } }
  .acu-fade { animation: acuFade .3s ease; }
  @keyframes acuToastIn { from { opacity: 0; transform: translateX(22px) scale(.98); } to { opacity: 1; transform: translateX(0) scale(1); } }
  @keyframes acuToastOut { from { opacity: 1; transform: translateX(0); } to { opacity: 0; transform: translateX(22px); } }
  .acu-toast { animation: acuToastIn .28s cubic-bezier(.22,.9,.3,1); }
  .acu-toast-out { animation: acuToastOut .2s ease forwards; }
  ::-webkit-scrollbar { width: 10px; height: 10px; }
  ::-webkit-scrollbar-thumb { background: #d5dbe6; border-radius: 8px; border: 3px solid #eef1f7; }

  /* ---- password eye toggle ---- */
  [data-pw-wrap] > .pw-input { padding-right: 2.75rem; }
  [data-pw-toggle-btn].is-on { background: #e9eefb; }
  [data-pw-toggle-btn].is-on, [data-pw-toggle-btn].is-on:hover { color: #1a3f9e; }

  /* ---- busy / loading buttons ---- */
  @keyframes acuSpin { to { transform: rotate(360deg); } }
  .acu-pw {
    display: inline-block; width: 13px; height: 13px; flex: 0 0 auto;
    border-radius: 999px; border: 2px solid currentColor; border-right-color: transparent;
    animation: acuSpin .6s linear infinite; vertical-align: -2px;
  }
  button.acu-busy, .acu-busy { position: relative; cursor: progress !important; opacity: .78; }
  button[data-acu-busy] > .acu-busy-label { display: inline-flex; align-items: center; gap: .5rem; }
  .acu-busy-overlay { position: absolute !important; inset: 0; display: flex; align-items: center; justify-content: center; }
  .acu-busy-overlay > .acu-pw { width: 15px; height: 15px; }
  a.acu-busy { pointer-events: none; opacity: .7; }
</style>
<?php require_once __DIR__ . '/ui-helpers.php'; ?>
<script>
/* ---------------------------------------------------------------- password eye toggle */
document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-pw-toggle-btn]') : null;
    if (!b) return;
    e.preventDefault();
    var wrap = b.closest('[data-pw-wrap]');
    var inp  = wrap && wrap.querySelector('.pw-input');
    if (!inp) return;
    var show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    b.classList.toggle('is-on', show);
    b.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    b.title = show ? 'Hide password' : 'Show password';
});

/* ------------------------------------------------------------- disabled + loading buttons */
(function () {
    var BUSY_ATTR = 'data-acu-busy';

    function isBusy(el) { return !!el.getAttribute(BUSY_ATTR); }

    /* Swap the label in place instead of nesting: a <div> inside <button> breaks the
       flex layout of buttons that wrap their text in a flex div, menuitem rows, or
       that submit a form through form="id". */
    function needsOverlay(el) {
        var cs = window.getComputedStyle(el);
        return cs.display === 'flex' || cs.display === 'inline-flex' || el.hasAttribute('form');
    }

    window.acuBusy = function (el) {
        if (!el || isBusy(el)) return false;

        if (el.tagName === 'A') {
            el.classList.add('acu-busy');
            el.setAttribute(BUSY_ATTR, '1');
            el.setAttribute('aria-busy', 'true');
            return true;
        }

        var spinner = document.createElement('span');
        spinner.className = 'acu-pw';
        spinner.setAttribute('aria-hidden', 'true');

        if (needsOverlay(el)) {
            var lay = document.createElement('span');
            lay.className = 'acu-busy-overlay';
            lay.appendChild(spinner);
            el.appendChild(lay);
        } else {
            var label = document.createElement('span');
            label.className = 'acu-busy-label';
            while (el.firstChild) label.appendChild(el.firstChild);
            label.appendChild(spinner);
            el.appendChild(label);
        }

        el.classList.add('acu-busy');
        el.setAttribute(BUSY_ATTR, '1');
        el.setAttribute('aria-busy', 'true');

        /* Defer so the button's own click/submit handlers still see an enabled control. */
        setTimeout(function () {
            try { el.disabled = true; } catch (err) { /* not a form control */ }
        }, 0);

        return true;
    };

    window.acuUnbusy = function (el) {
        if (!el || !isBusy(el)) return;
        el.disabled = false;
        el.classList.remove('acu-busy');
        el.removeAttribute(BUSY_ATTR);
        el.removeAttribute('aria-busy');
        var o = el.querySelector('.acu-busy-overlay');
        if (o) { o.remove(); return; }
        var l = el.querySelector('.acu-busy-label');
        if (l) {
            while (l.firstChild) {
                if (l.firstChild.classList && l.firstChild.classList.contains('acu-pw')) { l.removeChild(l.firstChild); continue; }
                el.appendChild(l.firstChild);
            }
            l.remove();
        }
    };

    /* Safety net: a busy control must never stay stuck after a bfcache restore. */
    window.addEventListener('pageshow', function (e) {
        if (e.persisted) {
            document.querySelectorAll('[' + BUSY_ATTR + ']').forEach(function (b) { acuUnbusy(b); });
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form) return;
        /* Forms that must never show a spinner (e.g. a menu row that swaps the page). */
        if (form.hasAttribute('data-acu-no-busy')) return;
        /* Client-side validation failed -> never show a spinner. */
        if (form.checkValidity && !form.checkValidity()) return;

        var btn = form._submitter || document.activeElement;
        var ok  = btn && btn.tagName === 'BUTTON' && btn.type === 'submit' && btn.form === form;
        if (!ok) {
            btn = null;
            var candidates = form.querySelectorAll('button[type="submit"], button:not([type])');
            if (candidates.length === 1) btn = candidates[0];
        }
        if (!btn) return;

        /* Inline onsubmit="return confirm(...)" cancels the event - respect it. */
        if (e.defaultPrevented) return;
        setTimeout(function () {
            if (!e.defaultPrevented && btn.isConnected) acuBusy(btn);
        }, 0);
    }, true); /* capture: still runs when a view handler stops propagation */

    document.addEventListener('click', function (e) {
        var t = e.target;
        if (!t || !t.closest) return;

        /* 1. links that download / export / print (GET) - show that work is happening */
        var a = t.closest('a');
        if (a && !a.classList.contains('acu-busy')) {
            var tgt   = (a.getAttribute('target') || '').toLowerCase();
            var href  = a.getAttribute('href') || '';
            var isDoc = /(\/pdf|\/print|\/download|\/export|\/csv)(\?|$)/i.test(href);
            if (tgt !== '_blank' && isDoc) acuBusy(a);
        }

        /* 2. POST buttons that do not go through a submit event (form.submit(), onclick) */
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (window.__acuHandled || window.__acuConfirming) return;
        var b = t.closest('button[type="submit"], button:not([type])');
        if (!b || isBusy(b)) return;
        if (b.form && b.form.hasAttribute('data-acu-no-busy')) return;
        if (b.form && b.form.checkValidity && !b.form.checkValidity()) return;

        /* Defer until every view-level handler (drawers, importers, filters) has decided. */
        setTimeout(function () {
            if (e.defaultPrevented || window.__acuHandled || window.__acuConfirming || isBusy(b)) return;
            /* Native GET forms swap the page instantly; there is nothing to wait for. */
            var f = b.form;
            if (f && (f.getAttribute('method') || '').toLowerCase() !== 'post') return;
            acuBusy(b);
        }, 0);
    }, true);
})();
</script>
</head>
