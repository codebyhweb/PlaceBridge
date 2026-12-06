<?php
/** @var ?\app\models\Placement $placement @var array $logs */
$weeks = [];
foreach (($logs ?? []) as $log) {
    $weeks[(int) $log['week_no']] = true;
}
$weeksDone = count($weeks);
$totalWeeks = $placement ? max(1, (int) $placement->durationWeeks()) : 24;
$attended = $weeksDone * 5;
$schoolDays = max(1, min($totalWeeks, 26)) * 5;
$pct = (int) round(($attended / $schoolDays) * 100);
$pct = min(100, $pct);
?>
<div class="acu-fade flex flex-col gap-5">
    <div class="flex flex-wrap items-center justify-between gap-6 rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="flex flex-wrap gap-11 max-[900px]:gap-7">
            <div>
                <div class="text-4xl font-extrabold tracking-tight"><?= $pct ?>%</div>
                <div class="mt-0.5 text-[12.5px] font-bold text-muted-2">Attendance</div>
            </div>
            <div>
                <div class="text-4xl font-extrabold tracking-tight"><?= $attended ?></div>
                <div class="mt-0.5 text-[12.5px] font-bold text-muted-2">Days present</div>
            </div>
            <div>
                <div class="text-4xl font-extrabold tracking-tight"><?= $schoolDays ?></div>
                <div class="mt-0.5 text-[12.5px] font-bold text-muted-2">School days</div>
            </div>
        </div>
        <a href="/portal/monitoring" class="rounded-xl bg-navy px-6 py-3.5 text-[14px] font-extrabold text-white no-underline hover:bg-navy-dark">Write this week</a>
    </div>

    <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="mb-[18px] text-[17px] font-extrabold">This placement, week by week</div>
        <?php if ($placement): ?>
            <div class="flex flex-col gap-3">
                <?php for ($w = 1; $w <= min($totalWeeks, 26); $w++): ?>
                    <?php $done = isset($weeks[$w]); ?>
                    <div class="flex items-center gap-4">
                        <div class="w-[60px] shrink-0 text-[13px] font-bold text-muted-2">Week <?= $w ?></div>
                        <div class="flex gap-[7px]">
                            <?php for ($d = 1; $d <= 5; $d++): ?>
                                <div class="flex h-6 w-6 items-center justify-center rounded-md text-[11px] font-extrabold <?= $done ? 'bg-okc text-white' : 'bg-line-soft text-muted-2' ?>">
                                    <?= $done ? '✓' : '–' ?>
                                </div>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>
        <?php else: ?>
            <div class="py-10 text-center text-[14px] text-muted-2">
                Record a placement to start tracking attendance.<br>
                <a href="/portal/placement" class="font-bold text-navy">Go to placement →</a>
            </div>
        <?php endif; ?>
    </div>
</div>
