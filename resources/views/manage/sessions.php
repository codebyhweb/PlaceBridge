<?php
/** @var array $rows @var string $current */
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
?>
<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $filterAction = '/manage/sessions';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Session name, e.g. 2025/2026';
    $filterSelects = [[
        'name' => 'status', 'label' => 'Status', 'value' => $status ?? '',
        'options' => ['' => 'All statuses', 'active' => 'Active', 'closed' => 'Closed', 'archived' => 'Archived'],
    ]];
    include __DIR__ . '/../partials/table-filters.php';
    ?>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] border-collapse text-left">
            <thead>
                <tr class="border-b border-line-soft text-[11px] uppercase tracking-wide text-muted-2">
                    <th class="px-6 py-3 font-extrabold">Session</th>
                    <th class="px-4 py-3 font-extrabold">Runs</th>
                    <th class="px-4 py-3 font-extrabold">Student records</th>
                    <th class="px-6 py-3 text-right font-extrabold">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <?php $isCurrent = !empty($row['is_current']); ?>
                    <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3">
                        <td class="px-6 py-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[13.5px] font-extrabold"><?= e($row['name']) ?></span>
                                <?php if ($isCurrent): ?>
                                    <span class="rounded-full bg-okc-bg px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-okc-text">Current</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-4 py-3.5 text-[12.5px] text-muted">
                            <?= e($row['starts_on'] ?? '—') ?><?php if (!empty($row['starts_on'])): ?> → <?= e($row['ends_on'] ?? '—') ?><?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-[12.5px] font-bold"><?= (int) ($row['students'] ?? 0) ?></td>
                        <td class="px-6 py-3.5">
                            <div class="flex justify-end">
                                <?php if (!$isCurrent && !empty($row['id'])): ?>
                                    <form method="post" action="/manage/sessions/<?= (int) $row['id'] ?>/current" class="m-0">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="cursor-pointer rounded-lg border border-line bg-white px-3 py-1.5 text-[12px] font-bold text-ink-2 hover:border-navy hover:text-navy">
                                            Set as current
                                        </button>
                                    </form>
                                <?php elseif ($isCurrent): ?>
                                    <span class="text-[12px] font-semibold text-muted-2">Active</span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="4" class="px-6 py-14 text-center text-[13.5px] text-muted-2">No sessions yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../partials/pagination.php'; ?>
</div>

<?php /* ---------------------------------------------------- Add session drawer */ ?>
<?php ob_start(); ?>
<form id="acuSessionForm" method="post" action="/manage/sessions">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>" for="acuSessionName">Session</label>
        <input id="acuSessionName" name="name" required value="<?= e(old('name')) ?>" placeholder="2027/2028" class="<?= $inputCls ?>">
        <p class="mt-1 text-[11.5px] text-muted-2">Format: YYYY/YYYY. Runs September to August.</p>
        <?php if ($err = errors('name')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <label class="flex cursor-pointer items-center gap-2 text-[13px] font-bold text-ink-2">
        <input type="checkbox" name="is_current" value="1" class="h-4 w-4 accent-navy">
        Make this the current session
    </label>
    <p class="mt-1 pl-6 text-[11.5px] text-muted-2">New students default to the current session.</p>
</form>
<?php
$drawerId    = 'acuDrawerSession';
$drawerTitle = 'Add academic session';
$drawerSub   = 'Students are recorded per session';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerSession')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuSessionForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Add session</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php if (errors('name')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerSession'); });
</script>
<?php endif; ?>
