<?php
/**
 * First-login enrolment: the student picks their academic session and the
 * programme they are running this year.
 *
 * @var object $user
 * @var array  $sessions
 * @var string $currentSession
 * @var array  $programmes   ['code','name','status']
 * @var string $currentProgramme
 * @var array  $levels
 * @var array  $departments
 */
$sessions = $sessions ?? [];
$programmes = $programmes ?? [];
$levels = $levels ?? ['100', '200', '300', '400', '500', '600'];
$departments = $departments ?? [];
$currentProgramme = $currentProgramme ?? 'SIWES';

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$errorCls = 'mt-1 text-[11.5px] font-semibold text-[#b42318]';
?>
<?php if ($err = session()->getFlash('error')): ?>
    <div class="mb-4 rounded-xl border border-[#f6c4bf] bg-[#fee4e2] px-4 py-3 text-[12.5px] font-semibold text-[#b42318]">
        <?= e($err) ?>
    </div>
<?php endif; ?>

<form method="post" action="/portal/enrol" class="grid gap-4">
    <?= csrf_field() ?>

    <div class="rounded-xl border border-line bg-canvas-3 p-3.5">
        <p class="text-[12.5px] leading-relaxed text-muted">
            Welcome, <b class="text-ink"><?= e($user->fullName()) ?></b>. Before you can use the portal,
            choose the session and programme you are running this year. The office uses this to group your
            placement, logbook and payments.
        </p>
    </div>

    <div>
        <label class="<?= $labelCls ?>" for="enrol_session">Academic session</label>
        <select id="enrol_session" name="session" required class="<?= $inputCls ?>">
            <?php foreach ($sessions as $s): ?>
                <option value="<?= e($s['name']) ?>"
                    <?= (old('session') ?: $currentSession) === $s['name'] ? 'selected' : '' ?>>
                    <?= e($s['name']) ?><?= (int) ($s['is_current'] ?? 0) === 1 ? ' — current' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="mt-1 text-[11.5px] text-muted-2">Pick the session the programme runs in. You can hold a record in more than one session over the years.</p>
        <?php if ($err = errors('session')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>

    <div>
        <label class="<?= $labelCls ?>">Programme</label>
        <div class="grid gap-2 sm:grid-cols-2">
            <?php foreach ($programmes as $p): ?>
                <?php $disabled = (int) ($p['status'] ?? 1) !== 1; ?>
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-white p-3 hover:border-navy <?= $disabled ? 'cursor-not-allowed opacity-50' : '' ?>">
                    <input type="radio" name="programme" value="<?= e($p['code']) ?>"
                           class="mt-0.5 h-4 w-4 accent-[#1a3f9e]"
                           <?= (old('programme') ?: $currentProgramme) === $p['code'] ? 'checked' : '' ?>
                           <?= $disabled ? 'disabled' : '' ?>>
                    <span class="min-w-0">
                        <span class="block truncate text-[12.5px] font-bold text-ink"><?= e($p['name']) ?></span>
                        <span class="block text-[11px] text-muted-2"><?= e($p['code']) ?><?= $disabled ? ' — not open' : '' ?></span>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
        <?php if ($err = errors('programme')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        <div>
            <label class="<?= $labelCls ?>" for="enrol_dept">Department</label>
            <select id="enrol_dept" name="department_id" required class="<?= $inputCls ?>">
                <option value="">Select department</option>
                <?php foreach ($departments as $d): ?>
                    <?php
                    $id = is_object($d) ? (int) $d->id : (int) ($d['id'] ?? 0);
                    $name = is_object($d) ? (string) $d->name : (string) ($d['name'] ?? '');
                    $sel = (int) ($user->department_id ?? 0) === $id;
                    ?>
                    <option value="<?= $id ?>" <?= $sel ? 'selected' : '' ?>><?= e($name) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($err = errors('department_id')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="<?= $labelCls ?>" for="enrol_level">Level</label>
            <select id="enrol_level" name="level" required class="<?= $inputCls ?>">
                <option value="">Select level</option>
                <?php foreach ($levels as $l): ?>
                    <option value="<?= e($l) ?>" <?= (old('level') ?: (string) ($user->level ?? '')) === (string) $l ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($err = errors('level')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="flex items-center justify-between gap-3 pt-1">
        <a href="/logout" class="text-[12px] font-semibold text-muted no-underline hover:text-navy">Sign out instead</a>
        <button type="submit" class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">
            Continue to my portal
        </button>
    </div>
</form>
