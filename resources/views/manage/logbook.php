<?php
/** @var array $logs @var array $students @var string $statusFilter @var array $placements */
$logs = $logs ?? [];
$students = $students ?? [];
$placements = $placements ?? [];
$statusFilter = $statusFilter ?? '';
$programme = $programme ?? '';
$programmes = $programmes ?? [];
$programmeName = '';
foreach ($programmes as $p) {
    if ($p['code'] === $programme) {
        $programmeName = $p['name'];
        break;
    }
}
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';

$filters = ['' => 'All', 'pending' => 'Awaiting review', 'approved' => 'Approved'];
?>
<div class="acu-fade">
    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php /* ------------------------------------------------------- toolbar */ ?>
        <div class="border-b border-line p-4">
            <form method="get" action="/manage/logbook" class="flex flex-wrap items-end gap-3">
                <div class="min-w-[240px] flex-[2_1_240px]">
                    <label class="<?= $labelCls ?>" for="lb_q">Search</label>
                    <div class="relative">
                        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2" width="14" height="14"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                            <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                        </svg>
                        <input id="lb_q" type="search" name="q" value="<?= e($search) ?>" placeholder="Name, matric or entry text…"
                               class="w-full rounded-xl border border-line bg-white py-2 pl-9 pr-3 text-[12.5px] focus:border-navy">
                    </div>
                </div>

                <div class="min-w-[150px]">
                    <label class="<?= $labelCls ?>" for="lb_status">Status</label>
                    <select id="lb_status" name="status" onchange="this.form.submit()"
                            class="w-full cursor-pointer rounded-xl border border-line bg-white px-3 py-2 text-[12.5px] font-bold text-ink-2 hover:border-navy">
                        <?php foreach ($filters as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= $statusFilter === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="min-w-[180px]">
                    <label class="<?= $labelCls ?>" for="lb_programme">Programme</label>
                    <select id="lb_programme" name="programme" onchange="this.form.submit()"
                            class="w-full cursor-pointer rounded-xl border border-line bg-white px-3 py-2 text-[12.5px] font-bold text-ink-2 hover:border-navy">
                        <option value="" <?= $programme === '' ? 'selected' : '' ?>>All programmes</option>
                        <?php foreach ($programmes as $p): ?>
                            <option value="<?= e($p['code']) ?>" <?= $p['code'] === $programme ? 'selected' : '' ?>><?= e($p['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="cursor-pointer rounded-xl bg-navy px-4 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">
                    Search
                </button>
                <?php if ($search !== '' || $statusFilter !== '' || $programme !== ''): ?>
                    <a href="/manage/logbook" class="rounded-xl border border-line px-4 py-2 text-[12.5px] font-extrabold text-ink-2 no-underline hover:border-navy hover:text-navy">
                        Clear
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-[14px]">
                <thead>
                    <tr>
                        <?php foreach (['Student', 'Programme', 'Week', 'Entry', 'Signed page', 'Status', 'Review'] as $h): ?>
                            <th class="border-b border-line bg-canvas-3 px-[18px] py-3 text-left text-[11.5px] font-extrabold uppercase tracking-[0.07em] text-muted-2"><?= $h ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (!empty($logs)): ?>
                    <?php foreach ($logs as $log): ?>
                        <tr class="hover:bg-canvas-3">
                            <td class="border-b border-line-soft px-[18px] py-3.5 text-[13px]"><b><?= e(trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''))) ?></b><br><span class="text-[12px] text-muted-2"><?= e($log['username'] ?? '') ?></span></td>
                            <td class="border-b border-line-soft px-[18px] py-3.5 text-[12.5px]"><span class="rounded-full bg-canvas-2 px-2.5 py-1 text-[11px] font-bold text-ink-2"><?= e(str_replace('_', ' ', (string) ($log['programme'] ?? 'SIWES'))) ?></span></td>
                            <td class="border-b border-line-soft px-[18px] py-3.5 text-[13px]">W<?= (int) $log['week_no'] ?><br><span class="text-[12px] text-muted-2"><?= e($log['period'] ?: '') ?></span></td>
                            <td class="max-w-[260px] border-b border-line-soft px-[18px] py-3.5 text-[13px] text-muted"><?= e(\app\services\RichText::excerpt($log['content'], 120)) ?></td>
                            <td class="border-b border-line-soft px-[18px] py-3.5 text-[12.5px]">
                                <?php if (!empty($log['attachment_path'])): ?>
                                    <a href="/manage/logbook/<?= (int) $log['id'] ?>/scan" target="_blank" class="font-bold text-navy no-underline hover:underline">View scan</a>
                                <?php else: ?>
                                    <span class="text-muted-2">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="border-b border-line-soft px-[18px] py-3.5"><span class="rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $log['status'] === 'approved' ? 'bg-okc-bg text-okc-text' : 'bg-warnc-bg text-warnc' ?>"><?= e(ucfirst((string) $log['status'])) ?></span></td>
                            <td class="border-b border-line-soft px-[18px] py-3.5">
                                <button type="button" data-modal-open="lbReview<?= (int) $log['id'] ?>" aria-label="Review entry"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line text-muted-2 transition-colors hover:border-navy hover:bg-canvas-2 hover:text-navy">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="2.6"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="px-[18px] py-12 text-center text-[13.5px] text-muted-2">No logbook entries match these filters.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php /* ------------------------------------------------ footer: page size, count, pager */ ?>
        <?php
        $pager = $pager ?? ['total' => count($logs), 'from' => 1, 'to' => count($logs), 'page' => 1, 'pages' => 1, 'has_prev' => false, 'has_next' => false, 'page_param' => 'page'];
        $perPage = $perPage ?? 10;
        $pageUrl = function (int $p) use ($search, $statusFilter, $programme, $perPage): string {
            $qs = array_filter([
                'status' => $statusFilter,
                'programme' => $programme,
                'q' => $search,
                'per_page' => $perPage === 10 ? '' : (string) $perPage,
            ], fn ($v) => $v !== '' && $v !== null);
            $qs['page'] = $p;
            return '/manage/logbook?' . http_build_query($qs);
        };
        ?>
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-3">
            <div class="flex items-center gap-2 text-[12.5px] text-muted">
                <span>Show</span>
                <select onchange="location.href=this.value"
                        class="cursor-pointer rounded-lg border border-line bg-white px-2 py-1.5 text-[12.5px] font-bold text-ink-2 hover:border-navy">
                    <?php foreach ([10, 25, 50, 100] as $n): ?>
                        <option value="<?= e($pageUrl(1) . '&per_page=' . $n) ?>" <?= $perPage === $n ? 'selected' : '' ?>><?= $n ?></option>
                    <?php endforeach; ?>
                </select>
                <span>per page</span>
            </div>
            <?php // Shared pager: page_url() keeps status/programme/q/per_page in every link. ?>
            <?php $pagerTight = true; include __DIR__ . '/../partials/pagination.php'; ?>
        </div>
    </div>

    <?php /* --------------------------------------------- review modals (one per row) */ ?>
    <?php foreach ($logs as $log): ?>
        <?php
        $lid = (int) $log['id'];
        $who = trim(($log['first_name'] ?? '') . ' ' . ($log['last_name'] ?? ''));
        $isApproved = $log['status'] === 'approved';

        ob_start(); ?>
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-3 text-[12.5px]">
                <div><div class="text-[11px] font-extrabold uppercase tracking-[0.06em] text-muted-2">Student</div>
                    <div class="mt-0.5 font-bold"><?= e($who ?: '—') ?></div>
                    <div class="text-[12px] text-muted-2"><?= e($log['username'] ?? '') ?></div></div>
                <div><div class="text-[11px] font-extrabold uppercase tracking-[0.06em] text-muted-2">Week</div>
                    <div class="mt-0.5 font-bold">W<?= (int) $log['week_no'] ?></div>
                    <div class="text-[12px] text-muted-2"><?= e($log['period'] ?: '') ?></div></div>
                <div><div class="text-[11px] font-extrabold uppercase tracking-[0.06em] text-muted-2">Programme</div>
                    <div class="mt-0.5 font-bold"><?= e(str_replace('_', ' ', (string) ($log['programme'] ?? 'SIWES'))) ?></div></div>
                <div><div class="text-[11px] font-extrabold uppercase tracking-[0.06em] text-muted-2">Status</div>
                    <div class="mt-0.5"><span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $isApproved ? 'bg-okc-bg text-okc-text' : 'bg-warnc-bg text-warnc' ?>"><?= e(ucfirst((string) $log['status'])) ?></span></div></div>
            </div>

            <div>
                <div class="mb-1 text-[11px] font-extrabold uppercase tracking-[0.06em] text-muted-2">Entry</div>
                <div class="max-h-[220px] overflow-y-auto rounded-xl border border-line bg-canvas-3 px-3.5 py-3 text-[13px] leading-relaxed text-ink-2">
                    <?= nl2br(e((string) ($log['content'] ?? ''))) ?: '<span class="text-muted-2">No text.</span>' ?>
                </div>
            </div>

            <?php if (!empty($log['attachment_path'])): ?>
                <a href="/manage/logbook/<?= $lid ?>/scan" target="_blank"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-line px-3 py-2 text-[12.5px] font-extrabold text-navy no-underline hover:bg-canvas-2">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/><path d="M14 3v5h5"/>
                    </svg>
                    Open signed page
                </a>
            <?php endif; ?>

            <div>
                <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2" for="lbCmt<?= $lid ?>">Comment to student (optional)</label>
                <textarea id="lbCmt<?= $lid ?>" name="comment" rows="3" form="lbForm<?= $lid ?>"
                          class="w-full rounded-xl border border-line bg-white px-3.5 py-2.5 text-[13px] focus:border-navy focus:outline-none<?= $isApproved ? '' : '' ?>"
                          placeholder="Only needed if you are returning the entry."><?= e((string) ($log['supervisor_comment'] ?? '')) ?></textarea>
            </div>
        </div>
        <?php $modalBody = ob_get_clean();

        ob_start(); ?>
        <div class="flex items-center justify-end gap-2">
            <button type="button" onclick="acuCloseModal('lbReview<?= $lid ?>')"
                    class="cursor-pointer rounded-xl border border-line px-4 py-2 text-[12.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">Cancel</button>
            <button type="submit" name="decision" value="<?= $isApproved ? 'return' : 'approve' ?>" form="lbForm<?= $lid ?>"
                    class="cursor-pointer rounded-xl px-4 py-2 text-[12.5px] font-extrabold text-white <?= $isApproved ? 'bg-[#b42318] hover:brightness-110' : 'bg-[#0b7a4b] hover:brightness-110' ?>">
                <?= $isApproved ? 'Return for correction' : 'Approve entry' ?>
            </button>
        </div>
        <?php $modalFooter = ob_get_clean();

        $modalId    = 'lbReview' . $lid;
        $modalTitle = 'Review logbook entry';
        $modalSub   = $who . ' · W' . (int) $log['week_no'];
        include __DIR__ . '/../partials/modal.php';
        ?>
        <form id="lbForm<?= $lid ?>" method="post" action="/manage/logbook/<?= $lid ?>" class="hidden">
            <?= csrf_field() ?>
            <input type="hidden" name="return_to" value="<?= e($_SERVER['REQUEST_URI'] ?? '/manage/logbook') ?>">
        </form>
    <?php endforeach; ?>
</div>
