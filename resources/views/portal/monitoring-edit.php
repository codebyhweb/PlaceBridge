<?php
/**
 * Edit an existing logbook entry. Same editor and fields as the "new entry"
 * screen, pre-filled from the stored record.
 */
use app\services\RichText;

$log = $log ?? [];
$error = $error ?? null;
$old = (string) ($_POST['content'] ?? RichText::fromStored((string) ($log['content'] ?? '')));
$oldWeekEnding = (string) ($_POST['week_ending'] ?? ($log['week_ending'] ?? ''));
$oldWeekNo = (int) ($_POST['week_no'] ?? ($log['week_no'] ?? 1));
if ($oldWeekNo < 1) {
    $oldWeekNo = 1;
}
$hasScan = !empty($log['attachment_path']);
$auto = \app\services\LogbookService::isAuto();
?>
<link rel="stylesheet" href="/assets/vendor/lite-editor/lite-editor.css">

<div class="acu-fade">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="/portal/monitoring/log/<?= (int) $log['id'] ?>" class="no-underline text-[13.5px] font-extrabold text-navy hover:underline">← Back to entry</a>
        <span class="rounded-full bg-gold-soft px-2.5 py-1 text-[11.5px] font-extrabold uppercase tracking-[0.06em] text-gold-dark">Editing week <?= (int) $log['week_no'] ?></span>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 rounded-xl border border-dangc-bg bg-dangc-bg px-4 py-3 text-[13px] font-semibold text-dangc"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="rounded-[20px] border border-line border-t-4 border-t-gold bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="mb-1 text-[20px] font-extrabold">Edit your entry</div>
        <p class="mb-5 mt-1 text-[13px] text-muted">
            <?= $auto
                ? 'Your changes are saved and approved immediately.'
                : 'Your changes will be sent back for review by the SIWES office.' ?>
        </p>

        <form method="post" action="/portal/monitoring/log/<?= (int) $log['id'] ?>" enctype="multipart/form-data" id="acuLogForm">
            <?= csrf_field() ?>

            <label for="acuLogContent" class="mb-1.5 block text-[13px] font-bold text-ink-2">What did you work on?</label>
            <textarea id="acuLogContent" name="content" rows="8"
                      class="w-full resize-y rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] leading-relaxed focus:border-navy"
                      placeholder="Describe the tasks and projects you handled this week…"><?= e($old) ?></textarea>

            <div class="mt-4 rounded-xl border border-dashed border-line-2 bg-canvas-2 p-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <div class="text-[13px] font-extrabold text-ink-2">
                            <?= $hasScan ? 'Replace the signed logbook page' : 'Signed logbook page' ?>
                            <span class="font-semibold text-muted-2">(optional)</span>
                        </div>
                        <p class="mt-0.5 text-[11.5px] text-muted-2">
                            <?php if ($hasScan): ?>
                                A scan is already attached — choose a new file only to replace it.
                            <?php else: ?>
                                Scan or photograph the printed page and upload it (PDF, JPG, PNG, WEBP · max 8 MB).
                            <?php endif; ?>
                        </p>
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
                <div class="flex justify-end gap-2 max-[900px]:justify-start">
                    <a href="/portal/monitoring/log/<?= (int) $log['id'] ?>"
                       class="rounded-xl border border-line bg-white px-5 py-3.5 text-[14.5px] font-bold text-ink-2 no-underline hover:bg-canvas-2">Cancel</a>
                    <button type="submit" class="cursor-pointer rounded-xl bg-navy px-7 py-3.5 text-[14.5px] font-extrabold text-white hover:bg-navy-dark">Save changes</button>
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

        var form = document.getElementById('acuLogForm');
        form.addEventListener('submit', function (e) {
            if (editor.isOverLimit()) {
                e.preventDefault();
                alert('Your entry is too long. Please shorten it before saving.');
                editor.focus();
            }
        });
    })();
</script>
