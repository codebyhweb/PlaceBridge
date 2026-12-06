<?php
/**
 * Fixed top-right toast for flash messages.
 * Auto-dismisses; can be closed manually; stacks vertically.
 */
$flashSuccess = session()->getFlash('success');
$flashError   = session()->getFlash('error');

$toasts = [];
if ($flashSuccess) {
    $toasts[] = ['type' => 'success', 'text' => (string) $flashSuccess];
}
if ($flashError) {
    $toasts[] = ['type' => 'error', 'text' => (string) $flashError];
}

$errors = session()->getFlash('errors');
if (is_array($errors) && $errors) {
    $flat = [];
    foreach ($errors as $bag) {
        foreach ((array) $bag as $msg) {
            $flat[] = (string) $msg;
        }
    }
    if ($flat) {
        $toasts[] = ['type' => 'error', 'text' => implode(' ', array_slice($flat, 0, 3))];
    }
}
?>
<?php if ($toasts): ?>
<div id="acuToasts" class="pointer-events-none fixed right-4 top-4 z-[80] flex w-[min(360px,calc(100vw-2rem))] flex-col gap-2.5">
    <?php foreach ($toasts as $t): ?>
        <?php $ok = $t['type'] === 'success'; ?>
        <div data-toast
             class="acu-toast pointer-events-auto flex items-start gap-3 rounded-xl2 border bg-white px-4 py-3.5 shadow-[0_14px_36px_-10px_rgba(16,24,40,.28)] <?= $ok ? 'border-[#a7e3c0]' : 'border-[#f6c4bf]' ?>">
            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full <?= $ok ? 'bg-okc-bg text-okc-text' : 'bg-dangc-bg text-dangc' ?>">
                <?php if ($ok): ?>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m5 12.5 4.5 4.5L19 7"/>
                    </svg>
                <?php else: ?>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="3" stroke-linecap="round" aria-hidden="true">
                        <path d="M12 7v6"/><path d="M12 17.2v.1"/>
                    </svg>
                <?php endif; ?>
            </span>

            <div class="min-w-0 flex-1">
                <div class="text-[12.5px] font-extrabold <?= $ok ? 'text-okc-text' : 'text-dangc' ?>">
                    <?= $ok ? 'Success' : 'Something went wrong' ?>
                </div>
                <p class="mt-0.5 break-words text-[12.5px] leading-snug text-ink-2"><?= e($t['text']) ?></p>
            </div>

            <button type="button" onclick="acuDismissToast(this)" aria-label="Dismiss"
                    class="mt-0.5 flex h-6 w-6 shrink-0 cursor-pointer items-center justify-center rounded-lg text-muted-2 hover:bg-canvas-2 hover:text-ink">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 6l12 12M18 6 6 18"/>
                </svg>
            </button>
        </div>
    <?php endforeach; ?>
</div>

<?php if (empty($GLOBALS['__acuToastScript'])): $GLOBALS['__acuToastScript'] = true; ?>
<script>
    function acuDismissToast(btn) {
        const toast = btn.closest('[data-toast]');
        if (!toast) return;
        toast.classList.add('acu-toast-out');
        setTimeout(function () {
            toast.remove();
            const wrap = document.getElementById('acuToasts');
            if (wrap && !wrap.children.length) wrap.remove();
        }, 220);
    }
    document.querySelectorAll('#acuToasts [data-toast]').forEach(function (t) {
        setTimeout(function () {
            if (t.isConnected) acuDismissToast(t.querySelector('button'));
        }, 6000);
    });
</script>
<?php endif; ?>
<?php endif; ?>
