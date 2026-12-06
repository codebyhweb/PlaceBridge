<?php
/**
 * Dedicated "write a logbook entry" screen.
 *
 * The entry body is a rich-text field: the <textarea> is the real form field
 * (so a no-JS client still posts plain text) and AcuLiteEditor attaches to it
 * when JS is available.
 */
use app\services\RichText;

$error = $error ?? null;
$old = (string) ($_POST['content'] ?? '');
$oldWeekEnding = (string) ($_POST['week_ending'] ?? '');
$oldWeekNo = (int) ($_POST['week_no'] ?? ($nextWeek ?? 1));
if ($oldWeekNo < 1) {
    $oldWeekNo = (int) ($nextWeek ?? 1);
}
?>
<link rel="stylesheet" href="/assets/vendor/lite-editor/lite-editor.css">

<div class="acu-fade">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="/portal/monitoring" class="no-underline text-[13.5px] font-extrabold text-navy hover:underline">← Back to entries</a>
        <span class="rounded-full bg-gold-soft px-2.5 py-1 text-[11.5px] font-extrabold uppercase tracking-[0.06em] text-gold-dark">Week <?= (int) $nextWeek ?></span>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 rounded-xl border border-dangc-bg bg-dangc-bg px-4 py-3 text-[13px] font-semibold text-dangc"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="rounded-[20px] border border-line border-t-4 border-t-gold bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="mb-1 text-[20px] font-extrabold">This week's entry</div>
        <p class="mb-5 mt-1 text-[13px] text-muted">Write the entry, attach the signed scanned page, or do both.</p>

        <form method="post" action="/portal/monitoring" enctype="multipart/form-data" id="acuLogForm">
            <?= csrf_field() ?>

            <label for="acuLogContent" class="mb-1.5 block text-[13px] font-bold text-ink-2">What did you work on?</label>
            <textarea id="acuLogContent" name="content" rows="8"
                      class="w-full resize-y rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] leading-relaxed focus:border-navy"
                      placeholder="Describe the tasks and projects you handled this week…"><?= e($old) ?></textarea>

            <div class="mt-4 rounded-xl border border-dashed border-line-2 bg-canvas-2 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-[13px] font-extrabold text-ink-2">Signed logbook page <span class="font-semibold text-muted-2">(optional)</span></div>
                        <p class="mt-0.5 text-[11.5px] text-muted-2">Scan or photograph the printed page for the week ending and upload it here (PDF, JPG, PNG, WEBP · max 8 MB).</p>
                    </div>
                    <label class="cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[12.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">
                        <input type="file" name="signed_page" accept=".pdf,.jpg,.jpeg,.png,.webp" class="sr-only"
                               onchange="document.getElementById('aculogFileName').textContent = this.files[0] ? this.files[0].name : 'No file chosen'">
                        Choose file
                    </label>
                </div>
                <div id="aculogFileName" class="mt-2 truncate text-[12px] font-semibold text-muted">No file chosen</div>
            </div>

            <div class="mt-5 grid grid-cols-3 items-end gap-5 max-[900px]:grid-cols-1">
                <div>
                    <label for="acuLogWeek" class="mb-1.5 block text-[13px] font-bold text-ink-2">Week number</label>
                    <input id="acuLogWeek" name="week_no" type="number" min="1" value="<?= $oldWeekNo ?>"
                           class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                </div>
                <div>
                    <label for="acuLogEnding" class="mb-1.5 block text-[13px] font-bold text-ink-2">Week ending</label>
                    <input id="acuLogEnding" name="week_ending" type="date" value="<?= e($oldWeekEnding) ?>"
                           class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                </div>
                <div class="flex justify-end max-[900px]:justify-start">
                    <button type="submit" class="cursor-pointer rounded-xl bg-navy px-7 py-3.5 text-[14.5px] font-extrabold text-white hover:bg-navy-dark">Submit entry</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="/assets/vendor/lite-editor/lite-editor.js"></script>
<script>
    (function () {
        var el = document.getElementById('acuLogContent');
        if (!el || !window.AcuLiteEditor) return;

        var editor = AcuLiteEditor.mount(el, {
            placeholder: 'Describe the tasks and projects you handled this week…',
            maxChars: <?= (int) RichText::MAX_CHARS ?>
        });
        if (!editor) return;

        // Keep the client honest about the same limit the server enforces.
        var form = document.getElementById('acuLogForm');
        form.addEventListener('submit', function (e) {
            if (editor.isOverLimit()) {
                e.preventDefault();
                alert('Your entry is too long. Please shorten it before submitting.');
                editor.focus();
            }
        });
    })();
</script>
