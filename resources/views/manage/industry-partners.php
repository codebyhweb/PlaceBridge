<?php
/** @var array $rows */
$rows = $rows ?? [];
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
?>
<div class="acu-fade">

    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php if (!empty($rows)): ?>
            <div class="divide-y divide-[#f1f3f8]">
                <?php foreach ($rows as $r): ?>
                    <div class="flex flex-wrap items-center gap-3 px-6 py-3.5">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-navy-light text-[11px] font-extrabold text-navy"><?= e(strtoupper(substr((string) $r['name'], 0, 2))) ?></div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[13px] font-bold"><?= e($r['name']) ?></div>
                            <div class="truncate text-[11.5px] text-muted-2">
                                <?= e($r['contact_person'] ?: 'No contact') ?>
                                <?php if (!empty($r['email'])): ?> · <?= e($r['email']) ?><?php endif; ?>
                                <?php if (!empty($r['city'])): ?> · <?= e($r['city']) ?><?php endif; ?>
                            </div>
                        </div>
                        <form method="post" action="/manage/industry-partners/<?= (int) $r['id'] ?>/delete" class="m-0" onsubmit="return confirm('Remove this partner?')">
                            <?= csrf_field() ?>
                            <button type="submit" class="cursor-pointer rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-[#b42318] hover:bg-[#fee4e2]">Remove</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="px-6 py-14 text-center text-[13.5px] text-muted-2">No partners yet. Students can still type their own organisations.</div>
        <?php endif; ?>
    </div>
</div>

<?php ob_start(); ?>
<form id="acuPartnerForm" method="post" action="/manage/industry-partners">
    <?= csrf_field() ?>
    <div class="mb-4"><label class="<?= $labelCls ?>">Organisation name</label><input name="name" required class="<?= $inputCls ?>"></div>
    <div class="mb-4"><label class="<?= $labelCls ?>">Contact person</label><input name="contact_person" class="<?= $inputCls ?>"></div>
    <div class="mb-4"><label class="<?= $labelCls ?>">Email</label><input name="email" type="email" class="<?= $inputCls ?>"></div>
    <div class="mb-4"><label class="<?= $labelCls ?>">Phone</label><input name="phone" class="<?= $inputCls ?>"></div>
    <div class="mb-4"><label class="<?= $labelCls ?>">City</label><input name="city" class="<?= $inputCls ?>"></div>
    <div class="mb-4"><label class="<?= $labelCls ?>">State</label><input name="state" class="<?= $inputCls ?>"></div>
    <div class="mb-4"><label class="<?= $labelCls ?>">Address</label><textarea name="address" rows="2" class="<?= $inputCls ?>"></textarea></div>
    <label class="inline-flex items-center gap-2 text-[12.5px]"><input type="checkbox" name="status" value="1" checked class="h-4 w-4 accent-[#1a3f9e]"> Active (students can choose it)</label>
</form>
<?php
$drawerId = 'acuDrawerPartner';
$drawerTitle = 'Add industry partner';
$drawerSub = 'Appears in the student letter list';
$drawerBody = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerPartner')" class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuPartnerForm" class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Save partner</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>
