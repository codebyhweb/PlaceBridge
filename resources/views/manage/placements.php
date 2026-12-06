<?php $statuses = \app\models\Placement::statuses(); ?>
<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $statusOpts = ['' => 'All statuses'];
    foreach ($statuses as $k => $lbl) { $statusOpts[$k] = $lbl; }
    $deptOpts = ['' => 'All departments'];
    foreach (($departments ?? []) as $d) { $deptOpts[(string) $d->id] = $d->name; }
    $companyOpts = ['' => 'All organisations'];
    foreach (($companies ?? []) as $c) { $companyOpts[$c] = $c; }

    $filterAction = '/manage/placements';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Student, matric or organisation';
    $filterSelects = [
        ['name' => 'department', 'label' => 'Department', 'value' => (string) ($department ?? ''), 'options' => $deptOpts],
        ['name' => 'company', 'label' => 'Organisation', 'value' => $company ?? '', 'options' => $companyOpts],
        ['name' => 'status', 'label' => 'Placement status', 'value' => $status ?? '', 'options' => $statusOpts],
    ];
    include __DIR__ . '/../partials/table-filters.php';
    ?>
    <div class="overflow-x-auto">
    <table class="w-full border-collapse text-[14px]">
        <thead>
            <tr>
                <?php foreach (['Student', 'Department', 'Organisation', 'Supervisor', 'Period', 'Placement', 'Set status'] as $h): ?>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2"><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $row): ?>
                <?php
                // A student can upload more than one accepted letter; the table shows
                // the letter row, so fall back to it for the organisation name.
                $rowId    = (int) ($row['placement_id'] ?? 0);
                $pStatus  = (string) ($row['placement_status'] ?? '');
                $student  = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                ?>
                <tr class="hover:bg-canvas-3">
                    <td class="border-b border-line-soft px-[18px] py-4">
                        <div class="text-[14.5px] font-extrabold"><?= e($student ?: 'Unknown') ?></div>
                        <div class="text-[12.5px] text-muted-2"><?= e($row['username'] ?? '') ?></div>
                    </td>
                    <td class="border-b border-line-soft px-[18px] py-4 text-[13px] text-muted">
                        <?= e($row['department'] ?? '—') ?>
                        <?php if (!empty($row['programme'])): ?>
                            <div class="text-[11.5px] font-bold uppercase tracking-wide text-muted-2"><?= e(str_replace('_', ' ', (string) $row['programme'])) ?></div>
                        <?php endif; ?>
                    </td>
                    <td class="border-b border-line-soft px-[18px] py-4">
                        <div class="text-[14px] font-bold"><?= e($row['organisation_name'] ?: '—') ?></div>
                        <div class="text-[12.5px] text-muted-2"><?= e($row['company_address'] ?: '—') ?></div>
                    </td>
                    <td class="border-b border-line-soft px-[18px] py-4 text-[13px]">
                        <?= e($row['supervisor_name'] ?: '—') ?><br><span class="text-[12px] text-muted-2"><?= e($row['supervisor_email'] ?: '') ?></span>
                    </td>
                    <td class="border-b border-line-soft px-[18px] py-4 text-[13px]">
                        <?= e($row['start_date'] ?: '—') ?><br><span class="text-[12px] text-muted-2">→ <?= e($row['end_date'] ?: '—') ?></span>
                    </td>
                    <td class="border-b border-line-soft px-[18px] py-4">
                        <?php if ($pStatus === ''): ?>
                            <span class="rounded-full bg-line-soft px-3 py-1.5 text-[11.5px] font-extrabold text-muted">Letter only</span>
                        <?php else: ?>
                            <span class="rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= in_array($pStatus, ['approved', 'active'], true) ? 'bg-okc-bg text-okc-text' : ($pStatus === 'completed' ? 'bg-line-soft text-muted' : ($pStatus === 'rejected' ? 'bg-dangc-bg text-dangc' : 'bg-warnc-bg text-warnc')) ?>">
                                <?= e($statuses[$pStatus] ?? ucfirst($pStatus)) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="border-b border-line-soft px-[18px] py-4">
                        <?php if ($rowId > 0): ?>
                            <form method="post" action="/manage/placements/<?= $rowId ?>" class="flex flex-wrap items-center gap-2">
                                <?= csrf_field() ?>
                                <select name="status" class="w-auto rounded-lg border border-line-2 bg-canvas-3 px-2.5 py-1.5 text-[12.5px] focus:border-navy">
                                    <?php foreach ($statuses as $key => $label): ?>
                                        <option value="<?= $key ?>" <?= $pStatus === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="cursor-pointer rounded-lg border border-line bg-white px-3 py-1.5 text-[12.5px] font-bold text-ink-2 hover:border-[#c7d0e4]">Save</button>
                            </form>
                        <?php else: ?>
                            <span class="text-[12px] text-muted-2">No placement recorded yet</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="7" class="px-[18px] py-14 text-center text-[14px] text-muted-2">No accepted acceptance letters match these filters.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <?php include __DIR__ . '/../partials/pagination.php'; ?>
</div>
