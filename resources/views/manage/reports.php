<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $opts = ['' => 'All statuses'];
    foreach (\app\models\Report::statuses() as $k => $lbl) { $opts[$k] = $lbl; }
    $filterAction = '/manage/reports';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Student or report title';
    $filterSelects = [['name' => 'status', 'label' => 'Status', 'value' => $status ?? '', 'options' => $opts]];
    include __DIR__ . '/../partials/table-filters.php';
    ?>
    <div class="overflow-x-auto">
    <table class="w-full border-collapse text-[14px]">
        <thead>
            <tr>
                <?php foreach (['Student', 'Report', 'Submitted', 'Status', 'Review'] as $h): ?>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2"><?= $h ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $row): ?>
                <tr class="hover:bg-canvas-3">
                    <td class="border-b border-line-soft px-[18px] py-4"><b class="text-[14px]"><?= e(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))) ?></b><br><span class="text-[12.5px] text-muted-2"><?= e($row['username'] ?? '') ?></span></td>
                    <td class="border-b border-line-soft px-[18px] py-4 text-[13.5px]"><?= e($row['title'] ?: 'Untitled report') ?></td>
                    <td class="border-b border-line-soft px-[18px] py-4 text-[12.5px] text-muted"><?= e($row['submitted_at'] ?: $row['created_at']) ?></td>
                    <td class="border-b border-line-soft px-[18px] py-4">
                        <span class="rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $row['status'] === 'accepted' ? 'bg-okc-bg text-okc-text' : ($row['status'] === 'submitted' ? 'bg-navy-light text-navy' : 'bg-warnc-bg text-warnc') ?>">
                            <?= e(ucfirst((string) $row['status'])) ?>
                        </span>
                    </td>
                    <td class="border-b border-line-soft px-[18px] py-4">
                        <form method="post" action="/manage/reports/<?= (int) $row['id'] ?>" class="flex flex-wrap items-center gap-2">
                            <?= csrf_field() ?>
                            <select name="status" class="w-auto rounded-lg border border-line-2 bg-canvas-3 px-2.5 py-1.5 text-[12.5px] focus:border-navy">
                                <?php foreach (\app\models\Report::statuses() as $key => $label): ?>
                                    <option value="<?= $key ?>" <?= $row['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input name="review_note" value="<?= e($row['review_note'] ?? '') ?>" placeholder="Note"
                                   class="min-w-[120px] flex-1 rounded-lg border border-line-2 bg-canvas-3 px-2.5 py-1.5 text-[12.5px] focus:border-navy">
                            <button type="submit" class="cursor-pointer rounded-lg border border-line bg-white px-3 py-1.5 text-[12.5px] font-bold text-ink-2 hover:border-[#c7d0e4]">Save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="5" class="px-[18px] py-14 text-center text-[14px] text-muted-2">No reports submitted yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
    <?php include __DIR__ . '/../partials/pagination.php'; ?>
</div>
