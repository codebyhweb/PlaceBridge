<?php
/** @var array $announcements */
use app\models\Announcement;

$priorityClass = [
    'urgent' => ['bg-dangc-bg text-dangc', 'Urgent'],
    'important' => ['bg-warnc-bg text-warnc', 'Important'],
    'normal' => ['bg-line-soft text-muted', 'Notice'],
];
?>

<div class="acu-fade">
    <div class="mb-5 rounded-[20px] border border-line border-t-4 border-t-gold bg-white px-[26px] py-5">
        <div class="text-[16px] font-extrabold">From the SIWES office</div>
        <p class="mt-1 text-[13px] text-muted">Orientation dates, deadlines, venue changes and other programme notices.</p>
    </div>

    <?php if (!empty($announcements)): ?>
        <div class="flex flex-col gap-4">
            <?php foreach ($announcements as $a): ?>
                <?php [$pClass, $pLabel] = $priorityClass[$a['priority'] ?? 'normal'] ?? $priorityClass['normal']; ?>
                <article class="rounded-[18px] border <?= (int) ($a['pinned'] ?? 0) === 1 ? 'border-gold/60 bg-[#fffdf6]' : 'border-line bg-white' ?> px-[26px] py-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <?php if ((int) ($a['pinned'] ?? 0) === 1): ?>
                            <span class="rounded-full bg-gold-soft px-2.5 py-1 text-[10.5px] font-extrabold uppercase tracking-wide text-gold-dark">Pinned</span>
                        <?php endif; ?>
                        <span class="rounded-full px-2.5 py-1 text-[10.5px] font-extrabold uppercase tracking-wide <?= $pClass ?>"><?= e($pLabel) ?></span>
                        <span class="text-[12px] font-semibold text-muted-2">
                            <?= e(date('j M Y', strtotime((string) ($a['published_at'] ?: $a['created_at'])))) ?>
                        </span>
                    </div>
                    <h2 class="mt-2.5 text-[18px] font-extrabold leading-snug tracking-tight"><?= e($a['title']) ?></h2>
                    <?php if (!empty($a['body'])): ?>
                        <div class="mt-2 whitespace-pre-line text-[14px] leading-relaxed text-ink-3"><?= e($a['body']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($a['expires_at'])): ?>
                        <div class="mt-3 text-[12px] font-semibold text-muted-2">Valid until <?= e(date('j M Y', strtotime((string) $a['expires_at']))) ?></div>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="rounded-[20px] border border-line bg-white px-6 py-16 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-line-soft text-muted-2">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l4 4V6L6 10H4a1 1 0 0 0-1 1z"/><path d="M14 7.5a5 5 0 0 1 0 9"/><path d="M17 5a9 9 0 0 1 0 14"/></svg>
            </div>
            <div class="mt-3 text-[15px] font-extrabold">No announcements yet</div>
            <p class="mt-1 text-[13px] text-muted">New notices from the SIWES office will appear here.</p>
        </div>
    <?php endif; ?>
</div>
