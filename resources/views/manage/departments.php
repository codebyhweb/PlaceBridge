<?php $inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none'; ?>
<div class="acu-fade">
    <div class="rounded-[20px] border border-line bg-white p-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <div class="text-[15px] font-extrabold">All departments <span class="font-semibold text-muted-2">(<?= (int) ($pager['total'] ?? count($rows)) ?>)</span></div>
            <div class="flex flex-wrap items-center gap-1.5">
                <?php
                $tabs = [
                    '' => 'All',
                    'unassigned' => 'Unassigned (' . (int) ($unassignedCount ?? 0) . ')',
                    'assigned' => 'Assigned',
                ];
                $current = $filter ?? '';
                foreach ($tabs as $key => $label):
                    $active = $current === $key;
                    $href = $key === '' ? '/manage/departments' : '/manage/departments?filter=' . $key;
                ?>
                    <a href="<?= e($href) ?>"
                       class="rounded-lg border px-2.5 py-1 text-[12px] font-bold no-underline <?= $active ? 'border-navy bg-navy text-white' : 'border-line bg-white text-ink-2 hover:border-navy hover:text-navy' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
                <button type="button" onclick="acuOpenDrawer('acuDrawerDepartment')"
                        class="ml-1 cursor-pointer rounded-xl bg-navy px-4 py-2 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                    + Add department
                </button>
            </div>
        </div>
        <?php
        $filterAction = '/manage/departments';
        $filterSearch = $search ?? '';
        $filterPlaceholder = 'Department name, code or faculty';
        $filterSelects = [];
        include __DIR__ . '/../partials/table-filters.php';
        ?>
        <?php if (!empty($unassignedCount) && ($filter ?? '') === ''): ?>
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-warnc-bg px-3.5 py-2.5 text-[12.5px] font-semibold text-warnc">
                <?= (int) $unassignedCount ?> departments have no SIWES coordinator. Pick one in the row and press Assign.
                <a href="/manage/departments?filter=unassigned" class="font-extrabold text-warnc underline">Show unassigned →</a>
            </div>
        <?php endif; ?>
        <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $row): ?>
                <?php
                $rowId       = (int) $row['id'];
                $rowFaculty  = (string) ($row['faculty_name'] ?? $row['faculty'] ?? '');
                $rowActive   = (int) ($row['status'] ?? 1) === 1;
                ?>
                <div class="flex flex-wrap items-center gap-3 border-b border-line-soft py-3 last:border-0">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-navy-light text-[11.5px] font-extrabold text-navy"><?= e($row['code']) ?></div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="truncate text-[14px] font-bold"><?= e($row['name']) ?></span>
                            <?php if (!$rowActive): ?>
                                <span class="rounded-full bg-line-soft px-2 py-0.5 text-[10.5px] font-extrabold uppercase text-muted">Inactive</span>
                            <?php endif; ?>
                        </div>
                        <div class="truncate text-[12.5px] text-muted-2"><?= e($rowFaculty ?: 'No faculty set') ?></div>
                    </div>
                    <div class="flex shrink-0 items-center gap-1.5">
                        <button type="button" data-modal-open="deptEdit<?= $rowId ?>" title="Edit department" aria-label="Edit department"
                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line text-muted-2 hover:border-navy hover:bg-canvas-2 hover:text-navy">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                            </svg>
                        </button>
                        <form method="post" action="/manage/departments/<?= $rowId ?>/toggle" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" title="<?= $rowActive ? 'Deactivate' : 'Activate' ?>"
                                    class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line <?= $rowActive ? 'text-muted-2 hover:border-[#f6c4bf] hover:bg-[#fee4e2] hover:text-[#b42318]' : 'text-okc-text hover:border-okc-text hover:bg-okc-bg' ?>">
                                <?php if ($rowActive): ?>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12h8"/></svg>
                                <?php else: ?>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12h8M12 8v8"/></svg>
                                <?php endif; ?>
                            </button>
                        </form>
                    </div>
                    <form method="post" action="/manage/departments/<?= $rowId ?>/coordinator"
                          class="flex shrink-0 flex-wrap items-center justify-end gap-2">
                        <?= csrf_field() ?>
                        <span class="text-[11px] font-extrabold uppercase tracking-wide <?= $row['coordinator'] ? 'text-muted-2' : 'text-dangc' ?>">
                            <?= $row['coordinator'] ? 'Coordinator' : 'Unassigned' ?>
                        </span>
                        <select name="coordinator_id" class="w-auto max-w-[190px] rounded-lg border border-line-2 bg-canvas-3 px-2.5 py-1.5 text-[12.5px] focus:border-navy">
                            <option value="">— Unassigned —</option>
                            <?php foreach ($coordinators as $admin): ?>
                                <option value="<?= (int) $admin->id ?>" <?= (int) $row['coordinator_id'] === (int) $admin->id ? 'selected' : '' ?>><?= e($admin->name) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="cursor-pointer rounded-lg border border-line bg-white px-3 py-1.5 text-[12.5px] font-bold text-ink-2 hover:border-[#c7d0e4]">Assign</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="py-10 text-center text-[14px] text-muted-2">No departments yet.</div>
        <?php endif; ?>
        <?php $pagerTight = true; include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php /* ------------------------------------------------- Add department drawer */ ?>
