<?php
/**
 * One logbook entry, read-only. The body is rendered through RichText::render(),
 * which re-sanitizes the stored value before output.
 */
use app\services\RichText;

$log = $log ?? [];
$body = RichText::render($log['content'] ?? '');
$status = (string) ($log['status'] ?? 'pending');
?>
<link rel="stylesheet" href="/assets/vendor/lite-editor/lite-editor.css">

<div class="acu-fade">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="/portal/monitoring" class="no-underline text-[13.5px] font-extrabold text-navy hover:underline">← Back to entries</a>
        <div class="flex items-center gap-2">
            <?php if (!empty($canEdit)): ?>
                <a href="/portal/monitoring/log/<?= (int) $log['id'] ?>/edit"
                   class="rounded-lg border border-line bg-white px-3.5 py-1.5 text-[12.5px] font-extrabold text-ink-2 no-underline hover:border-navy hover:text-navy">Edit</a>
            <?php endif; ?>
            <span class="rounded-full px-3 py-1.5 text-[12px] font-extrabold <?= $status === 'approved' ? 'bg-okc-bg text-okc-text' : 'bg-warnc-bg text-warnc' ?>">
                <?= e(ucfirst($status)) ?>
            </span>
        </div>
    </div>

    <article class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="mb-1 flex flex-wrap items-center gap-2.5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-navy-light text-[14px] font-extrabold text-navy"><?= (int) ($log['week_no'] ?? 0) ?></span>
            <div>
                <div class="text-[18px] font-extrabold">Week <?= (int) ($log['week_no'] ?? 0) ?></div>
                <div class="text-[12.5px] text-muted-2">
                    <?= e($log['period'] ?: '') ?>
                    <?php if (!empty($log['week_ending'])): ?> · week ending <?= e(date('j M Y', strtotime((string) $log['week_ending']))) ?><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="mt-5 border-t border-line-soft pt-5">
            <?php if ($body !== ''): ?>
                <div class="acu-log-body"><?= $body ?></div>
            <?php else: ?>
                <div class="text-[13.5px] text-muted-2">No written entry — this week was filed as a signed page.</div>
            <?php endif; ?>
        </div>

        <?php if (!empty($log['attachment_path'])): ?>
            <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line bg-canvas-2 px-4 py-3">
                <div class="min-w-0">
                    <div class="text-[13px] font-extrabold text-ink-2">Signed logbook page</div>
                    <div class="truncate text-[12px] text-muted-2"><?= e($log['attachment_name'] ?: 'Uploaded scan') ?></div>
                </div>
                <a href="/portal/monitoring/log/<?= (int) $log['id'] ?>/attachment" target="_blank" rel="noopener"
                   class="rounded-xl border border-line bg-white px-4 py-2 text-[12.5px] font-extrabold text-navy no-underline hover:border-navy">
                    View scan
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($log['supervisor_comment'])): ?>
            <div class="mt-5 rounded-xl border border-line bg-canvas-3 px-4 py-3">
                <div class="text-[11.5px] font-extrabold uppercase tracking-[0.06em] text-muted-2">Supervisor comment</div>
                <p class="mt-1 text-[13.5px] text-ink-2"><?= e($log['supervisor_comment']) ?></p>
            </div>
        <?php endif; ?>
    </article>
</div>
