<div class="acu-fade">
    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php
        $filterAction = '/manage/clearances';
        $filterSearch = $search ?? '';
        $filterPlaceholder = 'Student, matric, email or department';
        $filterSelects = [[
            'name' => 'status', 'label' => 'Status', 'value' => $status ?? '',
            'options' => ['' => 'All statuses', 'submitted' => 'Submitted', 'approved' => 'Approved', 'rejected' => 'Rejected'],
        ]];
        include __DIR__ . '/../partials/table-filters.php';
        ?>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-[14px]">
            <thead>
                <tr>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2">Student</th>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2">Matric</th>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2">Department</th>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2">Session</th>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2">Status</th>
                    <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2">Decision</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row): ?>
                    <tr class="hover:bg-canvas-3">
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <div class="text-[14.5px] font-extrabold"><?= e(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: 'Unknown') ?></div>
                            <div class="text-[12.5px] text-muted-2"><?= e($row['email'] ?? '') ?></div>
                        </td>
                        <td class="border-b border-line-soft px-[18px] py-4 font-mono text-[13px]"><?= e($row['username'] ?? '—') ?></td>
                        <td class="border-b border-line-soft px-[18px] py-4 text-[13.5px] text-muted"><?= e($row['department'] ?? '—') ?></td>
                        <td class="border-b border-line-soft px-[18px] py-4 text-[13.5px]"><?= e($row['session'] ?? '—') ?></td>
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <span class="rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $row['status'] === 'approved' ? 'bg-okc-bg text-okc-text' : ($row['status'] === 'rejected' ? 'bg-dangc-bg text-dangc' : 'bg-warnc-bg text-warnc') ?>">
                                <?= e(ucfirst((string) $row['status'])) ?>
                            </span>
                        </td>
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <?php if ($row['status'] === 'submitted'): ?>
                                <div class="flex flex-wrap gap-2">
                                    <form method="post" action="/manage/clearances/<?= (int) $row['id'] ?>/decision" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="decision" value="approve">
                                        <button type="submit" class="cursor-pointer rounded-[9px] bg-okc-bg px-3.5 py-2 text-[12.5px] font-extrabold text-okc-text hover:bg-[#d3f0e1]">Approve</button>
                                    </form>
                                    <form method="post" action="/manage/clearances/<?= (int) $row['id'] ?>/decision" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="decision" value="reject">
                                        <button type="submit" class="cursor-pointer rounded-[9px] bg-dangc-bg px-3.5 py-2 text-[12.5px] font-extrabold text-dangc hover:bg-[#fbd5d1]">Reject</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="text-[13px] text-muted-2">Decided</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="6" class="px-[18px] py-14 text-center text-[14px] text-muted-2">No clearances found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        </div>
        <?php include __DIR__ . '/../partials/pagination.php'; ?>
    </div>
</div>
