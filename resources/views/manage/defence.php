<?php $statuses = \app\models\DefenceSchedule::statuses(); ?>
<div class="acu-fade">

    <div class="mb-5 grid gap-5 lg:grid-cols-[1fr_320px] max-[1100px]:grid-cols-1">
        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="text-[15px] font-extrabold">Grade bands</div>
            <p class="mb-3 mt-1 text-[12.5px] text-muted">Applied automatically to scores.</p>
            <?php foreach ([['70 – 100', 'A', 'bg-okc-bg text-okc-text'], ['60 – 69', 'B', 'bg-okc-bg text-okc-text'], ['50 – 59', 'C', 'bg-navy-light text-navy'], ['45 – 49', 'D', 'bg-warnc-bg text-warnc'], ['40 – 44', 'E', 'bg-warnc-bg text-warnc'], ['Below 40', 'F', 'bg-dangc-bg text-dangc']] as [$range, $g, $cls]): ?>
                <div class="flex items-center justify-between border-b border-line-soft py-2 text-[13px] last:border-0">
                    <span class="text-muted"><?= $range ?></span>
                    <span class="rounded-full px-2.5 py-1 text-[11.5px] font-extrabold <?= $cls ?>"><?= $g ?></span>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="text-[15px] font-extrabold">How scoring works</div>
            <p class="mb-3 mt-1 text-[12.5px] leading-relaxed text-muted">
                Schedule a defender from the button above. After the panel sits, enter the score in the
                <b>Score &amp; outcome</b> column of the table below — the grade is applied automatically.
            </p>
            <ul class="m-0 list-none p-0 text-[12.5px] text-muted">
                <li class="border-b border-line-soft py-2 last:border-0">Scores are 0 – 100.</li>
                <li class="border-b border-line-soft py-2 last:border-0">Leaving the score blank marks the defence as held.</li>
                <li class="py-2 last:border-0">Assessed defences feed the student's dashboard.</li>
            </ul>
        </div>
    </div>

    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php
        $opts = ['' => 'All statuses'];
        foreach ($statuses as $k => $lbl) { $opts[$k] = $lbl; }
        $filterAction = '/manage/defence';
        $filterSearch = $search ?? '';
        $filterPlaceholder = 'Student, panel or venue';
        $filterSelects = [['name' => 'status', 'label' => 'Status', 'value' => $status ?? '', 'options' => $opts]];
        include __DIR__ . '/../partials/table-filters.php';
        ?>
        <div class="overflow-x-auto">
        <table class="w-full border-collapse text-[14px]">
            <thead>
                <tr>
                    <?php foreach (['Student', 'Date / venue', 'Panel', 'Status', 'Score & outcome'] as $h): ?>
                        <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2"><?= $h ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <tr class="hover:bg-canvas-3">
                        <td class="border-b border-line-soft px-[18px] py-4"><b class="text-[14px]"><?= e(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))) ?></b><br><span class="text-[12.5px] text-muted-2"><?= e($row['username'] ?? '') ?></span></td>
                        <td class="border-b border-line-soft px-[18px] py-4 text-[13px]"><?= e($row['defence_date'] ?: '—') ?> <?= e($row['defence_time'] ?: '') ?><br><span class="text-[12.5px] text-muted-2"><?= e($row['venue'] ?: '') ?></span></td>
                        <td class="border-b border-line-soft px-[18px] py-4 text-[13px] text-muted"><?= e($row['panel'] ?: '—') ?></td>
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <span class="rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $row['status'] === 'assessed' ? 'bg-okc-bg text-okc-text' : ($row['status'] === 'absent' ? 'bg-dangc-bg text-dangc' : 'bg-navy-light text-navy') ?>">
                                <?= e($statuses[$row['status']] ?? ucfirst((string) $row['status'])) ?>
                            </span>
                        </td>
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <form method="post" action="/manage/defence/<?= (int) $row['id'] ?>/score" class="flex flex-wrap items-center gap-2">
                                <?= csrf_field() ?>
                                <input name="score" type="number" step="0.1" min="0" max="100" value="<?= e((string) ($row['score'] ?? '')) ?>" placeholder="Score"
                                       class="w-[78px] rounded-lg border border-line-2 bg-canvas-3 px-2.5 py-1.5 text-[12.5px] focus:border-navy">
                                <input name="remarks" value="<?= e($row['remarks'] ?? '') ?>" placeholder="Remarks"
                                       class="min-w-[110px] flex-1 rounded-lg border border-line-2 bg-canvas-3 px-2.5 py-1.5 text-[12.5px] focus:border-navy">
                                <button type="submit" class="cursor-pointer rounded-lg border border-line bg-white px-3 py-1.5 text-[12.5px] font-bold text-ink-2 hover:border-[#c7d0e4]">Save</button>
                                <?php if ($row['grade']): ?><span class="rounded-full bg-okc-bg px-2.5 py-1 text-[11.5px] font-extrabold text-okc-text"><?= e($row['grade']) ?></span><?php endif; ?>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" class="px-[18px] py-14 text-center text-[14px] text-muted-2">No defences scheduled yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
    <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php /* ------------------------------------------------ Schedule defence drawer */ ?>
<?php
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
ob_start();
?>
<form id="acuDefenceForm" method="post" action="/manage/defence">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Student</label>
        <select name="user_id" required class="<?= $inputCls ?>">
            <option value="">Select a student</option>
            <?php foreach ($students as $student): ?>
                <option value="<?= (int) $student['id'] ?>" <?= e(old('user_id')) === (string) $student['id'] ? 'selected' : '' ?>><?= e(trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''))) ?> — <?= e($student['username'] ?? '') ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($err = errors('user_id')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4 grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
        <div>
            <label class="<?= $labelCls ?>">Defence date</label>
            <input name="defence_date" type="date" required value="<?= e(old('defence_date')) ?>" class="<?= $inputCls ?>">
        </div>
        <div>
            <label class="<?= $labelCls ?>">Time</label>
            <input name="defence_time" type="time" required value="<?= e(old('defence_time')) ?>" class="<?= $inputCls ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Venue</label>
        <input name="venue" value="<?= e(old('venue')) ?>" placeholder="e.g. SIWES Boardroom" class="<?= $inputCls ?>">
    </div>
    <div class="mb-2">
        <label class="<?= $labelCls ?>">Panel</label>
        <input name="panel" value="<?= e(old('panel')) ?>" placeholder="e.g. Dr. Adeyemi (Chair), Mr. Bello" class="<?= $inputCls ?>">
    </div>
</form>
<?php
$drawerId    = 'acuDrawerDefence';
$drawerTitle = 'Schedule a defence';
$drawerSub   = 'Assign a student to a panel, venue and time';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerDefence')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuDefenceForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Schedule defence</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php if (errors('user_id')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerDefence'); });
</script>
<?php endif; ?>
