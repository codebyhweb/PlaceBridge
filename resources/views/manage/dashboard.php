<?php
$cards = [
    ['label' => 'Students', 'value' => $stats['students'], 'meta' => 'Registered', 'accent' => false, 'ok' => false],
    ['label' => 'Pending clearances', 'value' => $stats['clearances'], 'meta' => 'Awaiting approval', 'accent' => true, 'ok' => false],
    ['label' => 'Payments to confirm', 'value' => $stats['payments'], 'meta' => 'With the bursary', 'accent' => false, 'ok' => false],
    ['label' => 'Active placements', 'value' => $stats['placements'], 'meta' => 'In training', 'accent' => false, 'ok' => true],
    ['label' => 'Defences scheduled', 'value' => $stats['defence'], 'meta' => 'Upcoming', 'accent' => false, 'ok' => false],
    ['label' => 'Reports to review', 'value' => $stats['reports'], 'meta' => 'Submitted', 'accent' => true, 'ok' => false],
    ['label' => 'Library documents', 'value' => $stats['documents'], 'meta' => 'Published', 'accent' => false, 'ok' => true],
];
$setupErrors = $setupErrors ?? [];
?>
<div class="acu-fade">
    <?php if ($setupErrors): ?>
        <div class="mb-5 rounded-[16px] border border-[#f6c4bf] bg-[#fee4e2] px-5 py-4">
            <div class="text-[13.5px] font-extrabold text-[#b42318]">Some dashboard data could not be loaded</div>
            <p class="mt-1 text-[12.5px] leading-relaxed text-[#b42318]">
                The database looks incomplete for: <b><?= e(implode(', ', $setupErrors)) ?></b>.
                Run <b>php nexa migrate</b> on the server, then reload this page.
                The rest of the console keeps working.
            </p>
        </div>
    <?php endif; ?>
    <div class="mb-5 grid grid-cols-2 gap-5 xl:grid-cols-4 max-[900px]:grid-cols-1">
        <?php foreach ($cards as $card): ?>
            <div class="rounded-[18px] border border-line bg-white p-[22px] <?= $card['accent'] ? 'border-t-[3px] border-t-gold' : '' ?>">
                <div class="text-[11.5px] font-extrabold uppercase tracking-wide text-muted-2"><?= e($card['label']) ?></div>
                <div class="mt-1.5 text-[26px] font-extrabold tracking-tight <?= $card['ok'] ? 'text-okc' : '' ?>"><?= (int) $card['value'] ?></div>
                <div class="mt-1 text-[12px] font-bold text-muted"><?= e($card['meta']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="grid gap-5 lg:grid-cols-2 max-[900px]:grid-cols-1">
        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="mb-4 flex items-center justify-between">
                <div class="text-[15px] font-extrabold">Latest submissions</div>
                <a href="/manage/clearances" class="text-[12.5px] font-extrabold text-navy no-underline">See all</a>
            </div>
            <?php if (!empty($recentClearances)): ?>
                <?php foreach ($recentClearances as $row): ?>
                    <div class="flex items-center gap-3.5 border-b border-line-soft py-3.5 last:border-0">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-navy-light text-[13px] font-extrabold text-navy">
                            <?= e(strtoupper(substr(trim((string) ($row['first_name'] ?? '')), 0, 1) . substr(trim((string) ($row['last_name'] ?? '')), 0, 1))) ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[14.5px] font-bold"><?= e(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: 'Unknown') ?></div>
                            <div class="truncate text-[12.5px] text-muted-2"><?= e($row['department'] ?? '—') ?> · <?= e($row['username'] ?? '') ?></div>
                        </div>
                        <span class="shrink-0 rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $row['status'] === 'approved' ? 'bg-okc-bg text-okc-text' : ($row['status'] === 'rejected' ? 'bg-dangc-bg text-dangc' : 'bg-warnc-bg text-warnc') ?>">
                            <?= e(ucfirst((string) $row['status'])) ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="py-10 text-center text-[14px] text-muted-2">No submissions yet.</div>
            <?php endif; ?>
        </div>

        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="mb-4 text-[15px] font-extrabold">Recent activity</div>
            <?php if (!empty($activity)): ?>
                <?php foreach ($activity as $entry): ?>
                    <div class="flex items-start gap-3 border-b border-line-soft py-3.5 last:border-0">
                        <div class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-navy"></div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[13.5px] font-bold"><?= e($entry['description'] ?: ucwords(str_replace(['.', '_'], ' ', (string) $entry['action']))) ?></div>
                            <div class="text-[12px] text-muted-2">
                                <?= e(($entry['actor_type'] ?? '') === 'admin' ? (\app\models\Admin::find((int) ($entry['actor_id'] ?? 0))?->name ?? 'Administrator') : 'System') ?>
                                · <?= e($entry['created_at'] ?: '') ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="py-10 text-center text-[14px] text-muted-2">No activity recorded yet.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-5 rounded-[20px] border border-line bg-white p-6">
        <div class="text-[15px] font-extrabold">Workflow coverage</div>
        <p class="mb-4 mt-1 text-[12.5px] text-muted">Each numbered activity maps to a management screen.</p>
        <div class="grid gap-5 sm:grid-cols-3 max-[900px]:grid-cols-1">
            <div><div class="text-[13px] font-extrabold">Steps 1–3</div><p class="mt-1 text-[12.5px] text-muted">Orientation, submissions and logbook payments with bursary confirmation.</p></div>
            <div><div class="text-[13px] font-extrabold">Steps 4–6</div><p class="mt-1 text-[12.5px] text-muted">Document issuance, training commencement, visitations and logbook monitoring.</p></div>
            <div><div class="text-[13px] font-extrabold">Steps 7–9</div><p class="mt-1 text-[12.5px] text-muted">Defence and assessment, report collation, and certificates.</p></div>
        </div>
    </div>
</div>
