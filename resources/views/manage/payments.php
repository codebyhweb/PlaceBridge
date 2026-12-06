<?php
/** @var array $rows @var array $pager @var bool $canConfirm @var array $students @var float $fee */
$badge = [
    'confirmed' => 'bg-okc-bg text-okc-text',
    'rejected' => 'bg-dangc-bg text-dangc',
    'awaiting_bursary' => 'bg-navy-light text-navy',
    'pending' => 'bg-warnc-bg text-warnc',
];
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$openDrawer = errors('user_id') || errors('amount') || errors('reference');
?>
<div class="acu-fade">
    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php
        $filterAction = '/manage/payments';
        $filterSearch = $search ?? '';
        $filterPlaceholder = 'Student, payment no. or reference';
        $filterSelects = [[
            'name' => 'status', 'label' => 'Status', 'value' => $status ?? '',
            'options' => ['' => 'All statuses', 'pending' => 'Pending', 'awaiting_bursary' => 'Awaiting bursary', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected'],
        ]];
        include __DIR__ . '/../partials/table-filters.php';
        ?>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] border-collapse text-[14px]">
                <thead>
                    <tr>
                        <?php foreach (['Payment no.', 'Student', 'Amount', 'Reference', 'Receipt', 'Status', 'Action'] as $h): ?>
                            <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2"><?= $h ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $row): ?>
                        <tr class="hover:bg-canvas-3">
                            <td class="border-b border-line-soft px-[18px] py-4 font-mono text-[13px]"><?= e($row['payment_number']) ?></td>
                            <td class="border-b border-line-soft px-[18px] py-4">
                                <div class="text-[14.5px] font-extrabold"><?= e(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: 'Unknown') ?></div>
                                <div class="text-[12.5px] text-muted-2"><?= e($row['username'] ?? '') ?></div>
                            </td>
                            <td class="border-b border-line-soft px-[18px] py-4 font-bold">₦<?= number_format((float) $row['amount'], 2) ?></td>
                            <td class="border-b border-line-soft px-[18px] py-4 font-mono text-[13px]"><?= e($row['reference'] ?: '—') ?></td>
                            <td class="border-b border-line-soft px-[18px] py-4 font-mono text-[13px]"><?= e($row['receipt_no'] ?: '—') ?></td>
                            <td class="border-b border-line-soft px-[18px] py-4">
                                <span class="rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $badge[$row['status']] ?? 'bg-line-soft text-muted' ?>">
                                    <?= e(ucfirst(str_replace('_', ' ', (string) $row['status']))) ?>
                                </span>
                            </td>
                            <td class="border-b border-line-soft px-[18px] py-4">
                                <?php if ($canConfirm && in_array($row['status'], ['pending', 'awaiting_bursary'], true)): ?>
                                    <div class="flex flex-wrap gap-2">
                                        <form method="post" action="/manage/payments/<?= (int) $row['id'] ?>/confirm" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="decision" value="confirm">
                                            <button type="submit" class="cursor-pointer rounded-[9px] bg-okc-bg px-3.5 py-2 text-[12.5px] font-extrabold text-okc-text hover:bg-[#d3f0e1]">Confirm</button>
                                        </form>
                                        <form method="post" action="/manage/payments/<?= (int) $row['id'] ?>/confirm" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="decision" value="reject">
                                            <button type="submit" class="cursor-pointer rounded-[9px] bg-dangc-bg px-3.5 py-2 text-[12.5px] font-extrabold text-dangc hover:bg-[#fbd5d1]">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <span class="text-[13px] text-muted-2">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="px-[18px] py-14 text-center text-[14px] text-muted-2">No payments recorded yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php if ($canConfirm): ?>
<?php /* -------------------------------------------------- Record payment drawer */ ?>
<?php ob_start(); ?>
<form id="acuPaymentForm" method="post" action="/manage/payments">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Student</label>
        <select name="user_id" required class="<?= $inputCls ?>">
            <option value="">Select a student</option>
            <?php foreach (($students ?? []) as $s): ?>
                <option value="<?= (int) $s['id'] ?>" <?= e(old('user_id')) === (string) $s['id'] ? 'selected' : '' ?>>
                    <?= e(trim(($s['first_name'] ?? '') . ' ' . ($s['last_name'] ?? ''))) ?> — <?= e($s['username'] ?? '') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (empty($students)): ?>
            <p class="mt-1 text-[11.5px] text-muted-2">Every student already has a confirmed payment.</p>
        <?php else: ?>
            <p class="mt-1 text-[11.5px] text-muted-2">Only students without a confirmed payment are listed.</p>
        <?php endif; ?>
        <?php if ($err = errors('user_id')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Amount received (₦)</label>
        <input name="amount" type="number" step="0.01" min="0" required
               value="<?= e(old('amount') ?: ($fee > 0 ? number_format($fee, 2, '.', '') : '')) ?>"
               placeholder="e.g. 2500.00" class="<?= $inputCls ?>">
        <?php if ($err = errors('amount')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Receipt number</label>
        <input name="receipt_no" value="<?= e(old('receipt_no')) ?>" placeholder="Bursary receipt" class="<?= $inputCls ?>">
    </div>
    <div class="mb-2">
        <label class="<?= $labelCls ?>">Transfer / teller reference</label>
        <input name="reference" value="<?= e(old('reference')) ?>" placeholder="e.g. bank transfer reference" class="<?= $inputCls ?>">
        <p class="mt-1 text-[11.5px] text-muted-2">Provide a receipt number or a reference — one is required.</p>
        <?php if ($err = errors('reference')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
</form>
<?php
$drawerId    = 'acuDrawerPayment';
$drawerTitle = 'Record a payment';
$drawerSub   = 'Mark a student as paid after receiving their receipt';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerPayment')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuPaymentForm" <?= empty($students) ? 'disabled' : '' ?>
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark disabled:cursor-not-allowed disabled:opacity-50">Record payment</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php if ($openDrawer): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerPayment'); });
</script>
<?php endif; ?>
<?php endif; ?>
