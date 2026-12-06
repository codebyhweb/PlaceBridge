<?php
$user = \core\AuthGuard::user();
$status = $clearance['status'] ?? null;
?>
<div class="acu-fade grid gap-5 lg:grid-cols-[1fr_360px] max-[1100px]:grid-cols-1">
    <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="text-[17px] font-extrabold">Submit your details</div>
        <p class="mb-5 mt-1 text-[13.5px] text-muted">These are shared with your department and the SIWES office.</p>

        <?php if ($clearance): ?>
            <div class="mb-5 rounded-xl px-[18px] py-3.5 text-[13.5px] font-semibold <?= $status === 'approved' ? 'bg-okc-bg text-okc-text' : ($status === 'rejected' ? 'bg-dangc-bg text-dangc' : 'bg-warnc-bg text-warnc') ?>">
                Submitted on <?= e($clearance['submitted_at'] ?: $clearance['created_at']) ?> — <strong><?= e(ucfirst((string) $status)) ?></strong>
                <?php if (!empty($clearance['remarks'])): ?><br><span class="text-[12.5px]">Office remarks: <?= e($clearance['remarks']) ?></span><?php endif; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="/portal/clearance">
            <?= csrf_field() ?>
            <div class="grid grid-cols-2 gap-x-[18px] max-[900px]:grid-cols-1">
                <div class="mb-[18px]">
                    <label class="mb-1.5 block text-[13px] font-bold text-ink-2">First name</label>
                    <input name="first_name" value="<?= e(old('first_name') ?: ($user?->first_name ?? '')) ?>" required
                           class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                </div>
                <div class="mb-[18px]">
                    <label class="mb-1.5 block text-[13px] font-bold text-ink-2">Last name</label>
                    <input name="last_name" value="<?= e(old('last_name') ?: ($user?->last_name ?? '')) ?>" required
                           class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                </div>
            </div>

            <div class="mb-[18px]">
                <label class="mb-1.5 block text-[13px] font-bold text-ink-2">Matriculation number</label>
                <input name="username" value="<?= e(old('username') ?: ($user?->matricNumber() ?? '')) ?>" required
                       class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
            </div>

            <div class="mb-[18px]">
                <label class="mb-1.5 block text-[13px] font-bold text-ink-2">Phone number</label>
                <input name="phone" value="<?= e(old('phone') ?: ($user?->phone ?? '')) ?>" disabled
                       class="w-full rounded-xl border border-line-2 bg-canvas-2 px-3.5 py-3 text-[14.5px] text-muted">
                <p class="mt-1 text-[11.5px] text-muted-2">
                    Change this in <a href="/portal/biodata" class="font-bold text-navy no-underline">your biodata</a>.
                </p>
            </div>

            <div class="mb-[18px]">
                <label class="mb-1.5 block text-[13px] font-bold text-ink-2">Department</label>
                <input value="<?= e($department?->name ?? 'Not assigned') ?>" disabled
                       class="w-full rounded-xl border border-line-2 bg-canvas-2 px-3.5 py-3 text-[14.5px] text-muted">
                <input type="hidden" name="department_id" value="<?= (int) ($user?->department_id ?? 0) ?>">
            </div>

            <div class="mb-5">
                <label class="mb-1.5 block text-[13px] font-bold text-ink-2">SIWES duration</label>
                <select name="program_id" class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                    <option value="">Standard duration</option>
                    <?php foreach (($programs ?? []) as $program): ?>
                        <option value="<?= (int) $program->id ?>"><?= e($program->label()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" <?= $status === 'approved' ? 'disabled' : '' ?>
                    class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3.5 text-[14.5px] font-extrabold text-white hover:bg-navy-dark disabled:cursor-not-allowed disabled:opacity-50">
                <?= $clearance ? 'Resubmit details' : 'Submit my details' ?>
            </button>
        </form>
    </div>

    <div class="rounded-[20px] border border-line bg-white p-6">
        <div class="text-[17px] font-extrabold">What happens next</div>
        <p class="mb-4 mt-1 text-[13px] text-muted">Your submission follows this path.</p>
        <ul class="relative m-0 list-none p-0">
            <?php
            $stages = [
                ['Details submitted', 'Names, matric number and duration', (bool) $clearance],
                ['Departmental review', 'Coordinator verifies your information', $status === 'approved'],
                ['Cleared for payment', 'Pay for your logbook once approved', $status === 'approved'],
            ];
            foreach ($stages as $i => [$t, $s, $done]): ?>
                <li class="relative pb-4 pl-[30px] last:pb-0">
                    <span class="absolute left-1 top-1.5 h-2.5 w-2.5 rounded-full border-2 <?= $done ? 'border-okc bg-okc' : 'border-[#cbd3e1] bg-white' ?>"></span>
                    <?php if ($i < count($stages) - 1): ?><span class="absolute bottom-1.5 left-[8.5px] top-5 w-px bg-line-2"></span><?php endif; ?>
                    <b class="block text-[14px] font-extrabold"><?= e($t) ?></b>
                    <span class="text-[13px] text-muted"><?= e($s) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="mt-4 text-[12.5px] text-muted">Problems with these details? Contact your departmental SIWES coordinator.</p>
    </div>
</div>
