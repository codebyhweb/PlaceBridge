<?php
$statusMap = [
    'scheduled' => ['info', 'Scheduled', 'bg-navy-light text-navy'],
    'held' => ['warn', 'Defence held', 'bg-warnc-bg text-warnc'],
    'assessed' => ['ok', 'Assessed', 'bg-okc-bg text-okc-text'],
    'absent' => ['danger', 'Absent', 'bg-dangc-bg text-dangc'],
];
?>
<div class="acu-fade">
    <?php if ($defence): ?>
        <?php [$key, $label, $badgeClass] = $statusMap[$defence['status']] ?? ['muted', ucfirst((string) $defence['status']), 'bg-line-soft text-muted']; ?>
        <div class="grid gap-5 lg:grid-cols-2 max-[900px]:grid-cols-1">
            <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
                <div class="text-[17px] font-extrabold">Your defence</div>
                <p class="mb-4 mt-1 text-[13px] text-muted">Details confirmed by the SIWES office.</p>
                <div class="mb-4"><span class="rounded-full px-3 py-1.5 text-[12px] font-extrabold <?= $badgeClass ?>"><?= e($label) ?></span></div>
                <div>
                    <div class="flex justify-between border-b border-line-soft py-3 text-[14px]"><span class="font-semibold text-muted-2">Date</span><span class="font-bold"><?= e($defence['defence_date'] ?: 'To be announced') ?></span></div>
                    <div class="flex justify-between border-b border-line-soft py-3 text-[14px]"><span class="font-semibold text-muted-2">Time</span><span class="font-bold"><?= e($defence['defence_time'] ?: '—') ?></span></div>
                    <div class="flex justify-between border-b border-line-soft py-3 text-[14px]"><span class="font-semibold text-muted-2">Venue</span><span class="font-bold"><?= e($defence['venue'] ?: '—') ?></span></div>
                    <div class="flex justify-between py-3 text-[14px]"><span class="font-semibold text-muted-2">Panel</span><span class="text-right font-bold"><?= e($defence['panel'] ?: '—') ?></span></div>
                </div>
            </div>

            <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
                <div class="text-[17px] font-extrabold">Your result</div>
                <p class="mb-4 mt-1 text-[13px] text-muted">Scores are released after the panel sits.</p>
                <?php if ($defence['score'] !== null): ?>
                    <div class="text-[12.5px] font-extrabold text-muted-2">SCORE</div>
                    <div class="text-[44px] font-extrabold leading-none tracking-tight text-okc"><?= number_format((float) $defence['score'], 1) ?></div>
                    <div class="mt-1.5 text-[14px] font-bold">Grade <?= e($defence['grade'] ?: '—') ?></div>
                    <?php if (!empty($defence['remarks'])): ?>
                        <p class="mt-4 text-[13px] text-muted">Panel remarks: <?= e($defence['remarks']) ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="py-10 text-center text-[14px] text-muted-2">No score published yet.</div>
                <?php endif; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="rounded-[20px] border border-line bg-white">
            <div class="px-6 py-14 text-center">
                <div class="text-[15px] font-extrabold">Your defence has not been scheduled yet</div>
                <p class="mt-1 text-[13.5px] text-muted">The SIWES office schedules defences after reports are submitted.</p>
                <a href="/portal/report" class="mt-4 inline-block rounded-xl bg-navy px-5 py-3 text-[14px] font-extrabold text-white no-underline hover:bg-navy-dark">Submit your report</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="mt-5 rounded-[20px] border border-line bg-white p-6">
        <div class="text-[17px] font-extrabold">How to prepare</div>
        <p class="mb-4 mt-1 text-[13px] text-muted">What the panel expects.</p>
        <div class="grid gap-5 sm:grid-cols-3 max-[900px]:grid-cols-1">
            <div>
                <div class="text-[14px] font-extrabold">Bring your logbook</div>
                <p class="mt-1 text-[13px] text-muted">Signed weekly entries and supervisor comments.</p>
            </div>
            <div>
                <div class="text-[14px] font-extrabold">Know your report</div>
                <p class="mt-1 text-[13px] text-muted">Be ready to defend the work you describe.</p>
            </div>
            <div>
                <div class="text-[14px] font-extrabold">Come with evidence</div>
                <p class="mt-1 text-[13px] text-muted">Photos or samples of work completed.</p>
            </div>
        </div>
    </div>
</div>
