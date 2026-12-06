<?php
/**
 * Attach-a-file control for support forms.
 *
 * Expects:
 *   $supportFieldId  string  Unique DOM id for the file input.
 * Optional:
 *   $supportLabel    string  Small caption above the control.
 */
$supportFieldId = $supportFieldId ?? 'supportFile';
$supportLabel = $supportLabel ?? 'Attachment';
?>
<div>
    <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2"><?= e($supportLabel) ?> <span class="font-semibold text-muted-2">(optional)</span></label>

    <input type="file" name="attachment" id="<?= e($supportFieldId) ?>" class="sr-only"
           accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
           onchange="acuSupportFilePicked(this)">

    <label for="<?= e($supportFieldId) ?>"
           class="flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-line-2 bg-canvas-3 px-3.5 py-3 transition hover:border-navy hover:bg-canvas-2">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-navy ring-1 ring-line">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.4 11.05 12.25 20.2a5.5 5.5 0 0 1-7.78-7.78l9.2-9.19a3.5 3.5 0 0 1 4.95 4.95l-9.2 9.19a1.5 1.5 0 0 1-2.12-2.12l8.49-8.49"/></svg>
        </span>
        <span class="min-w-0 flex-1" data-file-label>
            <span class="block text-[13.5px] font-bold text-ink-2" data-file-name>Choose a file</span>
            <span class="block text-[11.5px] text-muted-2">PDF, JPG, PNG, WEBP or Word · up to 10 MB</span>
        </span>
        <span data-file-clear class="hidden shrink-0 cursor-pointer rounded-lg px-2 py-1 text-[12px] font-bold text-dangc hover:bg-dangc-bg"
              onclick="event.preventDefault(); acuSupportClearFile(this);">Remove</span>
    </label>
</div>

<?php if (empty($GLOBALS['__acuSupportFileScript'])): $GLOBALS['__acuSupportFileScript'] = true; ?>
<script>
    function acuSupportFilePicked(input) {
        var wrap = input.closest('div');
        var name = wrap.querySelector('[data-file-name]');
        var clear = wrap.querySelector('[data-file-clear]');
        if (input.files && input.files.length) {
            var f = input.files[0];
            name.textContent = f.name + ' · ' + (f.size < 1048576
                ? Math.max(1, Math.round(f.size / 1024)) + ' KB'
                : (f.size / 1048576).toFixed(1) + ' MB');
            name.classList.add('text-navy');
            clear.classList.remove('hidden');
        } else {
            name.textContent = 'Choose a file';
            name.classList.remove('text-navy');
            clear.classList.add('hidden');
        }
    }

    function acuSupportClearFile(btn) {
        var wrap = btn.closest('div');
        var input = wrap.querySelector('input[type="file"]');
        var name = wrap.querySelector('[data-file-name]');
        input.value = '';
        name.textContent = 'Choose a file';
        name.classList.remove('text-navy');
        wrap.querySelector('[data-file-clear]').classList.add('hidden');
    }
</script>
<?php endif; ?>
