<?php
$statusMap = [
    'pending' => ['warn', 'Pending approval'],
    'approved' => ['info', 'Approved'],
    'active' => ['ok', 'In training'],
    'completed' => ['muted', 'Completed'],
    'rejected' => ['danger', 'Rejected'],
];
[$cls, $label] = $statusMap[$placement->status ?? 'pending'] ?? ['muted', 'Pending'];
$badgeClass = [
    'ok' => 'bg-okc-bg text-okc-text',
    'warn' => 'bg-warnc-bg text-warnc',
    'danger' => 'bg-dangc-bg text-dangc',
    'info' => 'bg-navy-light text-navy',
    'muted' => 'bg-line-soft text-muted',
][$cls] ?? 'bg-line-soft text-muted';
?>
<div class="acu-fade flex flex-col gap-5">
    <?php if (!$canStart): ?>
        <div class="flex flex-wrap items-center gap-2 rounded-xl bg-warnc-bg px-[18px] py-3.5 text-[13.5px] font-semibold text-warnc">
            Collect your logbook and documents before recording a placement.
            <a href="/portal/documents" class="font-bold text-warnc underline">View documents →</a>
        </div>
    <?php endif; ?>

    <?php if ($placement): ?>
        <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
            <div class="flex flex-wrap items-start justify-between gap-5">
                <div class="flex items-center gap-4">
                    <div class="flex h-[58px] w-[58px] shrink-0 items-center justify-center rounded-2xl bg-navy text-[19px] font-extrabold text-gold">
                        <?= e(strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $placement->company_name), 0, 2))) ?>
                    </div>
                    <div>
                        <div class="text-[22px] font-extrabold tracking-tight"><?= e($placement->company_name) ?></div>
                        <div class="mt-0.5 text-[14px] text-muted"><?= e($placement->company_address ?: 'Address not provided') ?></div>
                    </div>
                </div>
                <span class="rounded-[10px] px-4 py-2 text-[13px] font-extrabold <?= $badgeClass ?>">✓ <?= e($label) ?></span>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-x-10 max-[900px]:grid-cols-1">
                <div>
                    <div class="flex justify-between gap-4 border-b border-line-soft py-3 text-[14px]"><span class="font-semibold text-muted-2">Industry supervisor</span><span class="text-right font-bold"><?= e($placement->supervisor_name ?: '—') ?></span></div>
                    <div class="flex justify-between gap-4 border-b border-line-soft py-3 text-[14px]"><span class="font-semibold text-muted-2">Supervisor email</span><span class="text-right font-bold"><?= e($placement->supervisor_email ?: '—') ?></span></div>
                    <div class="flex justify-between gap-4 py-3 text-[14px]"><span class="font-semibold text-muted-2">Supervisor phone</span><span class="text-right font-bold"><?= e($placement->supervisor_phone ?: '—') ?></span></div>
                </div>
                <div>
                    <div class="flex justify-between gap-4 border-b border-line-soft py-3 text-[14px]"><span class="font-semibold text-muted-2">Started</span><span class="text-right font-bold"><?= e($placement->start_date ?: '—') ?></span></div>
                    <div class="flex justify-between gap-4 border-b border-line-soft py-3 text-[14px]"><span class="font-semibold text-muted-2">Ends</span><span class="text-right font-bold"><?= e($placement->end_date ?: '—') ?></span></div>
                    <div class="flex justify-between gap-4 py-3 text-[14px]"><span class="font-semibold text-muted-2">Duration</span><span class="text-right font-bold"><?= (int) $placement->durationWeeks() ?> weeks</span></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="grid gap-5 lg:grid-cols-[1fr_360px] max-[1100px]:grid-cols-1">
        <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
            <div class="text-[17px] font-extrabold"><?= $placement ? 'Update placement details' : 'Record your placement' ?></div>
            <p class="mb-5 mt-1 text-[13.5px] text-muted">The SIWES office approves placements before training starts.</p>

            <form method="post" action="/portal/placement">
                <?= csrf_field() ?>
                <div class="mb-[18px]">
                    <label class="mb-1.5 block text-[13px] font-bold text-ink-2" for="company_name">Organisation</label>
                    <?php if (!empty($letters)): ?>
                        <select id="company_name" name="company_name" required class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                            <option value="">Select the organisation</option>
                            <?php
                            $seen = [];
                            foreach ($letters as $l):
                                $orgName = (string) $l['organisation_name'];
                                if ($orgName === '' || isset($seen[$orgName])) { continue; }
                                $seen[$orgName] = true;
                                $isSelected = old('company_name') === $orgName
                                    || (old('company_name') === '' && ($placement?->company_name ?? '') === $orgName);
                            ?>
                                <option value="<?= e($orgName) ?>" <?= $isSelected ? 'selected' : '' ?>><?= e($orgName) ?></option>
                            <?php endforeach; ?>
                            <?php if (!empty($placement?->company_name) && !isset($seen[$placement->company_name])): ?>
                                <option value="<?= e($placement->company_name) ?>" selected><?= e($placement->company_name) ?></option>
                            <?php endif; ?>
                        </select>
                        <p class="mt-1 text-[11.5px] text-muted-2">Taken from your request letters.</p>
                    <?php else: ?>
                        <div class="rounded-xl border border-[#fde3c7] bg-[#fffaf2] px-3.5 py-3 text-[12.5px] text-[#a35a00]">
                            You have not requested an attachment letter yet.
                            <a href="/portal/letters" class="font-extrabold text-navy">Request one first →</a>
                        </div>
                    <?php endif; ?>
                    <?php if ($err = errors('company_name')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
                </div>
                <div class="mb-[18px]">
                    <label class="mb-1.5 block text-[13px] font-bold text-ink-2">Organisation address</label>
                    <input name="company_address" value="<?= e(old('company_address') ?: ($placement?->company_address ?? '')) ?>"
                           class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                </div>
                <div class="mb-[18px]">
                    <label class="mb-1.5 block text-[13px] font-bold text-ink-2" for="supervisor_name">Industry supervisor</label>
                    <input id="supervisor_name" name="supervisor_name" required
                           value="<?= e(old('supervisor_name') ?: ($placement?->supervisor_name ?? '')) ?>"
                           placeholder="e.g. Engr. Adebayo Ogunlesi"
                           class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                    <?php if ($err = errors('supervisor_name')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
                    <p class="mt-1 text-[11.5px] text-muted-2">The person who supervises you at the organisation.</p>
                </div>
                <div class="grid grid-cols-2 gap-x-[18px] max-[900px]:grid-cols-1">
                    <div class="mb-[18px]">
                        <label class="mb-1.5 block text-[13px] font-bold text-ink-2" for="supervisor_email">Supervisor email</label>
                        <input id="supervisor_email" name="supervisor_email" type="email"
                               value="<?= e(old('supervisor_email') ?: ($placement?->supervisor_email ?? '')) ?>"
                               placeholder="supervisor@organisation.com"
                               class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                        <?php if ($err = errors('supervisor_email')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
                        <p class="mt-1 text-[11.5px] text-muted-2">Used for placement confirmation and logbook review.</p>
                    </div>
                    <div class="mb-[18px]">
                        <label class="mb-1.5 block text-[13px] font-bold text-ink-2" for="supervisor_phone">Supervisor phone</label>
                        <input id="supervisor_phone" name="supervisor_phone" type="tel"
                               value="<?= e(old('supervisor_phone') ?: ($placement?->supervisor_phone ?? '')) ?>"
                               placeholder="0803 000 0000"
                               class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                        <?php if ($err = errors('supervisor_phone')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-x-[18px] max-[900px]:grid-cols-1">
                    <div class="mb-[18px]">
                        <label class="mb-1.5 block text-[13px] font-bold text-ink-2" for="start_date">Start date</label>
                        <input id="start_date" name="start_date" type="date" required value="<?= e(old('start_date') ?: ($placement?->start_date ?? '')) ?>"
                               class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                        <?php if ($err = errors('start_date')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
                    </div>
                    <div class="mb-[18px]">
                        <label class="mb-1.5 block text-[13px] font-bold text-ink-2" for="end_date">End date</label>
                        <input id="end_date" name="end_date" type="date" required value="<?= e(old('end_date') ?: ($placement?->end_date ?? '')) ?>"
                               min="<?= e(old('start_date') ?: ($placement?->start_date ?? '')) ?>"
                               class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
                        <?php if ($err = errors('end_date')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
                    </div>
                </div>
                <button type="submit" class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3.5 text-[14.5px] font-extrabold text-white hover:bg-navy-dark">
                    <?= $placement ? 'Submit updated placement' : 'Submit placement' ?>
                </button>
            </form>
        </div>

        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="text-[17px] font-extrabold">Steps to commencement</div>
            <p class="mb-4 mt-1 text-[13px] text-muted">Track your progress to commencement.</p>
            <ul class="relative m-0 list-none p-0">
                <?php
                $stages = [
                    ['Placement submitted', 'Organisation recorded', (bool) $placement],
                    ['SIWES office approval', 'Placement verified', in_array($placement->status ?? '', ['approved', 'active', 'completed'], true)],
                    ['Training commenced', 'Attachment period running', ($placement->status ?? '') === 'active'],
                    ['Training completed', 'Ready for defence', ($placement->status ?? '') === 'completed'],
                ];
                foreach ($stages as $i => [$t, $s, $done]): ?>
                    <li class="relative pb-4 pl-[30px] last:pb-0">
                        <span class="absolute left-1 top-1.5 h-2.5 w-2.5 rounded-full border-2 <?= $done ? 'border-okc bg-okc' : 'border-[#cbd3e1] bg-white' ?>"></span>
                        <?php if ($i < count($stages) - 1): ?>
                            <span class="absolute bottom-1.5 left-[8.5px] top-5 w-px bg-line-2"></span>
                        <?php endif; ?>
                        <b class="block text-[14px] font-extrabold"><?= e($t) ?></b>
                        <span class="text-[13px] text-muted"><?= e($s) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
