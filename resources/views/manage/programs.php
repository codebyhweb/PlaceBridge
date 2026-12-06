<?php
/** @var array $rows @var array $pager @var array $departments */
$all = $rows ?? [];
// The list page paginates; keep the plain array for counting.
$count = (int) ($pager['total'] ?? count($all));
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
?>
<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $levelOpts = ['' => 'All levels'];
    foreach (($levels ?? []) as $lvl) { $levelOpts[$lvl] = $lvl; }
    $filterAction = '/manage/programs';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Department or type';
    $filterSelects = [['name' => 'level', 'label' => 'Level', 'value' => $level ?? '', 'options' => $levelOpts]];
    include __DIR__ . '/../partials/table-filters.php';
    ?>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] border-collapse text-left">
            <thead>
                <tr class="border-b border-line-soft text-[11px] uppercase tracking-wide text-muted-2">
                    <th class="px-6 py-3 font-extrabold">Department</th>
                    <th class="px-4 py-3 font-extrabold">Type</th>
                    <th class="px-4 py-3 font-extrabold">Level</th>
                    <th class="px-4 py-3 font-extrabold">Session</th>
                    <th class="px-4 py-3 font-extrabold">Duration</th>
                    <th class="px-6 py-3 text-right font-extrabold">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($all)): ?>
                <?php foreach ($all as $row): ?>
                    <?php $rowId = (int) $row['id']; $rowActive = (int) ($row['status'] ?? 1) === 1; ?>
                    <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3">
                        <td class="px-6 py-3.5 text-[13.5px] font-bold">
                            <?= e($row['department'] ?: '—') ?>
                            <?php if (!$rowActive): ?>
                                <span class="ml-2 rounded-full bg-line-soft px-2 py-0.5 text-[10.5px] font-extrabold uppercase text-muted">Inactive</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="rounded-full bg-gold-soft px-2.5 py-1 text-[11px] font-extrabold text-gold-dark"><?= e($row['type']) ?></span>
                        </td>
                        <td class="px-4 py-3.5 text-[12.5px] font-bold text-muted">Level <?= e($row['level']) ?></td>
                        <td class="px-4 py-3.5 text-[12.5px] text-muted-2"><?= e($row['session'] ?: 'no session') ?></td>
                        <td class="px-4 py-3.5 text-[12.5px] font-semibold text-muted"><?= (int) $row['duration_months'] ?> months</td>
                        <td class="px-6 py-3.5">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" data-modal-open="progEdit<?= $rowId ?>" title="Edit programme" aria-label="Edit programme"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line text-muted-2 hover:border-navy hover:bg-canvas-2 hover:text-navy">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                    </svg>
                                </button>
                                <form method="post" action="/manage/programs/<?= $rowId ?>/toggle" class="m-0">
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
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="px-6 py-14 text-center text-[13.5px] text-muted-2">No programmes yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php /* -------------------------------------------------- Add programme drawer */ ?>
<?php ob_start(); ?>
<form id="acuProgramForm" method="post" action="/manage/programs">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Department</label>
        <select name="department_id" required class="<?= $inputCls ?>">
            <option value="">Select department</option>
            <?php foreach ($departments as $dept): ?>
                <option value="<?= (int) $dept->id ?>" <?= e(old('department_id')) === (string) $dept->id ? 'selected' : '' ?>><?= e($dept->name) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($err = errors('department_id')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4 grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
        <div>
            <label class="<?= $labelCls ?>">Level</label>
            <input name="level" value="<?= e(old('level') ?: '400') ?>" required class="<?= $inputCls ?>">
        </div>
        <div>
            <label class="<?= $labelCls ?>">Type</label>
            <select name="type" class="<?= $inputCls ?>">
                <option value="SIWES">SIWES</option>
                <option value="SWEP">SWEP</option>
            </select>
        </div>
    </div>
    <div class="mb-2">
        <label class="<?= $labelCls ?>">Duration (months)</label>
        <input name="duration_months" type="number" min="1" max="24" value="<?= e(old('duration_months') ?: '6') ?>" required class="<?= $inputCls ?>">
    </div>
</form>
<?php
$drawerId    = 'acuDrawerProgram';
$drawerTitle = 'Add programme';
$drawerSub   = 'SIWES or SWEP duration for a department and level';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerProgram')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuProgramForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Add programme</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php /* ------------------------------------------------ Edit programme modals */ ?>
<?php foreach ($all as $row): ?>
    <?php
    $rowId = (int) $row['id'];

    ob_start(); ?>
    <div class="space-y-4">
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="progDept<?= $rowId ?>">Department</label>
            <select id="progDept<?= $rowId ?>" name="department_id" form="progForm<?= $rowId ?>" required class="<?= $inputCls ?>">
                <option value="">Select department</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?= (int) $dept->id ?>" <?= (int) $row['department_id'] === (int) $dept->id ? 'selected' : '' ?>><?= e($dept->name) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
            <div>
                <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="progLevel<?= $rowId ?>">Level</label>
                <input id="progLevel<?= $rowId ?>" name="level" form="progForm<?= $rowId ?>" required
                       value="<?= e((string) $row['level']) ?>" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="progType<?= $rowId ?>">Type</label>
                <select id="progType<?= $rowId ?>" name="type" form="progForm<?= $rowId ?>" class="<?= $inputCls ?>">
                    <?php foreach (['SIWES', 'SWEP'] as $t): ?>
                        <option value="<?= $t ?>" <?= $row['type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="progDur<?= $rowId ?>">Duration (months)</label>
            <input id="progDur<?= $rowId ?>" name="duration_months" type="number" min="1" max="24" form="progForm<?= $rowId ?>" required
                   value="<?= (int) $row['duration_months'] ?>" class="<?= $inputCls ?>">
        </div>
    </div>
    <?php $modalBody = ob_get_clean();

    ob_start(); ?>
    <div class="flex items-center justify-end gap-2">
        <button type="button" onclick="acuCloseModal('progEdit<?= $rowId ?>')"
                class="cursor-pointer rounded-xl border border-line px-4 py-2 text-[12.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">Cancel</button>
        <button type="submit" form="progForm<?= $rowId ?>"
                class="cursor-pointer rounded-xl bg-navy px-4 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">Save changes</button>
    </div>
    <?php $modalFooter = ob_get_clean();

    $modalId    = 'progEdit' . $rowId;
    $modalTitle = 'Edit programme';
    $modalSub   = (string) ($row['department'] ?: '') . ' · Level ' . $row['level'];
    include __DIR__ . '/../partials/modal.php';
    ?>
    <form id="progForm<?= $rowId ?>" method="post" action="/manage/programs" class="hidden">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $rowId ?>">
    </form>
<?php endforeach; ?>

<?php if (errors('department_id') || errors('level') || errors('duration_months')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerProgram'); });
</script>
<?php endif; ?>
