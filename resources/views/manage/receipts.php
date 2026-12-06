<?php
/** @var array $receipts @var array $pending */
$receipts = $receipts ?? [];
$pending = $pending ?? [];

/** Display name for a joined users row. */
function acu_receipt_name(array $r): string
{
    return trim(($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
}
?>
<div class="acu-fade grid gap-5">

    <?php if (!empty($pending)): ?>
        <div class="overflow-hidden rounded-[20px] border border-[#fde3c7] bg-[#fffaf2]">
            <div class="border-b border-[#f7dcc0] px-6 py-4">
                <div class="text-[14px] font-extrabold text-[#a35a00]">Confirmed payments without a receipt (<?= count($pending) ?>)</div>
                <p class="mt-0.5 text-[12px] text-[#a35a00]">Open the payments screen and issue a receipt, or confirm the payment again.</p>
            </div>
            <div class="divide-y divide-[#f7e6d3]">
                <?php foreach ($pending as $p): ?>
                    <div class="flex items-center gap-3 px-6 py-3">
                        <div class="min-w-0 flex-1 text-[13px]">
                            <b><?= e(acu_receipt_name($p)) ?></b>
                            <span class="text-muted-2">· <?= e($p['username'] ?? '') ?> · <?= e($p['payment_number']) ?></span>
                        </div>
                        <span class="font-bold">₦<?= number_format((float) $p['amount'], 2) ?></span>
                        <form method="post" action="/manage/receipts/issue" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>">
                            <button type="submit" class="cursor-pointer rounded-lg bg-navy px-3 py-1.5 text-[12px] font-extrabold text-white hover:bg-navy-dark">Issue receipt</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <div class="overflow-x-auto">

        <?php if (!empty($receipts)): ?>
            <div class="divide-y divide-[#f1f3f8]">
                <?php foreach ($receipts as $r): ?>
                    <div class="flex flex-wrap items-center gap-3 px-6 py-3.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-navy-light text-navy">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[13px] font-bold"><?= e($r['receipt_number']) ?> <span class="font-normal text-muted-2">· <?= e(acu_receipt_name($r)) ?></span></div>
                            <div class="truncate text-[11.5px] text-muted-2">
                                <?= e($r['issued_at'] ? date('j M Y, H:i', strtotime((string) $r['issued_at'])) : '') ?>
                                <?php if (!empty($r['username'])): ?> · <span class="font-mono"><?= e($r['username']) ?></span><?php endif; ?>
                            </div>
                        </div>
                        <div class="shrink-0 font-bold">₦<?= number_format((float) $r['amount'], 2) ?></div>
                        <a href="/manage/receipts/<?= (int) $r['id'] ?>" class="shrink-0 rounded-lg bg-navy px-3 py-1.5 text-[12px] font-extrabold text-white no-underline hover:bg-navy-dark">↓ Receipt</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="px-6 py-14 text-center text-[13.5px] text-muted-2">No receipts issued yet.</div>
        <?php endif; ?>
    </div>
</div>
