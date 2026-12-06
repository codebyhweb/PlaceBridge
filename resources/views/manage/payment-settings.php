<?php
/** @var array $rows */
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$rows = $rows ?? [];
$values = [];
foreach ($rows as $r) {
    $values[(string) $r['setting_key']] = $r;
}
?>
<div class="acu-fade grid gap-5 lg:grid-cols-2">
    <form method="post" action="/manage/payment-settings" class="rounded-[20px] border border-line bg-white lg:col-span-2">
        <?= csrf_field() ?>
        <div class="border-b border-line-soft px-6 py-4">
            <div class="text-[15px] font-extrabold">How students pay</div>
            <p class="mt-0.5 text-[12px] text-muted">Manual (bursary receipt), online through Paystack, or both</p>
        </div>

        <div class="grid gap-5 px-6 py-5 lg:grid-cols-2">
            <div>
                <label class="<?= $labelCls ?>">Payment mode</label>
                <select name="payment_mode" class="<?= $inputCls ?>">
                    <?php foreach (['manual' => 'Manual only (bursary)', 'online' => 'Online only (Paystack)', 'both' => 'Both — student chooses'] as $val => $text): ?>
                        <option value="<?= e($val) ?>" <?= ($values['payment_mode']['setting_value'] ?? 'manual') === $val ? 'selected' : '' ?>><?= e($text) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="mt-1 text-[11.5px] text-muted-2">Online mode needs both Paystack keys below.</p>
            </div>
            <div>
                <label class="<?= $labelCls ?>">SIWES logbook fee (₦)</label>
                <input type="number" step="0.01" min="0" name="logbook_fee" value="<?= e((string) ($values['logbook_fee']['setting_value'] ?? '0')) ?>" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Receipt number prefix</label>
                <input name="receipt_prefix" value="<?= e((string) ($values['receipt_prefix']['setting_value'] ?? 'ACU/SIWES')) ?>" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Paystack public key</label>
                <input name="paystack_public_key" value="<?= e((string) ($values['paystack_public_key']['setting_value'] ?? '')) ?>" placeholder="pk_live_..." class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Paystack secret key</label>
                <input type="password" name="paystack_secret_key" value="<?= e((string) ($values['paystack_secret_key']['setting_value'] ?? '')) ?>" placeholder="sk_live_..." autocomplete="new-password" class="<?= $inputCls ?>">
                <p class="mt-1 text-[11.5px] text-muted-2">Stored in the database and never shown to students.</p>
            </div>
            <div class="lg:col-span-2">
                <label class="<?= $labelCls ?>">Paystack API base URL</label>
                <input name="paystack_base_url" value="<?= e((string) ($values['paystack_base_url']['setting_value'] ?? 'https://api.paystack.co')) ?>" class="<?= $inputCls ?>">
            </div>
            <div class="lg:col-span-2">
                <label class="inline-flex cursor-pointer items-center gap-2.5">
                    <input type="hidden" name="auto_issue_receipt" value="0">
                    <input type="checkbox" name="auto_issue_receipt" value="1" <?= ($values['auto_issue_receipt']['setting_value'] ?? '1') === '1' ? 'checked' : '' ?> class="h-4 w-4 accent-[#1a3f9e]">
                    <span class="text-[12.5px] text-ink-2">Issue the receipt automatically the moment a payment is confirmed</span>
                </label>
            </div>
        </div>

        <div class="flex justify-end border-t border-line-soft px-6 py-4">
            <button type="submit" class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Save payment settings</button>
        </div>
    </form>
</div>