<?php ob_start(); ?>
<form id="acuDepartmentForm" method="post" action="/manage/departments">
    <?= csrf_field() ?>
    <div class="mb-4 grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Code</label>
            <input name="code" required value="<?= e(old('code')) ?>" placeholder="e.g. CSC" class="<?= $inputCls ?>">
            <?php if ($err = errors('code')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Faculty</label>
            <input name="faculty" value="<?= e(old('faculty')) ?>" placeholder="e.g. Computing" class="<?= $inputCls ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Department name</label>
        <input name="name" required value="<?= e(old('name')) ?>" placeholder="e.g. Computer Science" class="<?= $inputCls ?>">
        <?php if ($err = errors('name')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-2">
        <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">SIWES coordinator</label>
        <select name="coordinator_id" class="<?= $inputCls ?>">
            <option value="">Unassigned</option>
            <?php foreach ($coordinators as $admin): ?>
                <option value="<?= (int) $admin->id ?>" <?= e(old('coordinator_id')) === (string) $admin->id ? 'selected' : '' ?>><?= e($admin->name) ?></option>
            <?php endforeach; ?>
        </select>
        <p class="mt-1 text-[11.5px] text-muted-2">You can also assign a coordinator later from the list.</p>
    </div>
</form>
<?php
$drawerId    = 'acuDrawerDepartment';
$drawerTitle = 'Add department';
$drawerSub   = 'Students select their department at registration';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerDepartment')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuDepartmentForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Add department</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php /* --------------------------------------------- Edit department modals */ ?>
<?php foreach ($rows as $row): ?>
    <?php
    $rowId = (int) $row['id'];
    $currentFacultyId = (int) ($row['faculty_id'] ?? 0);

    ob_start(); ?>
    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
            <div>
                <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="deptCode<?= $rowId ?>">Code</label>
                <input id="deptCode<?= $rowId ?>" name="code" form="deptForm<?= $rowId ?>" required
                       value="<?= e((string) $row['code']) ?>" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="deptFaculty<?= $rowId ?>">Faculty</label>
                <select id="deptFaculty<?= $rowId ?>" name="faculty_id" form="deptForm<?= $rowId ?>" class="<?= $inputCls ?>">
                    <option value="">— No faculty —</option>
                    <?php foreach ($faculties as $fac): ?>
                        <option value="<?= (int) $fac['id'] ?>" <?= $currentFacultyId === (int) $fac['id'] ? 'selected' : '' ?>><?= e($fac['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="deptName<?= $rowId ?>">Department name</label>
            <input id="deptName<?= $rowId ?>" name="name" form="deptForm<?= $rowId ?>" required
                   value="<?= e((string) $row['name']) ?>" class="<?= $inputCls ?>">
        </div>
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="deptCoord<?= $rowId ?>">SIWES coordinator</label>
            <select id="deptCoord<?= $rowId ?>" name="coordinator_id" form="deptForm<?= $rowId ?>" class="<?= $inputCls ?>">
                <option value="">Unassigned</option>
                <?php foreach ($coordinators as $admin): ?>
                    <option value="<?= (int) $admin->id ?>" <?= (int) ($row['coordinator_id'] ?? 0) === (int) $admin->id ? 'selected' : '' ?>><?= e($admin->name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if (!$faculties): ?>
            <p class="rounded-xl bg-warnc-bg px-3.5 py-2.5 text-[12px] font-semibold text-warnc">
                No faculties have been created yet. <a href="/manage/faculties" class="underline">Add one first</a> to group departments.
            </p>
        <?php endif; ?>
    </div>
    <?php $modalBody = ob_get_clean();

    ob_start(); ?>
    <div class="flex items-center justify-end gap-2">
        <button type="button" onclick="acuCloseModal('deptEdit<?= $rowId ?>')"
                class="cursor-pointer rounded-xl border border-line px-4 py-2 text-[12.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">Cancel</button>
        <button type="submit" form="deptForm<?= $rowId ?>"
                class="cursor-pointer rounded-xl bg-navy px-4 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">Save changes</button>
    </div>
    <?php $modalFooter = ob_get_clean();

    $modalId    = 'deptEdit' . $rowId;
    $modalTitle = 'Edit department';
    $modalSub   = (string) $row['name'];
    include __DIR__ . '/../partials/modal.php';
    ?>
    <form id="deptForm<?= $rowId ?>" method="post" action="/manage/departments" class="hidden">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $rowId ?>">
    </form>
<?php endforeach; ?>

<?php if (errors('code') || errors('name')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerDepartment'); });
</script>
<?php endif; ?>
