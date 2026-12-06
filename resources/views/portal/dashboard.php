<?php
/** @var array $progress  @var ?\app\models\Placement $placement  @var array $nextStep  @var array $library */
$user = \core\AuthGuard::user();
$first = explode(' ', trim((string) ($user?->fullName() ?? 'Student')))[0];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

$done = 0;
foreach (['submission', 'payment', 'documents', 'placement', 'visits', 'defence', 'report'] as $k) {
    if ($progress[$k]['done'] ?? false) { $done++; }
}
$pct = (int) round(($done / 7) * 100);

$paymentConfirmed = $progress['payment']['done'] ?? false;
$library = $library ?? [];

$activity = db()->fetchAll(
    'SELECT action, description, created_at FROM activity_logs
     WHERE subject_type = ? AND subject_id = ? ORDER BY id DESC LIMIT 4',
    ['user', $user?->id ?? 0]
);
?>
<div class="acu-fade">
    <div class="mb-5 grid gap-5 lg:grid-cols-[1.55fr_1fr] max-[1100px]:grid-cols-1">
        <div class="relative overflow-hidden rounded-[22px] bg-navy p-7 text-white max-[900px]:p-6">
            <div class="pointer-events-none absolute -right-10 -top-10 h-[180px] w-[180px] rounded-full bg-white/[0.07]"></div>
            <div class="pointer-events-none absolute -bottom-8 right-9 h-[90px] w-[90px] rounded-full bg-gold/20"></div>
            <div class="relative">
                <div class="text-[12.5px] font-extrabold uppercase tracking-[0.1em] text-gold">Your next action</div>
                <div class="mt-2.5 text-[26px] font-extrabold leading-[1.15] tracking-tight max-[900px]:text-[22px]"><?= e($nextStep['label']) ?></div>
                <p class="mt-2 max-w-[420px] text-[14.5px] leading-relaxed text-[#d5e0ff]">
                    <?= $done >= 7 ? 'Everything is complete. Well done — your records are with the SIWES office.' : 'Keep your SIWES record moving. Open this step to continue where you left off.' ?>
                </p>
                <div class="mt-5 flex flex-wrap gap-2.5">
                    <a href="<?= e($nextStep['href']) ?>" class="rounded-xl bg-white px-5 py-3 text-[14.5px] font-extrabold text-navy no-underline hover:bg-[#f4f6fb]">Continue</a>
                    <a href="/portal/monitoring" class="rounded-xl border border-white/30 bg-white/[0.14] px-5 py-3 text-[14.5px] font-bold text-white no-underline hover:bg-white/20">View logbook</a>
                </div>
            </div>
        </div>

        <div class="flex flex-col items-center justify-center rounded-[22px] border border-line bg-white p-6">
            <div class="flex h-[150px] w-[150px] items-center justify-center rounded-full"
                 style="background:conic-gradient(#1a3f9e 0 <?= $pct ?>%, #e9edf6 0);">
                <div class="flex h-[112px] w-[112px] flex-col items-center justify-center rounded-full bg-white">
                    <div class="text-[34px] font-extrabold leading-none tracking-tight"><?= $pct ?>%</div>
                    <div class="mt-1 text-[12px] font-bold text-muted-2">complete</div>
                </div>
            </div>
            <div class="mt-4 text-[14px] font-extrabold"><?= $done ?> of 7 milestones</div>
            <div class="text-[13px] text-muted"><?= e($progress['session']) ?> session</div>
        </div>
    </div>

    <div class="mb-5 grid gap-5 sm:grid-cols-3 max-[900px]:grid-cols-1">
        <div class="rounded-[18px] border border-line bg-white p-[22px]">
            <div class="text-[12.5px] font-extrabold text-muted-2">Clearance</div>
            <div class="mt-1.5 text-[26px] font-extrabold tracking-tight <?= $progress['clearance']['done'] ? 'text-okc' : '' ?>">
                <?= $progress['clearance']['done'] ? 'Approved' : (($progress['submission']['done'] ?? false) ? 'Pending' : 'Not started') ?>
            </div>
            <div class="mt-1 text-[13px] font-bold text-muted">Your details</div>
        </div>
        <div class="rounded-[18px] border border-line bg-white p-[22px]">
            <div class="text-[12.5px] font-extrabold text-muted-2">Payment</div>
            <div class="mt-1.5 text-[26px] font-extrabold tracking-tight <?= $paymentConfirmed ? 'text-okc' : 'text-warnc' ?>">
                <?= $paymentConfirmed ? 'Confirmed' : 'Pending' ?>
            </div>
            <div class="mt-1 text-[13px] font-bold text-muted">Bursary</div>
        </div>
        <div class="rounded-[18px] border border-line bg-white p-[22px] border-t-[3px] border-t-gold">
            <div class="text-[12.5px] font-extrabold text-muted-2">Documents</div>
            <div class="mt-1.5 text-[26px] font-extrabold tracking-tight"><?= count($library) ?></div>
            <div class="mt-1 text-[13px] font-semibold text-muted">Available to download</div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-2 max-[900px]:grid-cols-1">
        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="mb-4 flex items-center justify-between">
                <div class="text-[17px] font-extrabold">Your placement</div>
                <a href="/portal/placement" class="text-[13.5px] font-extrabold text-navy no-underline">Details</a>
            </div>
            <?php if ($placement): ?>
                <div class="mb-4 flex items-center gap-3.5">
                    <div class="flex h-[52px] w-[52px] shrink-0 items-center justify-center rounded-[14px] bg-navy-light text-[17px] font-extrabold text-navy">
                        <?= e(strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $placement->company_name), 0, 2))) ?>
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-[16px] font-extrabold"><?= e($placement->company_name) ?></div>
                        <div class="truncate text-[13.5px] text-muted"><?= e($placement->company_address ?: 'Address not set') ?></div>
                    </div>
                </div>
                <div class="grid gap-1.5 text-[14px]">
                    <div class="flex justify-between gap-4 border-b border-line-soft py-2.5"><span class="font-semibold text-muted-2">Supervisor</span><span class="text-right font-bold"><?= e($placement->supervisor_name ?: '—') ?></span></div>
                    <div class="flex justify-between gap-4 border-b border-line-soft py-2.5"><span class="font-semibold text-muted-2">Started</span><span class="font-bold"><?= e($placement->start_date ?: '—') ?></span></div>
                    <div class="flex justify-between gap-4 py-2.5"><span class="font-semibold text-muted-2">Ends</span><span class="font-bold"><?= e($placement->end_date ?: '—') ?></span></div>
                </div>
            <?php else: ?>
                <div class="py-10 text-center text-[14px] text-muted-2">
                    No placement recorded yet.<br>
                    <a href="/portal/placement" class="font-bold text-navy">Record your placement →</a>
                </div>
            <?php endif; ?>
        </div>

        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="mb-4 text-[17px] font-extrabold">Recent activity</div>
            <?php if (!empty($activity)): ?>
                <div>
                    <?php foreach ($activity as $item): ?>
                        <div class="flex items-start gap-3 border-b border-line-soft py-3 last:border-0">
                            <div class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-navy"></div>
                            <div class="min-w-0 flex-1">
                                <div class="text-[13.5px] font-bold"><?= e($item['description'] ?: ucwords(str_replace(['.', '_'], ' ', (string) $item['action']))) ?></div>
                                <div class="text-[12px] text-muted-2"><?= e(date('d M Y, H:i', strtotime((string) $item['created_at']))) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="py-8 text-center text-[13.5px] text-muted-2">No activity recorded yet.</div>
            <?php endif; ?>

            <?php if (!empty($library)): ?>
                <div class="mt-4 border-t border-line-soft pt-4">
                    <div class="mb-2 flex items-center justify-between">
                        <div class="text-[12px] font-extrabold uppercase tracking-wide text-muted-2">Documents</div>
                        <a href="/portal/documents" class="text-[12px] font-bold text-navy no-underline hover:underline">View all →</a>
                    </div>
                    <?php foreach (array_slice($library, 0, 4) as $doc): ?>
                        <div class="flex items-center justify-between py-1.5 text-[13.5px]">
                            <span class="truncate pr-3 font-semibold text-ink-3"><?= e($doc['title']) ?></span>
                            <a href="/portal/documents/<?= e($doc['uuid']) ?>/download" class="shrink-0 font-bold text-navy no-underline">↓</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
