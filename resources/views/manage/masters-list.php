<?php
/**
 * Masters list — the whole student register with filters and a CSV export.
 *
 * @var array $rows @var int $total @var array $applied
 * @var array $departments @var array $faculties @var array $levels @var array $programmes
 * @var string $search @var int $department @var int $faculty @var string $level
 * @var string $programme @var string $payment
 */
$levelOpts = ['' => 'All levels'];
foreach (($levels ?? []) as $lvl) {
    $levelOpts[$lvl] = 'Level ' . $lvl;
}
$deptOpts = ['' => 'All departments'];
foreach (($departments ?? []) as $d) {
    $deptOpts[(string) $d->id] = $d->name;
}
$facOpts = ['' => 'All faculties'];
foreach (($faculties ?? []) as $f) {
    $facOpts[(string) $f['id']] = $f['name'];
}
$progOpts = ['' => 'All programmes'];
foreach (($programmes ?? []) as $p) {
    $progOpts[$p['code']] = $p['name'];
}
?>
<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $filterAction = '/manage/masters-list';
    $filterSearch = $search;
    $filterPlaceholder = 'Name, matric or email';
    $filterSelects = [
        ['name' => 'faculty', 'label' => 'Faculty', 'value' => (string) $faculty, 'options' => $facOpts],
        ['name' => 'department', 'label' => 'Department', 'value' => (string) $department, 'options' => $deptOpts],
        ['name' => 'level', 'label' => 'Level', 'value' => $level, 'options' => $levelOpts],
        ['name' => 'programme', 'label' => 'Programme', 'value' => $programme, 'options' => $progOpts],
        ['name' => 'payment', 'label' => 'Payment', 'value' => $payment, 'options' => ['' => 'Any', 'paid' => 'Paid', 'unpaid' => 'Not paid']],
    ];
    include __DIR__ . '/../partials/table-filters.php';
    ?>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[1040px] border-collapse text-left">
            <thead>
                <tr class="border-b border-line-soft text-[11px] uppercase tracking-wide text-muted-2">
                    <?php foreach (['S/N', 'Student', 'Matric', 'Department', 'Faculty', 'Level', 'Programme', 'Organisation', 'Payment', 'Letter'] as $h): ?>
                        <th class="px-4 py-3 font-extrabold first:pl-6 last:pr-6"><?= $h ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $i => $r): ?>
                    <?php
                    $name = trim(($r['last_name'] ?? '') . ' ' . ($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? ''));
                    $paid = !empty($r['payment_status']);
                    $letter = (string) ($r['letter_status'] ?? '');
                    ?>
                    <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3">
                        <td class="px-4 py-3.5 pl-6 text-[12px] text-muted-2"><?= $i + 1 ?></td>
                        <td class="px-4 py-3.5">
                            <div class="text-[13.5px] font-bold"><?= e($name ?: 'Unnamed') ?></div>
                            <div class="text-[12px] text-muted-2"><?= e($r['email'] ?? '') ?></div>
                        </td>
                        <td class="px-4 py-3.5 font-mono text-[12.5px]"><?= e($r['username'] ?? '—') ?></td>
                        <td class="px-4 py-3.5 text-[12.5px] text-muted"><?= e($r['department'] ?: '—') ?></td>
                        <td class="px-4 py-3.5 text-[12.5px] text-muted-2"><?= e($r['faculty'] ?: '—') ?></td>
                        <td class="px-4 py-3.5 text-[12.5px] font-bold"><?= e($r['level'] ?: '—') ?></td>
                        <td class="px-4 py-3.5">
                            <span class="rounded-full bg-canvas-2 px-2.5 py-1 text-[11px] font-bold text-ink-2"><?= e(str_replace('_', ' ', (string) ($r['programme'] ?? 'SIWES'))) ?></span>
                        </td>
                        <td class="px-4 py-3.5 text-[12.5px]"><?= e($r['organisation'] ?: '—') ?></td>
                        <td class="px-4 py-3.5">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $paid ? 'bg-okc-bg text-okc-text' : 'bg-warnc-bg text-warnc' ?>"><?= $paid ? 'Paid' : 'Unpaid' ?></span>
                        </td>
                        <td class="px-4 py-3.5">
                            <?php if ($letter === 'approved'): ?>
                                <span class="rounded-full bg-okc-bg px-2.5 py-1 text-[11px] font-extrabold text-okc-text">Accepted</span>
                            <?php elseif ($letter === 'rejected'): ?>
                                <span class="rounded-full bg-dangc-bg px-2.5 py-1 text-[11px] font-extrabold text-dangc">Rejected</span>
                            <?php elseif ($letter === ''): ?>
                                <span class="text-[12px] text-muted-2">—</span>
                            <?php else: ?>
                                <span class="rounded-full bg-warnc-bg px-2.5 py-1 text-[11px] font-extrabold text-warnc"><?= e(ucfirst($letter)) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="10" class="px-6 py-14 text-center text-[13.5px] text-muted-2">No students match these filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-6 py-3.5">
        <div class="text-[12px] text-muted">
            Showing <span class="font-extrabold text-ink"><?= number_format((int) $total) ?></span>
            <?= (int) $total === 1 ? 'record' : 'records' ?>
            <?php if (!empty($applied)): ?>
                <span class="ml-2 text-muted-2">· <?= e(implode(', ', array_map(fn ($k, $v) => $k . ': ' . $v, array_keys($applied), $applied))) ?></span>
            <?php endif; ?>
        </div>
        <a href="/manage/masters-list/export<?= !empty($_GET['q']) || !empty($_GET['faculty']) || !empty($_GET['department']) || !empty($_GET['level']) || !empty($_GET['programme']) || !empty($_GET['payment']) ? '?' . e(http_build_query(array_filter([
            'q' => $_GET['q'] ?? '', 'faculty' => $_GET['faculty'] ?? '', 'department' => $_GET['department'] ?? '',
            'level' => $_GET['level'] ?? '', 'programme' => $_GET['programme'] ?? '', 'payment' => $_GET['payment'] ?? '',
        ], fn ($v) => $v !== ''))) : '' ?>"
           class="rounded-xl border border-line px-4 py-2 text-[12.5px] font-extrabold text-ink-2 no-underline hover:border-navy hover:text-navy">
            Export these <?= number_format((int) $total) ?> as CSV
        </a>
    </div>
</div>
