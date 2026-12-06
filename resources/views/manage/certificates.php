<?php
/** @var array $rows @var array $students */
$rows = $rows ?? [];
$students = $students ?? [];
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';

/** Display name for a joined users row. */
function acu_cert_name(array $r): string
{
    return trim(($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
}
?>
<div class="acu-fade grid gap-5">

    <div class="rounded-[20px] border border-line bg-white">
        <div class="border-b border-line-soft px-6 py-4">
            <div class="text-[15px] font-extrabold">Issue a certificate</div>
            <p class="mt-0.5 text-[12px] text-muted">One certificate per student per session.</p>
        </div>
        <form method="post" action="/manage/certificates/issue" class="flex flex-wrap items-end gap-3 px-6 py-5">
            <?= csrf_field() ?>
            <div class="min-w-[240px] flex-1">
                <label class="<?= $labelCls ?>">Student</label>
                <select name="user_id" required class="<?= $inputCls ?>">
                    <option value="">Select student</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"><?= e(acu_cert_name($s)) ?> — <?= e($s['username'] ?? '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="w-[160px]">
                <label class="<?= $labelCls ?>">Session</label>
                <input name="session" value="<?= e(\app\services\WorkflowService::session()) ?>" class="<?= $inputCls ?>">
            </div>
            <button type="submit" class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Issue</button>
        </form>
    </div>

    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <div class="border-b border-line-soft px-6 py-4">
            <div class="text-[15px] font-extrabold">Issued certificates <span class="font-semibold text-muted-2">(<?= count($rows) ?>)</span></div>
        </div>
        <?php if (!empty($rows)): ?>
            <div class="divide-y divide-[#f1f3f8]">
                <?php foreach ($rows as $r): ?>
                    <div class="flex flex-wrap items-center gap-3 px-6 py-3.5">
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[13px] font-bold"><?= e(acu_cert_name($r)) ?> <span class="font-normal text-muted-2">· <?= e($r['session']) ?></span></div>
                            <div class="truncate font-mono text-[11.5px] text-muted-2"><?= e($r['certificate_number']) ?> · verify <?= e($r['verify_code']) ?></div>
                        </div>
                        <?php if (!empty($r['revoked_at'])): ?>
                            <span class="rounded-full bg-dangc-bg px-2.5 py-1 text-[11px] font-extrabold text-dangc">Revoked</span>
                        <?php else: ?>
                            <span class="rounded-full bg-okc-bg px-2.5 py-1 text-[11px] font-extrabold text-okc-text">Active</span>
                        <?php endif; ?>
                        <a href="/manage/certificates/<?= (int) $r['id'] ?>/download" class="rounded-lg bg-navy px-3 py-1.5 text-[12px] font-extrabold text-white no-underline hover:bg-navy-dark">↓ PDF</a>
                        <?php if (empty($r['revoked_at'])): ?>
                            <form method="post" action="/manage/certificates/<?= (int) $r['id'] ?>/revoke" class="m-0 flex items-center gap-1.5" onsubmit="return confirm('Revoke this certificate?')">
                                <?= csrf_field() ?>
                                <input name="reason" placeholder="Reason" class="w-[130px] rounded-lg border border-line px-2.5 py-1.5 text-[12px]">
                                <button type="submit" class="cursor-pointer rounded-lg border border-[#f6c4bf] px-2.5 py-1.5 text-[11.5px] font-extrabold text-[#b42318] hover:bg-[#fee4e2]">Revoke</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="px-6 py-14 text-center text-[13.5px] text-muted-2">No certificates issued yet.</div>
        <?php endif; ?>
    </div>
</div>
