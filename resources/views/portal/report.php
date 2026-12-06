<?php
$statusMap = [
    'draft' => 'bg-line-soft text-muted',
    'submitted' => 'bg-navy-light text-navy',
    'reviewed' => 'bg-warnc-bg text-warnc',
    'accepted' => 'bg-okc-bg text-okc-text',
];
?>
<div class="acu-fade grid gap-5 lg:grid-cols-2 max-[900px]:grid-cols-1">
    <div class="rounded-[20px] border border-line bg-white px-[30px] py-7 max-[900px]:px-5">
        <div class="text-[17px] font-extrabold">New report submission</div>
        <p class="mb-5 mt-1 text-[13.5px] text-muted">Give your report a clear title and submit it for review.</p>
        <form method="post" action="/portal/report">
            <?= csrf_field() ?>
            <div class="mb-[18px]">
                <label class="mb-1.5 block text-[13px] font-bold text-ink-2">Report title</label>
                <input name="title" required placeholder="e.g. SIWES report — XYZ Ltd" value="<?= e(old('title')) ?>"
                       class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
            </div>
            <div class="mb-5">
                <label class="mb-1.5 block text-[13px] font-bold text-ink-2">Summary of what you covered</label>
                <textarea name="summary" rows="4" placeholder="Optional notes for the reviewer"
                          class="w-full resize-y rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] leading-relaxed focus:border-navy"></textarea>
            </div>
            <button type="submit" class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3.5 text-[14.5px] font-extrabold text-white hover:bg-navy-dark">Submit report</button>
        </form>
    </div>

    <div class="rounded-[20px] border border-line bg-white p-6">
        <div class="text-[17px] font-extrabold">Your submissions</div>
        <p class="mb-4 mt-1 text-[13px] text-muted">Status of each report you have submitted.</p>
        <?php if (!empty($reports)): ?>
            <?php foreach ($reports as $report): ?>
                <div class="flex items-start gap-3 border-b border-line-soft py-3.5 last:border-0">
                    <div class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-navy"></div>
                    <div class="min-w-0 flex-1">
                        <div class="text-[14px] font-bold"><?= e($report['title'] ?: 'Untitled report') ?></div>
                        <div class="text-[12.5px] text-muted-2"><?= e($report['submitted_at'] ?: $report['created_at']) ?></div>
                        <?php if (!empty($report['review_note'])): ?>
                            <div class="mt-1 text-[12.5px] text-muted">Reviewer: <?= e($report['review_note']) ?></div>
                        <?php endif; ?>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1.5 text-[11.5px] font-extrabold <?= $statusMap[$report['status']] ?? 'bg-line-soft text-muted' ?>">
                        <?= e(ucfirst((string) $report['status'])) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="py-10 text-center text-[14px] text-muted-2">No reports submitted yet.</div>
        <?php endif; ?>
    </div>
</div>
