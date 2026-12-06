<?php
/** @var array $complaints @var array $latest @var array $replyCounts */

$categories = ['Placement', 'Supervisor', 'Attendance', 'Payment', 'Report', 'Organisation', 'Other'];
$statusClass = [
    'open' => 'bg-warnc-bg text-warnc',
    'resolved' => 'bg-okc-bg text-okc-text',
    'escalated' => 'bg-navy-light text-navy',
];
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';

$openCount = 0;
foreach ($complaints as $c) {
    if (($c['status'] ?? '') !== 'resolved') {
        $openCount++;
    }
}

// Re-open the modal automatically when the create form failed validation.
$reopen = (bool) (errors('description') || errors('attachment'));
?>
<div class="acu-fade">
    <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
            <div class="text-[19px] font-extrabold">Your conversations</div>
            <p class="mt-1 text-[13.5px] text-muted">
                <?= $openCount > 0 ? $openCount . ' open · ' : '' ?>Replies from the SIWES office arrive here.
            </p>
        </div>
        <button type="button" data-modal-open="acuModalSupport"
                class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
            + Raise an issue
        </button>
    </div>

    <div class="grid gap-3">
        <?php if (!empty($complaints)): ?>
            <?php foreach ($complaints as $c):
                $tid = (int) $c['id'];
                $last = $latest[$tid] ?? null;
                $replies = (int) ($replyCounts[$tid] ?? 0);
                $needsYou = ($c['status'] ?? '') !== 'resolved' && ($last['author_type'] ?? '') === 'admin';
            ?>
                <a href="/portal/support/<?= e($c['uuid'] ?: $tid) ?>"
                   class="group flex flex-col rounded-[18px] border bg-white px-5 py-4 transition hover:border-[#c7d0e4] hover:shadow-[0_8px_24px_-14px_rgba(16,24,40,.4)] <?= $needsYou ? 'border-navy/35 ring-1 ring-navy/10' : 'border-line' ?>">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-[14.5px] font-extrabold"><?= e($c['category'] ?: 'Issue') ?></span>
                                <?php if ((int) ($c['confidential'] ?? 0) === 1): ?>
                                    <span class="rounded-full bg-navy-light px-2 py-0.5 text-[10.5px] font-extrabold text-navy">confidential</span>
                                <?php endif; ?>
                                <?php if (($c['priority'] ?? '') === 'urgent'): ?>
                                    <span class="rounded-full bg-dangc-bg px-2 py-0.5 text-[10.5px] font-extrabold text-dangc">urgent</span>
                                <?php endif; ?>
                            </div>
                            <p class="mt-0.5 font-mono text-[11px] text-muted-2">#<?= $tid ?></p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= $statusClass[$c['status']] ?? 'bg-line-soft text-muted' ?>">
                            <?= e(ucfirst((string) $c['status'])) ?>
                        </span>
                    </div>

                    <p class="mt-2 line-clamp-3 flex-1 text-[13px] leading-relaxed text-muted">
                        <?php if ($last && !empty($last['body'])): ?>
                            <?php if (($last['author_type'] ?? '') === 'admin'): ?>
                                <b class="font-bold text-ink-2">Office:</b>
                            <?php endif; ?>
                            <?= e(mb_strimwidth((string) $last['body'], 0, 140, '…')) ?>
                        <?php elseif ($last): ?>
                            <span class="italic">Attachment sent</span>
                        <?php else: ?>
                            <?= e(mb_strimwidth((string) $c['description'], 0, 140, '…')) ?>
                        <?php endif; ?>
                    </p>

                    <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 border-t border-line-soft pt-2.5 text-[11.5px] text-muted-2">
                        <span class="inline-flex items-center gap-1">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.9 8.9 0 0 1-4-.9L3 21l1.9-4.6a8.4 8.4 0 0 1-.9-3.9 8.4 8.4 0 0 1 8.4-8.4h.5A8.5 8.5 0 0 1 21 11.5Z"/></svg>
                            <?= $replies ?>
                        </span>
                        <span><?= e(substr((string) $c['created_at'], 0, 10)) ?></span>
                        <?php if ($needsYou): ?>
                            <span class="ml-auto rounded-full bg-navy px-2 py-0.5 text-[10px] font-extrabold text-white">new reply</span>
                        <?php else: ?>
                            <span class="ml-auto font-bold text-navy opacity-0 transition group-hover:opacity-100">Open →</span>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="rounded-[18px] border border-line bg-white py-16 text-center">
                <div class="text-[15px] font-bold text-ink-2">No conversations yet</div>
                <p class="mt-1 text-[13.5px] text-muted-2">Raise an issue and the SIWES office will reply here.</p>
                <button type="button" data-modal-open="acuModalSupport"
                        class="mt-4 cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                    Raise an issue
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php /* --------------------------------------------------------- create modal */ ?>
<?php ob_start(); ?>
<form id="acuSupportForm" method="post" action="/portal/support" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <label class="mb-2 block text-[12.5px] font-bold text-ink-2">What is it about?</label>
    <div class="mb-4 flex flex-wrap gap-1.5">
        <?php foreach ($categories as $i => $cat): ?>
            <label class="cursor-pointer">
                <input type="radio" name="category" value="<?= e($cat) ?>" class="peer sr-only" <?= $i === 0 ? 'checked' : '' ?>>
                <span class="inline-block rounded-full border border-line bg-canvas-2 px-3 py-1.5 text-[12.5px] font-bold text-ink-3 peer-checked:border-navy peer-checked:bg-navy peer-checked:text-white"><?= e($cat) ?></span>
            </label>
        <?php endforeach; ?>
    </div>

    <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Describe what happened</label>
    <textarea name="description" rows="5" required placeholder="Dates, people, what you've already tried…"
              class="<?= $inputCls ?> mb-1 resize-y leading-relaxed"><?= e(old('description')) ?></textarea>
    <?php if ($err = errors('description')): ?><p class="mb-2 mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>

    <div class="mb-4 mt-3">
        <?php $supportFieldId = 'supportNewFile'; include __DIR__ . '/../partials/support-attachment-field.php'; ?>
        <?php if ($err = errors('attachment')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
    </div>

    <div class="flex flex-wrap gap-2">
        <label class="cursor-pointer">
            <input type="checkbox" name="urgent" value="1" class="peer sr-only">
            <span class="inline-block rounded-full border border-line bg-canvas-2 px-3 py-1.5 text-[12.5px] font-bold text-ink-3 peer-checked:border-warnc peer-checked:bg-warnc-bg peer-checked:text-warnc">Mark urgent</span>
        </label>
        <label class="cursor-pointer">
            <input type="checkbox" name="confidential" value="1" class="peer sr-only">
            <span class="inline-block rounded-full border border-line bg-canvas-2 px-3 py-1.5 text-[12.5px] font-bold text-ink-3 peer-checked:border-navy peer-checked:bg-navy-light peer-checked:text-navy">Keep confidential</span>
        </label>
    </div>
</form>
<?php
$modalId    = 'acuModalSupport';
$modalTitle = 'Raise an issue';
$modalSub   = 'The SIWES office replies in this portal';
$modalBody  = (string) ob_get_clean();
$modalOpen  = $reopen;
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseModal('acuModalSupport')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuSupportForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Send to the office</button>
</div>
<?php
$modalFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/modal.php';
?>
