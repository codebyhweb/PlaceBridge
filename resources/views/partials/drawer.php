<?php
/**
 * Right-side slide-over panel.
 *
 * Expects:
 *   $drawerId     string  Unique DOM id (no #).
 *   $drawerTitle  string  Panel heading.
 *   $drawerSub    string  Optional supporting line.
 *   $drawerBody   string  Pre-rendered HTML for the body.
 *   $drawerFooter string  Optional pre-rendered HTML pinned to the bottom.
 *   $drawerWidth  string  Optional tailwind max width class.
 */
$drawerWidth = $drawerWidth ?? 'max-w-[460px]';
?>
<div id="<?= e($drawerId) ?>" class="fixed inset-0 z-[60] hidden" role="dialog" aria-modal="true"
     aria-labelledby="<?= e($drawerId) ?>Title">
    <div class="absolute inset-0 bg-[#0b1b3a]/50 opacity-0 transition-opacity duration-200"
         data-drawer-close <?= 'onclick="acuCloseDrawer(\'' . e($drawerId) . '\')"' ?>></div>

    <div class="absolute right-0 top-0 flex h-full w-full <?= e($drawerWidth) ?> translate-x-full flex-col bg-white shadow-[-24px_0_60px_-20px_rgba(16,24,40,.35)] transition-transform duration-300 ease-out"
         data-drawer-panel>
        <div class="flex items-start gap-3 border-b border-line px-6 py-5">
            <div class="min-w-0 flex-1">
                <h2 id="<?= e($drawerId) ?>Title" class="truncate text-[16px] font-extrabold tracking-tight">
                    <?= e($drawerTitle) ?>
                </h2>
                <?php if (!empty($drawerSub)): ?>
                    <p class="mt-0.5 text-[12.5px] text-muted"><?= e($drawerSub) ?></p>
                <?php endif; ?>
            </div>
            <button type="button" <?= 'onclick="acuCloseDrawer(\'' . e($drawerId) . '\')"' ?> aria-label="Close panel"
                    class="flex h-9 w-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-line text-muted-2 hover:bg-canvas-2 hover:text-ink">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2.4" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>

        <div class="acu-drawer-body flex-1 overflow-y-auto px-6 py-5">
            <?= $drawerBody ?>
        </div>

        <?php if (!empty($drawerFooter)): ?>
            <div class="border-t border-line bg-white px-6 py-4">
                <?= $drawerFooter ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($GLOBALS['__acuDrawerScript'])): $GLOBALS['__acuDrawerScript'] = true; ?>
<script>
    function acuOpenDrawer(id) {
        /* Tell the global button hook this was a UI action, not a form submit. */
        window.__acuHandled = true;
        setTimeout(function () { window.__acuHandled = false; }, 0);

        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        const panel = el.querySelector('[data-drawer-panel]');
        const veil  = el.querySelector('[data-drawer-close]');
        if (!panel) return;

        /* Force a reflow so the transition starts from the off-screen position
           instead of being coalesced into one frame (which left the panel
           translated out of view and its buttons unclickable). */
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
           put the panel on-screen outright so the drawer is never unusable. */
        setTimeout(function () {
            if (el.dataset.open !== '1') return;
            if (getComputedStyle(panel).transform !== 'none') {
                panel.classList.remove('translate-x-full');
                panel.classList.add('translate-x-0');
                panel.style.transform = 'translateX(0)';
                if (veil) veil.style.opacity = '1';
            }
        }, 60);
    }

    function acuCloseDrawer(id) {
        const el = document.getElementById(id);
        if (!el) return;
        const panel = el.querySelector('[data-drawer-panel]');
        const veil  = el.querySelector('[data-drawer-close]');
        delete el.dataset.open;
        panel.style.transform = '';
        panel.classList.add('translate-x-full');
        panel.classList.remove('translate-x-0');
        if (veil) {
            veil.style.opacity = '';
            veil.classList.add('opacity-0');
            veil.classList.remove('opacity-100');
        }
        document.body.classList.remove('overflow-hidden');
        setTimeout(function () { el.classList.add('hidden'); }, 240);
    }

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        const open = document.querySelector('[role="dialog"][data-open="1"]');
        if (open) acuCloseDrawer(open.id);
    });
</script>
<?php endif; ?>
