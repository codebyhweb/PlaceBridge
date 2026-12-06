<?php
/** @var \app\models\AttachmentLetter $letter @var \app\models\User $student */

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
?>

<div class="acu-fade grid items-start gap-5 lg:grid-cols-[380px_minmax(0,1fr)]">

    <!-- Editor -->
    <div class="rounded-[20px] border border-line bg-white">
        <div class="flex items-center justify-between border-b border-line-soft px-6 py-4">
            <div>
                <div class="text-[15px] font-extrabold">Letter details</div>
                <p class="mt-0.5 text-[12px] text-muted">Changes apply immediately</p>
            </div>
            <a href="/manage/letters/<?= e($letter->uuid) ?>/print" target="_blank"
               class="rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 no-underline hover:border-navy hover:text-navy">Print</a>
        </div>

        <form method="post" action="/manage/letters/<?= e($letter->uuid) ?>/update" class="px-6 py-5">
            <?= csrf_field() ?>

            <div class="mb-4">
                <label class="<?= $labelCls ?>">Student</label>
                <input value="<?= e($student?->fullName() ?? 'Unknown') ?>" disabled
                       class="w-full rounded-xl border border-line-2 bg-canvas-2 px-3.5 py-2.5 text-[13px] text-muted">
            </div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>">Reference</label>
                <input name="reference" value="<?= e($letter->reference) ?>" class="<?= $inputCls ?> font-mono">
            </div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>">Organisation name</label>
                <input name="organisation_name" required value="<?= e($letter->organisation_name) ?>"
                       placeholder="Techpoint Nigeria Ltd" class="<?= $inputCls ?>">
            </div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>">City / State</label>
                <input name="organisation_city" value="<?= e($letter->organisation_city ?? '') ?>"
                       placeholder="Victoria Island, Lagos" class="<?= $inputCls ?>">
            </div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>">Address</label>
                <textarea name="organisation_address" rows="2" placeholder="12 Adeola Odeku Street"
                          class="<?= $inputCls ?>"><?= e($letter->organisation_address ?? '') ?></textarea>
            </div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>">Address the letter to</label>
                <input name="attention" value="<?= e($letter->attention ?? '') ?>"
                       placeholder="e.g. The Managing Director" class="<?= $inputCls ?>">
                <p class="mt-1 text-[11.5px] text-muted-2">Leave blank to address the organisation with no specific officer.</p>
            </div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>">Letter date</label>
                <input name="letter_date" type="date" value="<?= e($letter->letter_date ?? date('Y-m-d')) ?>" class="<?= $inputCls ?>">
            </div>

            <div class="mb-5">
                <label class="<?= $labelCls ?>">Body override <span class="font-semibold text-muted-2">(optional)</span></label>
                <textarea name="body_override" rows="5"
                          placeholder="Leave blank to use the standard letter wording"
                          class="<?= $inputCls ?>"><?= e($letter->body_override ?? '') ?></textarea>
                <p class="mt-1 text-[11.5px] text-muted-2">Basic HTML is allowed. Overrides only the middle paragraphs.</p>
            </div>

            <button type="submit"
                    class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">
                Save changes
            </button>
        </form>
    </div>

    <!-- Live preview -->
    <div class="min-w-0 rounded-[20px] border border-line bg-canvas-2 p-4">
        <div class="mb-3 flex items-center justify-between">
            <div class="text-[13px] font-extrabold text-ink-2">Preview</div>
            <a href="/manage/letters" class="text-[12.5px] font-bold text-navy no-underline">← All letters</a>
        </div>
        <div class="acu-sheet-wrap overflow-auto rounded-xl bg-canvas-3 p-3">
            <div class="acu-sheet mx-auto bg-white shadow-[0_10px_40px_-12px_rgba(16,24,40,.28)]"
                 style="width:210mm; min-height:297mm; padding:12mm 16mm; box-sizing:border-box;">
                <?= \app\services\LetterRenderer::body($letter, $student) ?>
            </div>
        </div>
    </div>
</div>

<style>
  /* The sheet is a fixed 210mm wide; JS scales it to fit the column. */
  .acu-sheet-wrap { overflow: hidden; }
  .acu-sheet-wrap .acu-sheet { transform-origin: top left; }
  @media (max-width: 1023px) {
      .acu-sheet-wrap { overflow-x: auto; }
  }
</style>

<script>
(function () {
    var A4 = 793.7; // 210mm at 96dpi

    function fit() {
        var wrap = document.querySelector('.acu-sheet-wrap');
        var sheet = wrap && wrap.querySelector('.acu-sheet');
        if (!wrap || !sheet) return;

        sheet.style.transform = 'none';
        sheet.style.marginBottom = '0';

        if (window.innerWidth < 1024) return; // stacked layout scrolls instead

        var avail = wrap.clientWidth - 24; // minus the padding
        if (avail <= 0) return;

        var scale = Math.min(1, avail / A4);
        sheet.style.transform = 'scale(' + scale + ')';
        // Collapse the dead space transform:scale leaves behind.
        sheet.style.marginBottom = -(sheet.offsetHeight * (1 - scale)) + 'px';
    }

    document.addEventListener('DOMContentLoaded', fit);
    window.addEventListener('resize', fit);
    window.addEventListener('load', fit);
})();
</script>
