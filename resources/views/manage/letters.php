<?php
/** @var array $rows @var array $pager @var string $search */
?>

<div class="acu-fade">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <form method="get" action="/manage/letters" class="flex flex-wrap items-center gap-2">
            <input name="q" value="<?= e($search) ?>" placeholder="Search organisation, reference or student"
                   class="w-[320px] max-w-full rounded-xl border border-line-2 bg-white px-3.5 py-2.5 text-[13.5px] focus:border-navy">
            <button type="submit" class="cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:border-[#c7d0e4]">Search</button>
            <?php if ($search !== ''): ?>
                <a href="/manage/letters" class="rounded-xl px-3 py-2.5 text-[13.5px] font-bold text-navy no-underline">Clear</a>
            <?php endif; ?>
        </form>
    </div>

    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-line text-[11px] uppercase tracking-[0.07em] text-muted-2">
                        <th class="px-5 py-3.5 font-extrabold">Student</th>
                        <th class="px-4 py-3.5 font-extrabold">Reference</th>
                        <th class="px-4 py-3.5 font-extrabold">Organisation</th>
                        <th class="px-4 py-3.5 font-extrabold">Date</th>
                        <th class="px-5 py-3.5 text-right font-extrabold">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $name = trim(($r['last_name'] ?? '') . ', ' . ($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? ''));
                        ?>
                        <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3">
                            <td class="px-5 py-3.5">
                                <div class="text-[13.5px] font-bold"><?= e($name ?: 'Unknown') ?></div>
                                <div class="font-mono text-[11.5px] text-muted-2"><?= e($r['username'] ?? '') ?></div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-[12px]"><?= e($r['reference']) ?></td>
                            <td class="px-4 py-3.5">
                                <div class="text-[13px] font-bold"><?= e($r['organisation_name']) ?></div>
                                <div class="text-[11.5px] text-muted-2"><?= e($r['organisation_city'] ?: '—') ?></div>
                            </td>
                            <td class="px-4 py-3.5 text-[12.5px] text-muted">
                                <?= e(date('j M Y', strtotime((string) ($r['letter_date'] ?: $r['created_at'])))) ?>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex justify-end items-center gap-1.5">
                                    <a href="/manage/letters/<?= e($r['uuid']) ?>/print" target="_blank" rel="noopener"
                                       title="Print letter" aria-label="Print letter"
                                       class="flex h-8 w-8 items-center justify-center rounded-lg border border-line text-ink-2 no-underline hover:border-navy hover:text-navy">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/>
                                        </svg>
                                    </a>
                                    <a href="/manage/letters/<?= e($r['uuid']) ?>/edit"
                                       title="Edit letter" aria-label="Edit letter"
                                       class="flex h-8 w-8 items-center justify-center rounded-lg border border-line text-ink-2 no-underline hover:border-navy hover:text-navy">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>
                                        </svg>
                                    </a>
                                    <form method="post" action="/manage/letters/<?= e($r['uuid']) ?>/delete" class="m-0"
                                          onsubmit="return confirm('Delete this letter?')">
                                        <?= csrf_field() ?>
                                        <button type="submit" title="Delete letter" aria-label="Delete letter"
                                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line text-[#b42318] hover:border-[#f6c4bf] hover:bg-[#fee4e2]">
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 15H6L5 6"/><path d="M10 11v6M14 11v6"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="px-5 py-14 text-center text-[13.5px] text-muted-2">No letters issued yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>
