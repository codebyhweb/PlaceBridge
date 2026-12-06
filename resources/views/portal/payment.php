<?php
$status = $payment['status'] ?? null;
$map = [
    'pending' => ['warn', 'Pending payment', 'bg-warnc-bg text-warnc', 'border-warnc'],
    'awaiting_bursary' => ['info', 'Awaiting confirmation', 'bg-navy-light text-navy', 'border-navy'],
    'confirmed' => ['ok', 'Confirmed', 'bg-okc-bg text-okc-text', 'border-okc'],
    'rejected' => ['danger', 'Rejected', 'bg-dangc-bg text-dangc', 'border-dangc'],
];
[$key, $label, $badgeClass, $stampBorder] = $map[$status] ?? ['muted', ucfirst((string) $status), 'bg-line-soft text-muted', 'border-line-2'];
$isPaid = $status === 'confirmed';
$receipt = $receipt ?? null;
$onlineAllowed = $onlineAllowed ?? false;
$fee = (float) ($fee ?? 0);
?>
<div class="acu-fade grid gap-5 lg:grid-cols-2 max-[900px]:grid-cols-1">
    <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="text-[17px] font-extrabold">How to pay</div>
        <p class="mb-5 mt-1 text-[13.5px] text-muted">Pay online, or at the bursary and bring the receipt.</p>

        <?php if ($onlineAllowed && !$isPaid): ?>
            <form method="post" action="/portal/payment/online" class="mb-5">
                <?= csrf_field() ?>
                <button type="submit"
                        class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0ba4db] px-5 py-3 text-[14px] font-extrabold text-white hover:brightness-95">
                    Pay ₦<?= number_format($fee, 2) ?> online with Paystack
                </button>
                <p class="mt-1.5 text-center text-[11px] text-muted-2">
                    You will be taken to Paystack to complete the payment. Your receipt appears here once verified.
                </p>
            </form>
        <?php endif; ?>

        <div class="grid gap-4">
            <?php foreach ([
                ['1', 'Bank transfer', 'Pay into the ACU SIWES account at any branch or through your banking app.'],
                ['2', 'Keep your receipt', 'Download or collect your teller / transfer receipt — you will need it.'],
                ['3', 'Office records it', 'The SIWES office confirms your payment and issues your receipt.'],
            ] as [$n, $title, $body]): ?>
                <div class="flex gap-3.5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-navy-light text-[13px] font-extrabold text-navy"><?= $n ?></div>
                    <div>
                        <div class="text-[14px] font-extrabold"><?= e($title) ?></div>
                        <p class="mt-0.5 text-[13px] leading-relaxed text-muted"><?= e($body) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-5 rounded-xl bg-canvas-2 p-4">
            <div class="text-[13px] font-bold text-navy">Account name</div>
            <div class="text-[13.5px]">Ajayi Crowther University — SIWES</div>
            <div class="mt-2 text-[13px] font-bold text-navy">Amount</div>
            <div class="text-[13.5px]">₦<?= number_format($fee, 2) ?> for <?= e(\app\services\WorkflowService::session()) ?></div>
        </div>

        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-navy/20 bg-navy-light px-4 py-3.5">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="mt-0.5 shrink-0 text-navy" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8h.01M11 12h1v4h1"/></svg>
            <p class="text-[12.5px] leading-relaxed text-ink-2">
                <b>You do not record the payment here.</b> Pay online or over the counter, then take your receipt to the SIWES office.
                Once they confirm it, this page will show it as <b>Paid</b> and the rest of your programme unlocks.
            </p>
        </div>
    </div>

    <div>
        <?php if ($payment): ?>
            <div class="relative mb-5 overflow-hidden rounded-[20px] border border-line bg-white px-[34px] py-8">
                <div class="absolute right-7 top-6 rotate-[-8deg] rounded-lg border-2 px-3.5 py-1.5 text-[13px] font-extrabold uppercase tracking-[0.12em] <?= $stampBorder ?> <?= $key === 'ok' ? 'text-okc' : ($key === 'danger' ? 'text-dangc' : ($key === 'info' ? 'text-navy' : 'text-warnc')) ?>">
                    <?= $isPaid ? 'PAID' : ($key === 'danger' ? 'VOID' : 'PENDING') ?>
                </div>
                <div class="text-[12px] font-extrabold uppercase tracking-[0.14em] text-muted-2">Receipt</div>
                <div class="mt-1 text-[23px] font-extrabold">SIWES Logbook</div>
                <div class="mt-0.5 text-[12.5px] text-muted-2">Ref · <?= e($payment['payment_number']) ?> · <?= e($payment['reference'] ?: 'no reference') ?></div>

                <div class="mt-5">
                    <div class="flex justify-between border-b border-line-soft py-2.5 text-[14px]"><span class="text-ink-3">Amount paid</span><span class="font-bold">₦<?= number_format((float) $payment['amount'], 2) ?></span></div>
                    <div class="flex justify-between border-b border-line-soft py-2.5 text-[14px]"><span class="text-ink-3">Bursary receipt</span><span class="font-bold"><?= e($payment['receipt_no'] ?: '—') ?></span></div>
                    <div class="flex justify-between border-b border-line-soft py-2.5 text-[14px]"><span class="text-ink-3">Recorded</span><span class="font-bold"><?= e($payment['created_at'] ?: '—') ?></span></div>
                    <div class="flex justify-between pt-4 text-[20px] font-extrabold"><span>Status</span><span class="text-[15px]"><span class="rounded-full px-3 py-1.5 text-[12.5px] font-extrabold <?= $badgeClass ?>"><?= e($label) ?></span></span></div>
                </div>
                <?php if ($isPaid): ?>
                    <div class="mt-4">
                        <?php if ($receipt): ?>
                            <a href="/portal/payment/receipt/<?= (int) $receipt->id ?>"
                               class="flex w-full items-center justify-center gap-2 rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white no-underline hover:bg-navy-dark">
                                ↓ Download receipt (<?= e($receipt->receipt_number) ?>)
                            </a>
                        <?php else: ?>
                            <div class="rounded-xl bg-[#fffaf2] px-4 py-3 text-[12px] text-[#a35a00]">
                                Your receipt is being prepared by the office and will appear here.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
            <div class="text-[17px] font-extrabold"><?= $payment ? 'Payment status' : 'Awaiting payment' ?></div>
            <p class="mb-4 mt-1 text-[13.5px] text-muted">Only needs to be done once per session.</p>

            <?php if ($isPaid): ?>
                <div class="rounded-xl bg-okc-bg px-4 py-3.5 text-[13px] font-semibold text-okc-text">
                    Payment received and confirmed. Your documents and placement sections are unlocked.
                </div>
            <?php elseif ($payment && $status === 'awaiting_bursary'): ?>
                <div class="rounded-xl bg-navy-light px-4 py-3.5 text-[13px] font-semibold text-navy">
                    Your payment has been recorded and is awaiting confirmation by the SIWES office.
                </div>
            <?php elseif ($payment && $status === 'rejected'): ?>
                <div class="rounded-xl bg-dangc-bg px-4 py-3.5 text-[13px] font-semibold text-dangc">
                    Your payment was rejected. Please visit the SIWES office with your receipt.
                </div>
            <?php else: ?>
                <div class="rounded-xl bg-warnc-bg px-4 py-3.5 text-[13px] font-semibold text-warnc">
                    No payment recorded yet. Pay, then take your receipt to the SIWES office for confirmation.
                </div>
            <?php endif; ?>

            <div class="mt-5 grid gap-2.5">
                <div class="flex items-center justify-between rounded-lg bg-canvas-2 px-3.5 py-2.5 text-[13px]">
                    <span class="text-ink-3">Next step</span>
                    <span class="font-bold"><?= $isPaid ? 'Continue with your SIWES programme' : 'Visit the SIWES office with your receipt' ?></span>
                </div>
                <div class="flex items-center justify-between rounded-lg bg-canvas-2 px-3.5 py-2.5 text-[13px]">
                    <span class="text-ink-3">Office hours</span>
                    <span class="font-bold">Mon – Fri, 9:00 – 16:00</span>
                </div>
            </div>
        </div>
    </div>
</div>
