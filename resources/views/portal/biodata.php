<?php
/** @var \app\models\User $user @var array $departments @var array $levels */

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$errorCls = 'mt-1 text-[11.5px] font-semibold text-[#b42318]';
?>

<div class="acu-fade">

    <div class="mb-5 rounded-xl2 border border-gold-soft bg-gold-soft px-4 py-3">
        <div class="flex items-start gap-2.5">
            <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-gold text-[12px] font-extrabold text-[#3a2c05]">1</span>
            <div>
                <div class="text-[13px] font-extrabold text-ink">Welcome, <?= e($user->first_name ?: 'student') ?>.</div>
                <p class="mt-0.5 text-[12px] leading-relaxed text-ink-2">
                    Confirm your details before you can submit clearances or record a placement.
                    Your matric number and email are how the SIWES office reaches you.
                </p>
            </div>
        </div>
    </div>

    <form method="post" action="/portal/biodata" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div class="mb-4">
            <div class="mb-2 text-[12px] font-extrabold uppercase tracking-wide text-muted-2">Passport photograph</div>
            <div class="flex items-center gap-4">
                <?php $pp = $user->passportPath(); ?>
                <?php if ($pp): ?>
                    <img src="/portal/passport?v=<?= e(substr(md5((string) ($user->passport_path ?? '')), 0, 8)) ?>" alt="Passport" class="h-16 w-16 rounded-xl border border-line object-cover">
                <?php else: ?>
                    <div class="flex h-16 w-16 items-center justify-center rounded-xl border border-dashed border-line-2 text-[11px] text-muted-2">Photo</div>
                <?php endif; ?>
                <div class="min-w-0 flex-1">
                    <input type="file" name="passport" accept=".jpg,.jpeg,.png"
                           class="w-full cursor-pointer rounded-xl border border-dashed border-line-2 bg-canvas-3 px-3.5 py-3 text-[12.5px] file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-navy file:px-3 file:py-1.5 file:text-[12px] file:font-bold file:text-white">
                    <p class="mt-1 text-[11.5px] text-muted-2">JPG or PNG, max 2 MB. It appears on your portal account.</p>
                    <?php if ($err = errors('passport')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
                </div>
            </div>
        </div>

        <div class="mb-4">
            <div class="mb-2 text-[12px] font-extrabold uppercase tracking-wide text-muted-2">Personal information</div>
            <div class="grid grid-cols-2 gap-3 max-[560px]:grid-cols-1">
                <div>
                    <label class="<?= $labelCls ?>" for="first_name">First name</label>
                    <input id="first_name" name="first_name" required value="<?= e(old('first_name') ?: ($user->first_name ?? '')) ?>"
                           placeholder="Chidi" class="<?= $inputCls ?>">
                    <?php if ($err = errors('first_name')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
                </div>
                <div>
                    <label class="<?= $labelCls ?>" for="last_name">Last name</label>
                    <input id="last_name" name="last_name" required value="<?= e(old('last_name') ?: ($user->last_name ?? '')) ?>"
                           placeholder="Okonkwo" class="<?= $inputCls ?>">
                    <?php if ($err = errors('last_name')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
                </div>
                <div class="col-span-2 max-[560px]:col-span-1">
                    <label class="<?= $labelCls ?>" for="middle_name">Middle name <span class="font-semibold text-muted-2">(optional)</span></label>
                    <input id="middle_name" name="middle_name" value="<?= e(old('middle_name') ?: ($user->middle_name ?? '')) ?>"
                           placeholder="Emeka" class="<?= $inputCls ?>">
                </div>
            </div>
        </div>

        <div class="mb-4">
            <div>
                <label class="<?= $labelCls ?>" for="email">Email address</label>
                <input id="email" name="email" type="email" required value="<?= e(old('email') ?: ($user->email ?? '')) ?>"
                       placeholder="you@student.acu.edu.ng" class="<?= $inputCls ?>">
                <?php if ($err = errors('email')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="mb-4">
            <div>
                <label class="<?= $labelCls ?>" for="phone">Phone number</label>
                <input id="phone" name="phone" required value="<?= e(old('phone') ?: ($user->phone ?? '')) ?>"
                       placeholder="0803 000 0000" class="<?= $inputCls ?>">
                <?php if ($err = errors('phone')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="mb-5 mt-5 border-t border-line-soft pt-4">
            <div class="mb-2 text-[12px] font-extrabold uppercase tracking-wide text-muted-2">Academic information</div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>" for="matric_no">Matriculation number</label>
                <input id="matric_no" name="matric_no" required value="<?= e(old('matric_no') ?: ($user->matricNumber())) ?>"
                       placeholder="e.g. ACU/22/SCI/0123" class="<?= $inputCls ?>">
                <?php if ($err = errors('matric_no')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
            </div>

            <div class="mb-4">
                <label class="<?= $labelCls ?>" for="department_id">Department</label>
                <select id="department_id" name="department_id" required class="<?= $inputCls ?>">
                    <option value="">Select your department</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= (int) $d->id ?>"
                            <?= (int) old('department_id') === (int) $d->id || (int) $user->department_id === (int) $d->id ? 'selected' : '' ?>>
                            <?= e($d->code . ' — ' . $d->name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($err = errors('department_id')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
            </div>

            <div>
                <label class="<?= $labelCls ?>" for="level">Level</label>
                <select id="level" name="level" required class="<?= $inputCls ?>">
                    <option value="">Select</option>
                    <?php foreach ($levels as $lv): ?>
                        <option value="<?= e($lv) ?>"
                            <?= (string) old('level') === (string) $lv || (string) $user->level === (string) $lv ? 'selected' : '' ?>>
                            <?= e($lv) ?> Level
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($err = errors('level')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
            </div>
        </div>

        <button type="submit"
                class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3 text-[14px] font-extrabold text-white hover:bg-navy-dark">
            Save and continue to dashboard
        </button>

        <p class="mt-3 text-center text-[11.5px] text-muted-2">
            You can update these details later from My details.
        </p>
    </form>
</div>
