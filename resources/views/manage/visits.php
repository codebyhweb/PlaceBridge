<div class="acu-fade">

    <div class="grid gap-5">
        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="mb-3 text-[15px] font-extrabold">Visit history</div>
            <?php if (!empty($visits)): ?>
                <?php foreach (array_slice($visits, 0, 12) as $visit): ?>
                    <div class="flex items-center gap-3.5 border-b border-line-soft py-3 last:border-0">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gold-soft text-[13px] font-extrabold text-gold-dark">✓</div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[14px] font-bold"><?= e(trim(($visit['first_name'] ?? '') . ' ' . ($visit['last_name'] ?? ''))) ?></div>
                            <div class="truncate text-[12.5px] text-muted-2"><?= e($visit['company_name'] ?? '—') ?> · <?= e($visit['visit_date'] ?: '') ?></div>
                        </div>
                        <div class="shrink-0 text-[12.5px] font-bold text-muted"><?= (int) $visit['rating'] ?>/5</div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="py-8 text-center text-[13.5px] text-muted-2">No visits recorded yet.</div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php /* --------------------------------------------------- Record visit drawer */ ?>
<?php
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
ob_start();
?>
<form id="acuVisitForm" method="post" action="/manage/visits">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Placement</label>
        <select name="placement_id" required class="<?= $inputCls ?>">
            <option value="">Select an active placement</option>
            <?php foreach ($placements as $p): ?>
                <option value="<?= (int) $p['id'] ?>" <?= e(old('placement_id')) === (string) $p['id'] ? 'selected' : '' ?>>
                    <?= e(trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''))) ?> — <?= e($p['company_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($err = errors('placement_id')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4 grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
        <div>
            <label class="<?= $labelCls ?>">Visit date</label>
            <input name="visit_date" type="date" required value="<?= e(old('visit_date') ?: date('Y-m-d')) ?>" class="<?= $inputCls ?>">
        </div>
        <div>
            <label class="<?= $labelCls ?>">Rating (1–5)</label>
            <input name="rating" type="number" min="1" max="5" value="<?= e(old('rating') ?: '4') ?>" class="<?= $inputCls ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Findings</label>
        <textarea name="findings" rows="3" placeholder="What you observed on site" class="<?= $inputCls ?>"><?= e(old('findings')) ?></textarea>
    </div>
    <div class="mb-2">
        <label class="<?= $labelCls ?>">Recommendations</label>
        <textarea name="recommendations" rows="3" placeholder="Follow-up actions" class="<?= $inputCls ?>"><?= e(old('recommendations')) ?></textarea>
    </div>
</form>
<?php
$drawerId    = 'acuDrawerVisit';
$drawerTitle = 'Record a visit';
$drawerSub   = 'Log an in-person or virtual monitoring visit';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerVisit')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuVisitForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Save visit record</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php if (errors('placement_id')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerVisit'); });
</script>
<?php endif; ?>
