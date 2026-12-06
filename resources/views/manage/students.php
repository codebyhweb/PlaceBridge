<?php
/** @var array $rows @var array $pager @var string $search @var array $departments @var array $faculties @var array $levels @var array $import */

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$errorCls = 'mt-1 text-[11.5px] font-semibold text-[#b42318]';

$deptOptions = '';
foreach ($departments as $d) {
    $deptOptions .= '<option value="' . (int) $d->id . '">' . e($d->code . ' — ' . $d->name) . '</option>';
}
$levelOptions = '';
foreach ($levels as $lv) {
    $levelOptions .= '<option value="' . e($lv) . '">' . e($lv) . ' Level</option>';
}
?>

<div class="acu-fade">

    <!-- Toolbar -->
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <form method="get" action="/manage/students" class="flex flex-wrap items-center gap-2">
            <input name="q" value="<?= e($search) ?>" placeholder="Search name, matric or email"
                   class="w-[280px] max-w-full rounded-xl border border-line-2 bg-white px-3.5 py-2.5 text-[13.5px] focus:border-navy">
            <select name="department" class="rounded-xl border border-line-2 bg-white px-3.5 py-2.5 text-[13.5px] focus:border-navy">
                <option value="">All departments</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int) $d->id ?>" <?= (int) $deptFilter === (int) $d->id ? 'selected' : '' ?>>
                        <?= e($d->code . ' — ' . $d->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="session" class="rounded-xl border border-line-2 bg-white px-3.5 py-2.5 text-[13.5px] focus:border-navy">
                <option value="">All sessions</option>
                <?php foreach (($sessions ?? []) as $s): ?>
                    <option value="<?= e($s['name']) ?>" <?= ($sessionFilter ?? '') === $s['name'] ? 'selected' : '' ?>><?= e($s['name']) ?><?= (int) ($s['is_current'] ?? 0) === 1 ? ' (current)' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:border-[#c7d0e4]">Filter</button>
            <?php if ($search !== '' || $deptFilter > 0 || ($sessionFilter ?? '') !== ''): ?>
                <a href="/manage/students" class="rounded-xl px-3 py-2.5 text-[13.5px] font-bold text-navy no-underline">Clear</a>
            <?php endif; ?>
        </form>

        <div class="ml-auto flex items-center gap-2">
            <button type="button" onclick="acuOpenDrawer('acuDrawerImport')"
                    class="cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">
                Import CSV
            </button>
            <button type="button" onclick="acuOpenDrawer('acuDrawerAdd')"
                    class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                + Add student
            </button>
        </div>
    </div>

    <!-- Table -->
    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-line text-[11px] uppercase tracking-[0.07em] text-muted-2">
                        <th class="px-5 py-3.5 font-extrabold">Student</th>
                        <th class="px-4 py-3.5 font-extrabold">Matric No.</th>
                        <th class="px-4 py-3.5 font-extrabold">Faculty</th>
                        <th class="px-4 py-3.5 font-extrabold">Department</th>
                        <th class="px-4 py-3.5 font-extrabold">Session</th>
                        <th class="px-4 py-3.5 font-extrabold">Level</th>
                        <th class="px-4 py-3.5 font-extrabold">Payment</th>
                        <th class="px-4 py-3.5 font-extrabold">Status</th>
                        <th class="px-5 py-3.5 text-right font-extrabold">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($rows)): ?>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $full = trim(
                            ($row['first_name'] ?? '') . ' ' .
                            ($row['middle_name'] ?? '') . ' ' .
                            ($row['last_name'] ?? '')
                        );
                        $initials = strtoupper(
                            substr((string) ($row['first_name'] ?? ''), 0, 1) .
                            substr((string) ($row['last_name'] ?? ''), 0, 1)
                        );
                        ?>
                        <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3">
                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-navy-light text-[11.5px] font-extrabold text-navy">
                                        <?= e($initials ?: 'ST') ?>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="truncate text-[13.5px] font-bold"><?= e($full ?: 'Unknown') ?></div>
                                        <div class="truncate text-[12px] text-muted-2"><?= e($row['email'] ?? '') ?: 'No email yet' ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-[12.5px]"><?= e($row['username'] ?? '—') ?></td>
                            <td class="px-4 py-3.5 text-[12.5px] text-muted"><?= e($row['faculty_name'] ?: ($row['faculty'] ?? '—')) ?></td>
                            <td class="px-4 py-3.5 text-[12.5px] text-muted">
                                <?php if (!empty($row['department_code'])): ?>
                                    <span class="font-mono text-[11.5px] font-bold text-navy"><?= e($row['department_code']) ?></span>
                                    <span class="text-muted-2">·</span>
                                <?php endif; ?>
                                <?= e($row['department_name'] ?? '—') ?>
                            </td>
                            <td class="px-4 py-3.5">
                                <?php $rowSessions = $row['sessions'] ?? []; ?>
                                <?php if (!empty($rowSessions)): ?>
                                    <div class="flex flex-wrap gap-1">
                                        <?php foreach (array_slice($rowSessions, 0, 2) as $rs): ?>
                                            <span class="rounded-md bg-navy-light px-1.5 py-0.5 text-[11px] font-bold text-navy"><?= e($rs['session_name']) ?></span>
                                        <?php endforeach; ?>
                                        <?php if (count($rowSessions) > 2): ?>
                                            <span class="rounded-md bg-canvas-2 px-1.5 py-0.5 text-[11px] font-bold text-muted" title="<?= e(implode(', ', array_column($rowSessions, 'session_name'))) ?>">+<?= count($rowSessions) - 2 ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-[12px] text-muted-2">None</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3.5 text-[12.5px] font-bold"><?= e($row['level'] ?: ($row['program_level'] ?? '—')) ?></td>
                            <td class="px-4 py-3.5">
                                <?php
                                $payStatus = (string) ($row['payment_status'] ?? '');
                                [$payCls, $payLabel] = match ($payStatus) {
                                    'confirmed' => ['bg-okc-bg text-okc-text', 'Paid'],
                                    'awaiting_bursary' => ['bg-warnc-bg text-warnc', 'Awaiting bursary'],
                                    'rejected' => ['bg-dangc-bg text-dangc', 'Rejected'],
                                    'pending' => ['bg-warnc-bg text-warnc', 'Pending'],
                                    default => ['bg-canvas-2 text-muted', 'Not paid'],
                                };
                                ?>
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $payCls ?>"><?= e($payLabel) ?></span>
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= (int) $row['status'] === 1 ? 'bg-okc-bg text-okc-text' : 'bg-dangc-bg text-dangc' ?>">
                                    <?= (int) $row['status'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <button type="button" onclick="acuOpenDrawer('acuDrawerEdit<?= (int) $row['id'] ?>')"
                                        class="cursor-pointer rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 hover:border-navy hover:text-navy">
                                    Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="9" class="px-5 py-14 text-center text-[13.5px] text-muted-2">No students found.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php /* ---------------------------------------------------------- Add drawer */ ?>
<?php ob_start(); ?>
<form id="acuAddStudentForm" method="post" action="/manage/students">
    <?= csrf_field() ?>
    <div class="mb-4 grid grid-cols-3 gap-3">
        <div>
            <label class="<?= $labelCls ?>">First name</label>
            <input name="first_name" required value="<?= e(old('first_name')) ?>" placeholder="Chidi" class="<?= $inputCls ?>">
            <?php if ($err = errors('first_name')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="<?= $labelCls ?>">Middle name</label>
            <input name="middle_name" value="<?= e(old('middle_name')) ?>" placeholder="Emeka" class="<?= $inputCls ?>">
        </div>
        <div>
            <label class="<?= $labelCls ?>">Last name</label>
            <input name="last_name" required value="<?= e(old('last_name')) ?>" placeholder="Okonkwo" class="<?= $inputCls ?>">
            <?php if ($err = errors('last_name')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
        </div>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Matric number</label>
        <input name="matric_no" required value="<?= e(old('matric_no')) ?>" placeholder="e.g. ACU/22/SCI/0123" class="<?= $inputCls ?>">
        <?php if ($err = errors('matric_no')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Email address</label>
        <input name="email" type="email" value="<?= e(old('email')) ?>" placeholder="Leave blank — the student sets it at first login" class="<?= $inputCls ?>">
        <p class="mt-1 text-[11.5px] text-muted-2">Optional. If blank, the student enters their own email in biodata.</p>
        <?php if ($err = errors('email')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Department</label>
        <select name="department_id" class="<?= $inputCls ?>" required>
            <option value="">Select department</option>
            <?= $deptOptions ?>
        </select>
        <?php if ($err = errors('department_id')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4 grid grid-cols-2 gap-3">
        <div>
            <label class="<?= $labelCls ?>">Level</label>
            <select name="level" class="<?= $inputCls ?>" required>
                <option value="">Select level</option>
                <?= $levelOptions ?>
            </select>
            <?php if ($err = errors('level')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="<?= $labelCls ?>">Phone</label>
            <input name="phone" value="<?= e(old('phone')) ?>" placeholder="0803 000 0000" class="<?= $inputCls ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Academic session</label>
        <select name="session" class="<?= $inputCls ?>" required>
            <?php foreach (($sessions ?? []) as $s): ?>
                <option value="<?= e($s['name']) ?>" <?= (old('session') ?: ($currentSession ?? '')) === $s['name'] ? 'selected' : '' ?>>
                    <?= e($s['name']) ?><?= (int) ($s['is_current'] ?? 0) === 1 ? ' — current' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="mt-1 text-[11.5px] text-muted-2">This is the record the student sees. One student can hold a record in several sessions.</p>
        <?php if ($err = errors('session')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Programme type</label>
        <select name="programme" class="<?= $inputCls ?>" required>
            <?php foreach (($programmes ?? []) as $p): ?>
                <option value="<?= e($p['code']) ?>" <?= (old('programme') ?: 'SIWES') === $p['code'] ? 'selected' : '' ?><?= (int) ($p['status'] ?? 1) !== 1 ? ' disabled' : '' ?>>
                    <?= e($p['name']) ?><?= (int) ($p['status'] ?? 1) !== 1 ? ' (closed)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="mt-1 text-[11.5px] text-muted-2">The programme the student is running this session.</p>
        <?php if ($err = errors('programme')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-2">
        <label class="<?= $labelCls ?>">Password</label>
        <?= pw_field('password', [
            'id'           => 'acuAddStudentPw',
            'autocomplete' => 'new-password',
            'placeholder'  => 'Leave blank to use the surname',
            'class'        => $inputCls,
        ]) ?>
        <p class="mt-1 text-[11.5px] text-muted-2">Defaults to the last name in lowercase.</p>
        <?php if ($err = errors('password')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>

    <div class="mt-4 rounded-xl border border-line bg-canvas-3 p-3.5">
        <label class="flex cursor-pointer items-start gap-2.5">
            <input type="checkbox" name="paid" value="1" class="mt-0.5 h-4 w-4 accent-navy">
            <span>
                <span class="block text-[13px] font-extrabold text-ink-2">Payment already made</span>
                <span class="mt-0.5 block text-[11.5px] leading-relaxed text-muted-2">
                    Records the logbook payment as confirmed, so the student can proceed immediately.
                </span>
            </span>
        </label>
        <div class="mt-2.5">
            <label class="mb-1 block text-[11.5px] font-bold text-ink-2">Amount paid (₦) <span class="font-semibold text-muted-2">— optional</span></label>
            <input name="paid_amount" type="number" step="0.01" min="0" placeholder="Leave blank to use the published fee" class="<?= $inputCls ?>">
        </div>
        <?php if ($err = errors('paid')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
</form>
<?php
$drawerId    = 'acuDrawerAdd';
$drawerTitle = 'Add student';
$drawerSub   = 'Create a single student record';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerAdd')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuAddStudentForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Add student</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php /* --------------------------------------------------------- Edit drawers */ ?>
<?php foreach ($rows as $row): ?>
    <?php $sid = (int) $row['id']; ob_start(); ?>
    <form id="acuEditStudentForm<?= $sid ?>" method="post" action="/manage/students/<?= $sid ?>/update">
        <?= csrf_field() ?>
        <div class="mb-4 grid grid-cols-3 gap-3">
            <div>
                <label class="<?= $labelCls ?>">First name</label>
                <input name="first_name" required value="<?= e($row['first_name'] ?? '') ?>" placeholder="Chidi" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Middle name</label>
                <input name="middle_name" value="<?= e($row['middle_name'] ?? '') ?>" placeholder="Emeka" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Last name</label>
                <input name="last_name" required value="<?= e($row['last_name'] ?? '') ?>" placeholder="Okonkwo" class="<?= $inputCls ?>">
            </div>
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Matric number</label>
            <input name="matric_no" required value="<?= e($row['username'] ?? '') ?>" placeholder="ACU/22/SCI/0123" class="<?= $inputCls ?>">
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Email address</label>
            <input name="email" type="email" value="<?= e($row['email'] ?? '') ?>" placeholder="Leave blank — the student sets it at first login" class="<?= $inputCls ?>">
            <p class="mt-1 text-[11.5px] text-muted-2">Optional. Blank means the student has not supplied one yet.</p>
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Department</label>
            <select name="department_id" class="<?= $inputCls ?>" required>
                <option value="">Select department</option>
                <?php foreach ($departments as $d): ?>
                    <option value="<?= (int) $d->id ?>" <?= (int) $row['department_id'] === (int) $d->id ? 'selected' : '' ?>>
                        <?= e($d->code . ' — ' . $d->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-4 grid grid-cols-2 gap-3">
            <div>
                <label class="<?= $labelCls ?>">Level</label>
                <select name="level" class="<?= $inputCls ?>">
                    <option value="">Select level</option>
                    <?php foreach ($levels as $lv): ?>
                        <option value="<?= e($lv) ?>" <?= (string) $row['level'] === (string) $lv ? 'selected' : '' ?>><?= e($lv) ?> Level</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="<?= $labelCls ?>">Phone</label>
                <input name="phone" value="<?= e($row['phone'] ?? '') ?>" placeholder="0803 000 0000" class="<?= $inputCls ?>">
            </div>
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Status</label>
            <select name="status" class="<?= $inputCls ?>">
                <option value="1" <?= (int) $row['status'] === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= (int) $row['status'] !== 1 ? 'selected' : '' ?>>Inactive</option>
            </select>
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Academic session</label>
            <?php
            $rowSessions = $row['sessions'] ?? [];
            $rowSessionName = (string) ($rowSessions[0]['session_name'] ?? ($currentSession ?? ''));
            $lockedToSingle = count($rowSessions) === 1;
            ?>
            <select name="session" class="<?= $inputCls ?>">
                <?php foreach (($sessions ?? []) as $s): ?>
                    <option value="<?= e($s['name']) ?>" <?= $rowSessionName === $s['name'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="mt-1 text-[11.5px] text-muted-2">
                <?php if (count($rowSessions) > 1): ?>
                    Records: <?= e(implode(', ', array_column($rowSessions, 'session_name'))) ?>. A new session is added only if this student does not already have it.
                <?php elseif ($lockedToSingle): ?>
                    Changing this moves the student's record to the chosen session.
                <?php else: ?>
                    This student has no session record yet — choosing one creates it.
                <?php endif; ?>
            </p>
            <?php if ($err = errors('session')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Programme type</label>
            <?php
            $rowProgramme = (string) ($row['programme_type'] ?? 'SIWES');
            ?>
            <select name="programme" class="<?= $inputCls ?>">
                <?php foreach (($programmes ?? []) as $p): ?>
                    <option value="<?= e($p['code']) ?>" <?= $rowProgramme === $p['code'] ? 'selected' : '' ?>>
                        <?= e($p['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="mt-1 text-[11.5px] text-muted-2">Changing this moves the student to that programme's settings.</p>
        </div>
        <div class="mb-2">
            <label class="<?= $labelCls ?>">New password</label>
            <?= pw_field('password', [
                'id'           => 'acuEditStudentPw' . $sid,
                'autocomplete' => 'new-password',
                'placeholder'  => 'Leave blank to keep current password',
                'class'        => $inputCls,
            ]) ?>
        </div>
    </form>
    <?php
    $drawerId    = 'acuDrawerEdit' . $sid;
    $drawerTitle = 'Edit student';
    $drawerSub   = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
    $drawerBody  = (string) ob_get_clean();
    ob_start();
    ?>
    <div class="flex gap-2.5">
        <button type="button" onclick="acuCloseDrawer('acuDrawerEdit<?= $sid ?>')"
                class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
        <button type="submit" form="acuEditStudentForm<?= $sid ?>"
                class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Save changes</button>
    </div>
    <?php
    $drawerFooter = (string) ob_get_clean();
    include __DIR__ . '/../partials/drawer.php';
    ?>
<?php endforeach; ?>

<?php /* --------------------------------------------------------- Import drawer */ ?>
<?php ob_start(); ?>
<div id="acuImportWrap">
    <form id="acuImportForm" method="post" action="/manage/students/import" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">CSV file</label>
            <input type="file" name="csv" accept=".csv,text/csv" required
                   class="w-full cursor-pointer rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13px] file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-navy file:px-3 file:py-1.5 file:text-[12px] file:font-bold file:text-white">
            <p class="mt-1 text-[11.5px] text-muted-2">Maximum 8 MB. First row must be the header.</p>
        </div>

        <div class="mb-4">
            <label class="<?= $labelCls ?>">Academic session for these students</label>
            <select name="session" required class="<?= $inputCls ?>">
                <?php foreach (($sessions ?? []) as $s): ?>
                    <option value="<?= e($s['name']) ?>" <?= ($currentSession ?? '') === $s['name'] ? 'selected' : '' ?>><?= e($s['name']) ?><?= (int) ($s['is_current'] ?? 0) === 1 ? ' — current' : '' ?></option>
                <?php endforeach; ?>
            </select>
            <p class="mt-1 text-[11.5px] text-muted-2">Applied to every row. The CSV does not need a session column.</p>
        </div>

        <div class="mb-4">
            <label class="<?= $labelCls ?>">Programme type for these students</label>
            <select name="programme" required class="<?= $inputCls ?>">
                <?php foreach (($programmes ?? []) as $p): ?>
                    <option value="<?= e($p['code']) ?>" <?= (int) ($p['status'] ?? 1) === 1 ? '' : 'disabled' ?>><?= e($p['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="mt-1 text-[11.5px] text-muted-2">Every imported student is enrolled on this programme.</p>
        </div>

        <div class="mb-4 flex items-center justify-between gap-3 rounded-xl border border-line bg-canvas-3 px-3.5 py-2.5">
            <span class="text-[11.5px] leading-relaxed text-muted">Start from the template so the columns match.</span>
            <a href="/manage/students/import/template"
               class="shrink-0 rounded-lg border border-line bg-white px-3 py-1.5 text-[11.5px] font-extrabold text-navy no-underline hover:border-navy">
                Download template
            </a>
        </div>

        <div class="mb-4 rounded-xl border border-line bg-canvas-3 p-3.5">
            <div class="mb-2 text-[12px] font-extrabold text-ink-2">What each column holds</div>
            <div class="grid gap-1.5">
                <?php foreach (($importColumns ?? []) as $col => $meta): ?>
                    <div class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5">
                        <code class="rounded-md bg-white px-2 py-0.5 text-[11px] font-bold <?= !empty($meta['required']) ? 'text-navy' : 'text-muted' ?>"><?= e($col) ?></code>
                        <?php if (!empty($meta['required'])): ?>
                            <span class="text-[10px] font-extrabold uppercase tracking-wide text-[#b42318]">required</span>
                        <?php else: ?>
                            <span class="text-[10px] font-extrabold uppercase tracking-wide text-muted-2">optional</span>
                        <?php endif; ?>
                        <span class="text-[11.5px] leading-relaxed text-muted"><?= e($meta['note']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="mt-2.5 border-t border-line pt-2 text-[11.5px] leading-relaxed text-muted-2">
                <b>session</b> and <b>programme</b> are not columns — they come from the two selects above.
                <b>faculty</b> is not a column either: it is taken from the department automatically.
            </p>
        </div>

        <div id="acuImportProgress" class="hidden">
            <div class="mb-2 flex items-center justify-between text-[12px] font-bold">
                <span id="acuImportLabel" class="text-ink-2">Preparing…</span>
                <span id="acuImportPct" class="text-navy">0%</span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-line-soft">
                <div id="acuImportBar" class="h-full rounded-full bg-navy transition-[width] duration-200" style="width:0%"></div>
            </div>
            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-lg bg-okc-bg py-2">
                    <div id="acuImportCreated" class="text-[15px] font-extrabold text-okc-text">0</div>
                    <div class="text-[10.5px] font-bold uppercase tracking-wide text-okc-text">Created</div>
                </div>
                <div class="rounded-lg bg-warnc-bg py-2">
                    <div id="acuImportSkipped" class="text-[15px] font-extrabold text-warnc">0</div>
                    <div class="text-[10.5px] font-bold uppercase tracking-wide text-warnc">Skipped</div>
                </div>
                <div class="rounded-lg bg-canvas-2 py-2">
                    <div id="acuImportTotal" class="text-[15px] font-extrabold text-ink">0</div>
                    <div class="text-[10.5px] font-bold uppercase tracking-wide text-muted">Rows</div>
                </div>
            </div>
            <div id="acuImportErrors" class="mt-3 hidden max-h-[180px] overflow-y-auto rounded-lg border border-line bg-white p-2.5"></div>
        </div>
    </form>
</div>
<?php
$drawerId    = 'acuDrawerImport';
$drawerTitle = 'Import students from CSV';
$drawerSub   = 'Bulk upload with live validation';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerImport')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Close</button>
    <button type="submit" id="acuImportSubmit" form="acuImportForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark disabled:opacity-60">Start import</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<script>
(function () {
    const form    = document.getElementById('acuImportForm');
    const panel   = document.getElementById('acuImportProgress');
    const bar     = document.getElementById('acuImportBar');
    const pct     = document.getElementById('acuImportPct');
    const label   = document.getElementById('acuImportLabel');
    const created = document.getElementById('acuImportCreated');
    const skipped = document.getElementById('acuImportSkipped');
    const total   = document.getElementById('acuImportTotal');
    const errBox  = document.getElementById('acuImportErrors');
    const submit  = document.getElementById('acuImportSubmit');

    if (!form) return;

    const csrf = form.querySelector('input[name="_token"]').value;

    function renderFailures(list) {
        if (!list || !list.length) return;
        errBox.classList.remove('hidden');
        errBox.innerHTML = list.map(function (f) {
            return '<div class="border-b border-line-soft py-1 text-[11px] text-[#b42318] last:border-0">'
                 + '<b>Row ' + f.row + ':</b> ' + String(f.reason).replace(/[<>&]/g, '') + '</div>';
        }).join('');
    }

    async function runBatch() {
        const body = new URLSearchParams({ _token: csrf, batch: '200' });
        const res  = await fetch('/manage/students/import/batch', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        });
        const data = await res.json();

        bar.style.width   = data.percent + '%';
        pct.textContent   = data.percent + '%';
        created.textContent = data.created;
        skipped.textContent = data.skipped;
        total.textContent   = data.total;
        label.textContent   = 'Processed ' + data.cursor + ' of ' + data.total + ' rows…';
        renderFailures(data.failures);

        if (!data.done) {
            setTimeout(runBatch, 60);
        } else {
            label.textContent = 'Import complete';
            bar.style.width = '100%';
            pct.textContent = '100%';
            submit.disabled = false;
            submit.textContent = 'Done';
            submit.onclick = function () { window.location.href = '/manage/students'; };
            submit.removeAttribute('form');
            submit.type = 'button';
            window.__acuHandled = false;
        }
    }

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        /* This wizard renders its own progress UI; keep the global spinner out of the way. */
        window.__acuHandled = true;
        acuUnbusy(submit);

        const file = form.querySelector('input[name="csv"]').files[0];
        if (!file) return;

        if (!/\.csv$/i.test(file.name)) {
            alert('Please choose a .csv file.');
            return;
        }
        if (file.size > 8 * 1024 * 1024) {
            alert('File is larger than 8 MB.');
            return;
        }

        panel.classList.remove('hidden');
        submit.disabled = true;
        label.textContent = 'Uploading…';

        const fd = new FormData(form);
        fetch(form.action, { method: 'POST', body: fd, redirect: 'follow' })
            .then(function () {
                label.textContent = 'Validating rows…';
                runBatch();
            })
            .catch(function () {
                label.textContent = 'Upload failed.';
                submit.disabled = false;
                window.__acuHandled = false;
            });
    });
})();
</script>

<?php if (!empty($import) && empty($import['finished']) && !empty($import['total'])): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerImport'); });
</script>
<?php endif; ?>

<?php if (errors('first_name') || errors('last_name') || errors('matric_no') || errors('email') || errors('department_id') || errors('level') || errors('password')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerAdd'); });
</script>
<?php endif; ?>
