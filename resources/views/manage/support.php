<?php
/** @var array $rows @var array $pager @var array $latest @var array $replyCounts */
$statusClass = [
    'open' => 'bg-warnc-bg text-warnc',
    'escalated' => 'bg-navy-light text-navy',
    'resolved' => 'bg-okc-bg text-okc-text',
];
?>
<div class="acu-fade overflow-hidden rounded-[20px] border border-line bg-white">
    <?php
    $filterAction = '/manage/support';
    $filterSearch = $search ?? '';
    $filterPlaceholder = 'Student, category or message';
    $filterSelects = [
        ['name' => 'status', 'label' => 'Status', 'value' => $status ?? '',
         'options' => ['' => 'All statuses', 'open' => 'Open', 'escalated' => 'Escalated', 'resolved' => 'Resolved']],
        ['name' => 'priority', 'label' => 'Priority', 'value' => $priority ?? '',
         'options' => ['' => 'All priorities', 'urgent' => 'Urgent', 'normal' => 'Normal']],
    ];
    include __DIR__ . '/../partials/table-filters.php';
    ?>
    <div class="overflow-x-auto">
        <table class="w-full border-collapse text-[14px]">
            <thead>
                <tr>
                    <?php foreach (['Student', 'Category', 'Last message', 'Raised', 'Priority', 'Status', ''] as $h): ?>
                        <th class="border-b border-line px-[18px] py-3.5 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2"><?= $h ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $row):
                    $tid = (int) $row['id'];
                    $last = $latest[$tid] ?? null;
                    $replies = (int) ($replyCounts[$tid] ?? 0);
                    $fromOffice = ($last['author_type'] ?? '') === 'admin';
                    $needsReply = !$fromOffice && $row['status'] !== 'resolved';
                ?>
                    <tr class="hover:bg-canvas-3">
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <b class="text-[14px]"><?= e(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')) ?: 'Unknown') ?></b><br>
                            <span class="text-[12.5px] text-muted-2"><?= e($row['username'] ?? '') ?></span>
                        </td>
                        <td class="border-b border-line-soft px-[18px] py-4 text-[13px] font-bold">
                            <?= e($row['category']) ?>
                            <?php if ((int) $row['confidential'] === 1): ?>
                                <span class="ml-1 rounded-full bg-navy-light px-2 py-0.5 text-[10.5px] font-extrabold text-navy">confidential</span>
                            <?php endif; ?>
                        </td>
                        <td class="max-w-[320px] border-b border-line-soft px-[18px] py-4 text-[13px] text-muted">
                            <?php if ($last && !empty($last['body'])): ?>
                                <span class="font-bold text-ink-3"><?= $fromOffice ? 'Office' : 'Student' ?>:</span>
                                <?= e(mb_strimwidth((string) $last['body'], 0, 110, '…')) ?>
                            <?php elseif ($last): ?>
                                <span class="italic">Attachment sent</span>
                            <?php else: ?>
                                <span class="italic">No messages</span>
                            <?php endif; ?>
                            <div class="mt-0.5 text-[11.5px] text-muted-2"><?= $replies ?> in conversation</div>
                        </td>
                        <td class="border-b border-line-soft px-[18px] py-4 text-[12.5px] text-muted"><?= e(substr((string) $row['created_at'], 0, 16)) ?></td>
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $row['priority'] === 'urgent' ? 'bg-dangc-bg text-dangc' : 'bg-line-soft text-muted' ?>">
                                <?= e(ucfirst((string) $row['priority'])) ?>
                            </span>
                        </td>
                        <td class="border-b border-line-soft px-[18px] py-4">
                            <span class="rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $statusClass[$row['status']] ?? 'bg-line-soft text-muted' ?>">
                                <?= e(ucfirst((string) $row['status'])) ?>
                            </span>
                            <?php if ($needsReply): ?>
                                <div class="mt-1 text-[10.5px] font-extrabold uppercase tracking-wide text-warnc">needs reply</div>
                            <?php endif; ?>
                        </td>
                        <td class="border-b border-line-soft px-[18px] py-4 text-right">
                            <a href="/manage/support/<?= e($row['uuid']) ?>"
                               class="inline-block rounded-lg bg-navy px-3.5 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">Open</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr><td colspan="7" class="px-[18px] py-14 text-center text-[14px] text-muted-2">No support tickets raised.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php include __DIR__ . '/../partials/pagination.php'; ?>
</div>
