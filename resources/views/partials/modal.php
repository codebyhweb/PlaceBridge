<?php
/**
 * Slide-over dialog. Same calling convention as partials/drawer.php so the two
 * can be swapped without rewriting a view — but it slides in from the RIGHT edge
 * exactly like the right-side drawer, and its panel is pinned to the viewport
 * height.
 *
 * Expects:
 *   $modalId      string  Unique DOM id (no #).
 *   $modalTitle   string  Heading.
 *   $modalSub     string  Optional supporting line.
 *   $modalBody    string  Pre-rendered HTML for the body.
 *   $modalFooter  string  Optional pre-rendered HTML pinned to the bottom.
 *   $modalWidth   string  Optional tailwind max width class.
 *   $modalOpen    bool    Optional — render already open.
 */
$modalWidth = $modalWidth ?? 'max-w-[520px]';
$modalOpen  = $modalOpen ?? false;
?>
<div id="<?= e($modalId) ?>" class="acu-modal fixed inset-0 z-[70] <?= $modalOpen ? '' : 'hidden' ?>" role="dialog" aria-modal="true"
     aria-labelledby="<?= e($modalId) ?>Title">
    <div class="acu-modal-backdrop absolute inset-0 bg-[#0b1b3a]/50 <?= $modalOpen ? 'opacity-100' : 'opacity-0' ?> transition-opacity duration-200"
         data-modal-close <?= 'onclick="acuCloseModal(\'' . e($modalId) . '\')"' ?>></div>

    <div class="acu-modal-panel absolute right-0 top-0 flex h-full w-full <?= e($modalWidth) ?> flex-col bg-white shadow-[-24px_0_60px_-20px_rgba(16,24,40,.35)] <?= $modalOpen ? 'translate-x-0' : 'translate-x-full' ?> transition-transform duration-300 ease-out"
         data-modal-panel>
        <div class="flex items-start gap-3 border-b border-line px-6 py-5">
            <div class="min-w-0 flex-1">
                <h2 id="<?= e($modalId) ?>Title" class="truncate text-[16px] font-extrabold tracking-tight"><?= e($modalTitle) ?></h2>
                <?php if (!empty($modalSub)): ?>
                    <p class="mt-0.5 text-[12.5px] text-muted"><?= e($modalSub) ?></p>
                <?php endif; ?>
            </div>
            <button type="button" <?= 'onclick="acuCloseModal(\'' . e($modalId) . '\')"' ?> aria-label="Close panel"
                    class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-line text-muted-2 hover:bg-canvas-2 hover:text-ink">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>

        <div class="acu-modal-body flex-1 overflow-y-auto px-6 py-5">
            <?= $modalBody ?>
        </div>

        <?php if (!empty($modalFooter)): ?>
            <div class="border-t border-line bg-white px-6 py-4">
                <?= $modalFooter ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($GLOBALS['__acuModalScript'])): $GLOBALS['__acuModalScript'] = true; ?>
<script>
    function acuOpenModal(id) {
        var el = document.getElementById(id);
        if (!el) return;

        /* Tell the global button hook this was a UI action, not a form submit. */
        window.__acuHandled = true;
        setTimeout(function () { window.__acuHandled = false; }, 0);

        el.classList.remove('hidden');
        var panel = el.querySelector('[data-modal-panel]');
        var veil  = el.querySelector('.acu-modal-backdrop');
        if (!panel) return;

        /* Force a reflow so the transition starts from the off-screen position
           instead of being coalesced into one frame. */
        void panel.offsetWidth;
        panel.classList.remove('translate-x-full');
        panel.classList.add('translate-x-0');
        if (veil) {
            veil.classList.remove('opacity-0');
            veil.classList.add('opacity-100');
        }
        document.body.classList.add('overflow-hidden');
        el.dataset.open = '1';

        /* Safety net: if a stylesheet/vendor race swallowed the class swap,
           put the panel on-screen outright so it is never unusable. */
        setTimeout(function () {
            if (el.dataset.open !== '1') return;
            if (getComputedStyle(panel).transform !== 'none') {
                panel.classList.remove('translate-x-full');
                panel.classList.add('translate-x-0');
                panel.style.transform = 'translateX(0)';
                if (veil) veil.style.opacity = '1';
            }
        }, 60);

        var focusable = el.querySelector('textarea, input:not([type="hidden"]):not([type="radio"]):not([type="checkbox"]), select, button');
        if (focusable) setTimeout(function () { focusable.focus(); }, 140);
    }

    function acuCloseModal(id) {
        var el = document.getElementById(id);
        if (!el) return;
        var panel = el.querySelector('[data-modal-panel]');
        var veil  = el.querySelector('.acu-modal-backdrop');
        delete el.dataset.open;
        if (panel) {
            panel.style.transform = '';
            panel.classList.add('translate-x-full');
            panel.classList.remove('translate-x-0');
        }
        if (veil) {
            veil.style.opacity = '';
            veil.classList.add('opacity-0');
            veil.classList.remove('opacity-100');
        }
        document.body.classList.remove('overflow-hidden');
        setTimeout(function () { el.classList.add('hidden'); }, 240);
    }

    document.addEventListener('keydown', function (ev) {
        if (ev.key !== 'Escape') return;
        var open = document.querySelector('.acu-modal:not(.hidden)');
        if (open) acuCloseModal(open.id);
    });

    /* Let any [data-modal-open="id"] element open its dialog. */
    document.addEventListener('click', function (ev) {
        var trigger = ev.target.closest('[data-modal-open]');
        if (!trigger) return;
        ev.preventDefault();
        acuOpenModal(trigger.getAttribute('data-modal-open'));
    });
</script>
<?php endif; ?>
