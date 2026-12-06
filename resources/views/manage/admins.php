<?php
/** @var array $rows  @var array $roles */
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$errorCls = 'mt-1 text-[11.5px] font-semibold text-[#b42318]';
?>

<div class="acu-fade rounded-[20px] border border-line bg-white">
    <?php
    $roleOpts = ['' => 'All roles'];
    foreach ($roles as $k => $lbl) { $roleOpts[$k] = is_array($lbl) ? ($lbl['label'] ?? $k) : $lbl; }
    $filterAction = '/manage/admins';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Name, email or phone';
    $filterSelects = [
        ['name' => 'role', 'label' => 'Role', 'value' => $role ?? '', 'options' => $roleOpts],
        ['name' => 'status', 'label' => 'Status', 'value' => $status ?? '',
         'options' => ['' => 'All statuses', 'active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended']],
    ];
    include __DIR__ . '/../partials/table-filters.php';
    ?>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] border-collapse text-left">
            <thead>
                <tr class="border-b border-line-soft text-[11px] uppercase tracking-wide text-muted-2">
                    <th class="px-6 py-3 font-extrabold">Staff member</th>
                    <th class="px-4 py-3 font-extrabold">Role</th>
                    <th class="px-4 py-3 font-extrabold">Phone</th>
                    <th class="px-4 py-3 font-extrabold">Status</th>
                    <th class="px-6 py-3 text-right font-extrabold">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3">
                        <td class="px-6 py-3.5">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-navy text-[11.5px] font-extrabold text-gold">
                                    <?= e(strtoupper(substr((string) $row['name'], 0, 2))) ?>
                                </div>
                                <div class="min-w-0">
                                    <div class="truncate text-[13.5px] font-bold"><?= e($row['name']) ?></div>
                                    <div class="truncate text-[12px] text-muted-2"><?= e($row['email']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-[12.5px] font-semibold text-muted"><?= e($roles[$row['role']] ?? $row['role']) ?></td>
                        <td class="px-4 py-3.5 text-[12.5px] text-muted-2"><?= e($row['phone'] ?: '—') ?></td>
                        <td class="px-4 py-3.5">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= (int) $row['status'] === 1 ? 'bg-okc-bg text-okc-text' : 'bg-dangc-bg text-dangc' ?>">
                                <?= (int) $row['status'] === 1 ? 'Active' : 'Disabled' ?>
                            </span>
                        </td>
                        <td class="px-6 py-3.5 text-right">
                            <button type="button" onclick="acuOpenDrawer('acuDrawerEdit<?= (int) $row['id'] ?>')"
                                    class="cursor-pointer rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 hover:border-navy hover:text-navy">
                                Edit
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="5" class="py-12 text-center text-[13.5px] text-muted-2">No administrators yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php /* ---------- Add drawer ---------- */ ?>
<?php ob_start(); ?>
<form id="acuAddForm" method="post" action="/manage/admins">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Full name</label>
        <input name="name" required value="<?= e(old('name')) ?>" placeholder="e.g. Dr. A. Adeyemi" class="<?= $inputCls ?>">
        <?php if ($err = errors('name')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Email address</label>
        <input name="email" type="email" required value="<?= e(old('email')) ?>" placeholder="name@acu.edu.ng" class="<?= $inputCls ?>">
        <?php if ($err = errors('email')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Role</label>
        <select name="role" class="<?= $inputCls ?>">
            <?php foreach ($roles as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= (string) old('role') === (string) $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Phone number</label>
        <input name="phone" value="<?= e(old('phone')) ?>" placeholder="e.g. 0803 000 0000" class="<?= $inputCls ?>">
    </div>
    <div class="mb-2">
        <label class="<?= $labelCls ?>">Temporary password</label>
        <?= pw_field('password', [
            'autocomplete' => 'new-password',
            'required'     => true,
            'minlength'    => 8,
            'placeholder'  => 'At least 8 characters',
            'class'        => $inputCls,
        ]) ?>
        <p class="mt-1 text-[11.5px] text-muted-2">The staff member can change this after first sign-in.</p>
        <?php if ($err = errors('password')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
</form>
<?php
$drawerId    = 'acuDrawerAdd';
$drawerTitle = 'Add administrator';
$drawerSub   = 'Issue console access to a staff member';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerAdd')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">
        Cancel
    </button>
    <button type="submit" form="acuAddForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">
        Add administrator
    </button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php /* ---------- Edit drawers ---------- */ ?>
<?php foreach ($rows as $row): ?>
    <?php $eid = (int) $row['id']; ob_start(); ?>
    <form id="acuEditForm<?= $eid ?>" method="post" action="/manage/admins/<?= $eid ?>/update">
        <?= csrf_field() ?>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Full name</label>
            <input name="name" required value="<?= e($row['name']) ?>" placeholder="e.g. Dr. A. Adeyemi" class="<?= $inputCls ?>">
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Email address</label>
            <input name="email" type="email" required value="<?= e($row['email']) ?>" placeholder="name@acu.edu.ng" class="<?= $inputCls ?>">
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Role</label>
            <select name="role" class="<?= $inputCls ?>">
                <?php foreach ($roles as $key => $label): ?>
                    <option value="<?= e($key) ?>" <?= $key === $row['role'] ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Phone number</label>
            <input name="phone" value="<?= e($row['phone'] ?? '') ?>" placeholder="e.g. 0803 000 0000" class="<?= $inputCls ?>">
        </div>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Status</label>
            <select name="status" class="<?= $inputCls ?>">
                <option value="1" <?= (int) $row['status'] === 1 ? 'selected' : '' ?>>Active</option>
                <option value="0" <?= (int) $row['status'] !== 1 ? 'selected' : '' ?>>Disabled</option>
            </select>
        </div>
        <div class="mb-2">
            <label class="<?= $labelCls ?>">New password</label>
            <?= pw_field('password', [
                'id'           => 'acuEditAdminPw' . $eid,
                'autocomplete' => 'new-password',
                'placeholder'  => 'Leave blank to keep current password',
                'class'        => $inputCls,
            ]) ?>
            <p class="mt-1 text-[11.5px] text-muted-2">Only fill this in to reset the password.</p>
        </div>
    </form>
    <?php
    $drawerId    = 'acuDrawerEdit' . $eid;
    $drawerTitle = 'Edit administrator';
    $drawerSub   = (string) $row['name'];
    $drawerBody  = (string) ob_get_clean();
    ob_start();
    ?>
    <div class="flex gap-2.5">
        <button type="button" onclick="acuCloseDrawer('acuDrawerEdit<?= $eid ?>')"
                class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">
            Cancel
        </button>
        <button type="submit" form="acuEditForm<?= $eid ?>"
                class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">
            Save changes
        </button>
    </div>
    <?php
    $drawerFooter = (string) ob_get_clean();
    include __DIR__ . '/../partials/drawer.php';
    ?>
<?php endforeach; ?>

<?php if (errors('name') || errors('email') || errors('password')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerAdd'); });
</script>
<?php endif; ?>
