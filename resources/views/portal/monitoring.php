<?php
/**
 * Logbook entry list. Writing happens on /portal/monitoring/new so the list
 * stays scannable; each row links to the full entry.
 */
use app\services\RichText;

$page = (int) ($page ?? 1);
$total = (int) ($total ?? count($logs ?? []));
$perPage = max(1, (int) ($perPage ?? 10));
$pages = max(1, (int) ceil($total / $perPage));
?>
<div class="acu-fade">
    <div class="mb-[22px] flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <span class="rounded-full bg-navy-light px-3 py-1.5 text-[12px] font-extrabold text-navy">
                <?= $total ?> <?= $total === 1 ? 'entry' : 'entries' ?>
            </span>
            <?php if (!empty($placement)): ?>
                <span class="text-[13px] font-semibold text-muted">Next: week <?= (int) ($nextWeek ?? 1) ?></span>
            <?php endif; ?>
            <span class="rounded-full px-3 py-1.5 text-[11.5px] font-bold <?= \app\services\LogbookService::isAuto() ? 'bg-okc-bg text-okc-text' : 'bg-line-soft text-muted' ?>">
                <?= \app\services\LogbookService::isAuto() ? 'Entries approved automatically' : 'Entries reviewed by the office' ?>
            </span>
        </div>
        <?php if (!empty($placement)): ?>
            <a href="/portal/monitoring/new"
               class="no-underline cursor-pointer rounded-xl bg-navy px-5 py-3 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">
                + New entry
            </a>
        <?php endif; ?>
    </div>

    <?php if (!$placement): ?>
        <div class="mb-[22px] rounded-[20px] border border-warnc-bg bg-warnc-bg px-[18px] py-3.5 text-[13.5px] font-semibold text-warnc">
            Record your placement before adding logbook entries.
            <a href="/portal/placement" class="font-bold text-warnc underline">Go to placement →</a>
        </div>
    <?php endif; ?>

    <div class="rounded-[20px] border border-line bg-white px-[22px] py-2">
        <?php if (!empty($logs)): ?>
            <?php foreach ($logs as $log): ?>
                <?php $hasBody = trim((string) (RichText::isHtml((string) ($log['content'] ?? '')) ? RichText::plainText((string) RichText::fromStored($log['content'])) : ($log['content'] ?? ''))) !== ''; ?>
                <a href="/portal/monitoring/log/<?= (int) $log['id'] ?>"
                   class="flex items-center gap-[18px] border-b border-line-soft py-[15px] no-underline last:border-0 hover:bg-canvas-3">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-navy-light text-[15px] font-extrabold text-navy"><?= (int) $log['week_no'] ?></div>
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-[15px] font-bold text-ink">
                            <?= e($hasBody ? RichText::excerpt($log['content'], 110) : 'Signed logbook page') ?>
                        </div>
                        <div class="mt-0.5 text-[12.5px] text-muted-2">
                            <?= e($log['period'] ?: '') ?>
                            <?php if (!empty($log['week_ending'])): ?> · week ending <?= e(date('j M Y', strtotime((string) $log['week_ending']))) ?><?php endif; ?>
                            <?php if (!empty($log['supervisor_comment'])): ?> · <?= e($log['supervisor_comment']) ?><?php endif; ?>
                        </div>
                        <?php if (!empty($log['attachment_path'])): ?>
                            <span class="mt-1 inline-flex items-center gap-1.5 rounded-lg border border-line bg-canvas-2 px-2.5 py-1 text-[11.5px] font-bold text-navy">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.4 11.05 12.25 20.2a5 5 0 0 1-7.07-7.07l9.19-9.19a3 3 0 1 1 4.24 4.24l-9.2 9.19a1 1 0 0 1-1.41-1.41l8.49-8.49"/></svg>
                                Signed page attached
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="shrink-0 rounded-full px-3 py-1.5 text-[12px] font-extrabold <?= $log['status'] === 'approved' ? 'bg-okc-bg text-okc-text' : 'bg-warnc-bg text-warnc' ?>">
                        <?= e(ucfirst((string) $log['status'])) ?>
                    </div>
                    <svg class="h-4 w-4 shrink-0 text-muted-2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="py-12 text-center">
                <div class="text-[15px] font-extrabold">No logbook entries yet.</div>
                <?php if (!empty($placement)): ?>
                    <a href="/portal/monitoring/new" class="mt-2 inline-block text-[13.5px] font-extrabold text-navy underline">Write your first entry →</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($pages > 1): ?>
        <div class="mt-4 flex items-center justify-between text-[13px] font-semibold text-muted">
            <span>Page <?= $page ?> of <?= $pages ?></span>
            <div class="flex gap-2">
                <?php if ($page > 1): ?>
                    <a href="/portal/monitoring?page=<?= $page - 1 ?>" class="rounded-lg border border-line bg-white px-3 py-1.5 font-bold text-navy no-underline hover:border-navy">Previous</a>
                <?php endif; ?>
                <?php if ($page < $pages): ?>
                    <a href="/portal/monitoring?page=<?= $page + 1 ?>" class="rounded-lg border border-line bg-white px-3 py-1.5 font-bold text-navy no-underline hover:border-navy">Next</a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
