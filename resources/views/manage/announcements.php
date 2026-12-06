<?php
/** @var array $rows @var array $pager */
use app\models\Announcement;

$statusClass = [
    Announcement::STATUS_PUBLISHED => 'bg-okc-bg text-okc-text',
    Announcement::STATUS_DRAFT => 'bg-line-soft text-muted',
    Announcement::STATUS_ARCHIVED => 'bg-warnc-bg text-warnc',
];
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';

$openDrawer = (bool) errors('title');
?>
<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $audienceOpts = ['' => 'All audiences'];
    foreach (Announcement::audiences() as $k => $lbl) { $audienceOpts[$k] = $lbl; }
    $statusOpts = ['' => 'All statuses'];
    foreach (Announcement::statuses() as $k => $lbl) { $statusOpts[$k] = $lbl; }
    $filterAction = '/manage/announcements';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Title or body text';
    $filterSelects = [
        ['name' => 'audience', 'label' => 'Audience', 'value' => $audience ?? '', 'options' => $audienceOpts],
        ['name' => 'status', 'label' => 'Status', 'value' => $status ?? '', 'options' => $statusOpts],
    ];
    include __DIR__ . '/../partials/table-filters.php';
    ?>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[820px] border-collapse text-left">
            <thead>
                <tr class="border-b border-line-soft text-[11px] uppercase tracking-wide text-muted-2">
                    <th class="px-6 py-3 font-extrabold">Announcement</th>
                    <th class="px-4 py-3 font-extrabold">Audience</th>
                    <th class="px-4 py-3 font-extrabold">Priority</th>
                    <th class="px-4 py-3 font-extrabold">Status</th>
                    <th class="px-4 py-3 font-extrabold">Published</th>
                    <th class="px-6 py-3 text-right font-extrabold">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <tr class="border-b border-line-soft last:border-0 hover:bg-canvas-3 align-top">
                        <td class="px-6 py-3.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if ((int) $row['pinned'] === 1): ?>
                                    <span class="rounded-full bg-gold-soft px-2 py-0.5 text-[10px] font-extrabold uppercase text-gold-dark">Pinned</span>
                                <?php endif; ?>
                                <span class="text-[13.5px] font-bold"><?= e($row['title']) ?></span>
                            </div>
                            <?php if (!empty($row['body'])): ?>
                                <div class="mt-1 max-w-[520px] text-[12.5px] text-muted"><?= e(mb_strimwidth((string) $row['body'], 0, 140, 'â€¦')) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3.5 text-[12.5px] font-semibold text-muted"><?= e(Announcement::audiences()[$row['audience']] ?? $row['audience']) ?></td>
                        <td class="px-4 py-3.5">
                            <?php
                            $pc = match ($row['priority']) {
                                'urgent' => 'bg-dangc-bg text-dangc',
                                'important' => 'bg-warnc-bg text-warnc',
                                default => 'bg-canvas-2 text-muted',
                            };
                            ?>
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $pc ?>"><?= e(Announcement::priorities()[$row['priority']] ?? $row['priority']) ?></span>
                        </td>
                        <td class="px-4 py-3.5">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $statusClass[$row['status']] ?? 'bg-line-soft text-muted' ?>">
                                <?= e(Announcement::statuses()[$row['status']] ?? ucfirst((string) $row['status'])) ?>
                            </span>
                        </td>
                        <td class="px-4 py-3.5 text-[12.5px] text-muted">
                            <?= e($row['published_at'] ? date('j M Y', strtotime((string) $row['published_at'])) : 'â€”') ?>
                        </td>
                        <td class="px-6 py-3.5">
                            <div class="flex justify-end">
                                <form method="post" action="/manage/announcements/<?= (int) $row['id'] ?>/delete" class="m-0"
                                      onsubmit="return confirm('Delete this announcement?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" title="Delete" aria-label="Delete announcement"
                                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line text-[#b42318] hover:border-[#f6c4bf] hover:bg-[#fee4e2]">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 15H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="px-6 py-14 text-center text-[13.5px] text-muted-2">No announcements yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>

<?php /* ------------------------------------------------ New announcement drawer */ ?>
<?php ob_start(); ?>
<form id="acuAnnouncementForm" method="post" action="/manage/announcements">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>" for="ann-title">Title</label>
        <input id="ann-title" name="title" required value="<?= e(old('title')) ?>" placeholder="e.g. SIWES orientation holds 12 March"
               class="<?= $inputCls ?>">
        <?php if ($err = errors('title')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>" for="ann-body">Message</label>
        <textarea id="ann-body" name="body" rows="6" placeholder="Details, venue, time, what students must bringâ€¦"
                  class="<?= $inputCls ?>"><?= e(old('body')) ?></textarea>
    </div>
    <div class="mb-4 grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
        <div>
            <label class="<?= $labelCls ?>">Audience</label>
            <select name="audience" class="<?= $inputCls ?>">
                <?php foreach (Announcement::audiences() as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= (string) (old('audience') ?: 'students') === (string) $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="<?= $labelCls ?>">Priority</label>
            <select name="priority" class="<?= $inputCls ?>">
                <?php foreach (Announcement::priorities() as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= (string) (old('priority') ?: 'normal') === (string) $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="mb-4 grid grid-cols-2 gap-x-3 max-[600px]:grid-cols-1">
        <div>
            <label class="<?= $labelCls ?>">Status</label>
            <select name="status" class="<?= $inputCls ?>">
                <?php foreach (Announcement::statuses() as $k => $label): ?>
                    <option value="<?= e($k) ?>" <?= (string) (old('status') ?: Announcement::STATUS_PUBLISHED) === (string) $k ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="<?= $labelCls ?>">Expires</label>
            <input name="expires_at" type="date" value="<?= e(old('expires_at')) ?>" class="<?= $inputCls ?>">
        </div>
    </div>
    <label class="flex cursor-pointer items-center gap-2 text-[13px] font-bold text-ink-2">
        <input type="checkbox" name="pinned" value="1" class="h-4 w-4 accent-navy">
        Pin to the top
    </label>
</form>
<?php
$drawerId    = 'acuDrawerAnnouncement';
$drawerTitle = 'New announcement';
$drawerSub   = 'Published notices appear on the student portal';
$drawerWidth = 'max-w-[520px]';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerAnnouncement')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuAnnouncementForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Publish announcement</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php if ($openDrawer): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerAnnouncement'); });
</script>
<?php endif; ?>
