<?php
/** @var array $rows @var array $pager @var string $search */
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
?>
<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $filterAction = '/manage/faculties';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Faculty name or code';
    $filterSelects = [];
    include __DIR__ . '/../partials/table-filters.php';
    ?>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] border-collapse text-left">
            <thead>
                <tr class="border-b border-line-soft text-[11px] uppercase tracking-wide text-muted-2">
                    <th class="px-6 py-3 font-extrabold">Faculty</th>
                    <th class="px-4 py-3 font-extrabold">Code</th>
                    <th class="px-4 py-3 font-extrabold">Departments</th>
                    <th class="px-4 py-3 font-extrabold">Status</th>
                    <th class="px-6 py-3 text-right font-extrabold">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <?php $rowId = (int) $row['id']; $active = (int) ($row['status'] ?? 1) === 1; ?>
                    <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3">
                        <td class="px-6 py-3.5 text-[13.5px] font-bold"><?= e($row['name']) ?></td>
                        <td class="px-4 py-3.5 font-mono text-[12.5px] text-muted"><?= e($row['code']) ?></td>
                        <td class="px-4 py-3.5 text-[12.5px] font-bold text-muted"><?= (int) ($row['departments'] ?? 0) ?></td>
                        <td class="px-4 py-3.5">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $active ? 'bg-okc-bg text-okc-text' : 'bg-line-soft text-muted' ?>">
                                <?= $active ? 'Active' : 'Inactive' ?>
                            </span>
                        </td>
                        <td class="px-6 py-3.5">
                            <div class="flex items-center justify-end gap-1.5">
                                <button type="button" data-modal-open="facEdit<?= $rowId ?>" title="Edit faculty" aria-label="Edit faculty"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line text-muted-2 hover:border-navy hover:bg-canvas-2 hover:text-navy">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>
                                    </svg>
                                </button>
                                <form method="post" action="/manage/faculties/<?= $rowId ?>/toggle" class="m-0">
                                    <?= csrf_field() ?>
                                    <button type="submit" title="<?= $active ? 'Deactivate' : 'Activate' ?>"
                                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line <?= $active ? 'text-muted-2 hover:border-[#f6c4bf] hover:bg-[#fee4e2] hover:text-[#b42318]' : 'text-okc-text hover:border-okc-text hover:bg-okc-bg' ?>">
                                        <?php if ($active): ?>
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
                <tr><td colspan="5" class="px-6 py-14 text-center text-[13.5px] text-muted-2">No faculties yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php /* ---------------------------------------------------- Add faculty drawer */ ?>
<?php ob_start(); ?>
<form id="acuFacultyForm" method="post" action="/manage/faculties">
    <?= csrf_field() ?>
    <div class="mb-4 grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
        <div>
            <label class="<?= $labelCls ?>">Code</label>
            <input name="code" required value="<?= e(old('code')) ?>" placeholder="e.g. SCI" class="<?= $inputCls ?>">
            <?php if ($err = errors('code')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="<?= $labelCls ?>">Faculty name</label>
            <input name="name" required value="<?= e(old('name')) ?>" placeholder="e.g. Faculty of Science" class="<?= $inputCls ?>">
            <?php if ($err = errors('name')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
        </div>
    </div>
</form>
<?php
$drawerId    = 'acuDrawerFaculty';
$drawerTitle = 'Add faculty';
$drawerSub   = 'Faculties group departments together';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerFaculty')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuFacultyForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Add faculty</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php /* ------------------------------------------------- Edit faculty modals */ ?>
<?php foreach ($rows as $row): ?>
    <?php
    $rowId = (int) $row['id'];

    ob_start(); ?>
    <div class="space-y-4">
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="facCode<?= $rowId ?>">Code</label>
            <input id="facCode<?= $rowId ?>" name="code" form="facForm<?= $rowId ?>" required
                   value="<?= e((string) $row['code']) ?>" class="<?= $inputCls ?>">
        </div>
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="facName<?= $rowId ?>">Faculty name</label>
            <input id="facName<?= $rowId ?>" name="name" form="facForm<?= $rowId ?>" required
                   value="<?= e((string) $row['name']) ?>" class="<?= $inputCls ?>">
        </div>
    </div>
    <?php $modalBody = ob_get_clean();

    ob_start(); ?>
    <div class="flex items-center justify-end gap-2">
        <button type="button" onclick="acuCloseModal('facEdit<?= $rowId ?>')"
                class="cursor-pointer rounded-xl border border-line px-4 py-2 text-[12.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">Cancel</button>
        <button type="submit" form="facForm<?= $rowId ?>"
                class="cursor-pointer rounded-xl bg-navy px-4 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">Save changes</button>
    </div>
    <?php $modalFooter = ob_get_clean();

    $modalId    = 'facEdit' . $rowId;
    $modalTitle = 'Edit faculty';
    $modalSub   = (string) $row['name'];
    include __DIR__ . '/../partials/modal.php';
    ?>
    <form id="facForm<?= $rowId ?>" method="post" action="/manage/faculties" class="hidden">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $rowId ?>">
    </form>
<?php endforeach; ?>

<?php if (errors('code') || errors('name')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerFaculty'); });
</script>
<?php endif; ?>
