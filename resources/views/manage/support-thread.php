<?php
/** @var \app\models\SupportTicket $ticket @var ?\app\models\User $student @var array $messages */
use app\services\SupportAttachment;

$statusClass = [
    'open' => 'bg-warnc-bg text-warnc',
    'resolved' => 'bg-okc-bg text-okc-text',
    'escalated' => 'bg-navy-light text-navy',
];
?>
<div class="acu-fade">
    <a href="/manage/support" class="mb-4 inline-flex items-center gap-1.5 text-[13px] font-bold text-muted-2 hover:text-navy">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
        All tickets
    </a>

    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php /* ------------------------------------------------ header */ ?>
        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-line px-6 py-5">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[17px] font-extrabold"><?= e($ticket->category ?: 'Issue') ?></span>
                    <span class="font-mono text-[12px] text-muted-2">#<?= (int) $ticket->id ?></span>
                    <?php if ((int) $ticket->confidential === 1): ?>
                        <span class="rounded-full bg-navy-light px-2 py-0.5 text-[10.5px] font-extrabold text-navy">confidential</span>
                    <?php endif; ?>
                    <?php if ($ticket->priority === 'urgent'): ?>
                        <span class="rounded-full bg-dangc-bg px-2 py-0.5 text-[10.5px] font-extrabold text-dangc">urgent</span>
                    <?php endif; ?>
                </div>
                <p class="mt-1.5 text-[13px] text-ink-2">
                    <b><?= e($student?->fullName() ?: 'Unknown student') ?></b>
                    <?php if ($student): ?>
                        <span class="text-muted-2"> · <?= e($student->username) ?> · <?= e($student->email) ?></span>
                    <?php endif; ?>
                </p>
                <p class="mt-0.5 text-[12px] text-muted-2">Opened <?= e(substr((string) $ticket->created_at, 0, 16)) ?></p>
            </div>

            <form method="post" action="/manage/support/<?= e($ticket->uuid) ?>" class="flex items-center gap-2">
                <?= csrf_field() ?>
                <select name="status" class="w-auto rounded-lg border border-line-2 bg-canvas-3 px-2.5 py-2 text-[12.5px] font-bold focus:border-navy">
                    <?php foreach (\app\models\SupportTicket::statuses() as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $ticket->status === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="cursor-pointer rounded-lg border border-line bg-white px-3 py-2 text-[12.5px] font-bold text-ink-2 hover:border-[#c7d0e4]">Update status</button>
            </form>
        </div>

        <?php /* ------------------------------------------------ transcript */ ?>
        <div class="max-h-[560px] space-y-4 overflow-y-auto bg-canvas-3 px-6 py-6">
            <?php foreach ($messages as $m): ?>
                <?php $fromOffice = !empty($m['is_office']); ?>
                <div class="flex gap-2.5 <?= $fromOffice ? 'flex-row-reverse' : '' ?>">
                    <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[11px] font-extrabold <?= $fromOffice ? 'bg-navy text-white' : 'bg-white text-navy ring-1 ring-line' ?>">
                        <?= $fromOffice ? 'SI' : e(mb_substr((string) ($m['author_name'] ?? 'S'), 0, 1)) ?>
                    </div>
                    <div class="min-w-0 max-w-[calc(100%-2.5rem)]">
                        <div class="mb-1 flex items-center gap-2 text-[11.5px] text-muted-2 <?= $fromOffice ? 'justify-end' : '' ?>">
                            <span class="font-bold text-ink-2"><?= $fromOffice ? e($m['author_name'] ?: 'SIWES office') : e($m['author_name'] ?: 'Student') ?></span>
                            <span>·</span>
                            <span><?= e(substr((string) $m['created_at'], 0, 16)) ?></span>
                        </div>
                        <div class="rounded-2xl px-4 py-3 text-[13.5px] leading-relaxed <?= $fromOffice ? 'bg-navy text-white' : 'border border-line bg-white text-ink' ?>">
                            <?php if (!empty($m['body'])): ?>
                                <p class="whitespace-pre-line"><?= e($m['body']) ?></p>
                            <?php endif; ?>

                            <?php if (!empty($m['attachment_path'])): ?>
                                <a href="/manage/support/attachment/<?= (int) $m['id'] ?>" target="_blank" rel="noopener"
                                   class="mt-2 flex items-center gap-2.5 rounded-xl px-3 py-2.5 transition <?= $fromOffice ? 'bg-white/15 hover:bg-white/25' : 'bg-canvas-3 hover:bg-canvas-2' ?>">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg <?= $fromOffice ? 'bg-white/20 text-white' : 'bg-white text-navy ring-1 ring-line' ?>">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/></svg>
                                    </span>
                                    <span class="min-w-0">
                                        <span class="block truncate text-[13px] font-bold"><?= e($m['attachment_name'] ?: 'Attachment') ?></span>
                                        <span class="block text-[11.5px] <?= $fromOffice ? 'text-white/70' : 'text-muted-2' ?>">
                                            <?= e(SupportAttachment::humanSize((int) $m['attachment_size'])) ?>
                                            · <?= SupportAttachment::isPreviewable($m['attachment_mime']) ? 'Open' : 'Download' ?>
                                        </span>
                                    </span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php /* ------------------------------------------------ composer */ ?>
        <div class="border-t border-line px-6 py-5">
            <form method="post" action="/manage/support/<?= e($ticket->uuid) ?>/reply" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Reply to <?= e($student?->firstName ?? 'the student') ?></label>
                <textarea name="message" rows="4" placeholder="Write your reply — the student sees it in their portal…"
                          class="mb-1 w-full resize-y rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14px] leading-relaxed focus:border-navy"><?= e(old('message')) ?></textarea>
                <?php if ($err = errors('message')): ?><p class="mb-2 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>

                <div class="mb-3 mt-2">
                    <?php $supportFieldId = 'supportAdminFile'; include __DIR__ . '/../partials/support-attachment-field.php'; ?>
                    <?php if ($err = errors('attachment')): ?><p class="mt-1 text-[11.5px] font-semibold text-[#b42318]"><?= e($err) ?></p><?php endif; ?>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex cursor-pointer items-center gap-2 text-[12.5px] font-bold text-ink-2">
                        <input type="checkbox" name="resolve" value="1" class="h-4 w-4 rounded border-line-2 text-navy">
                        Resolve this ticket after replying
                    </label>
                    <button type="submit" class="cursor-pointer rounded-xl bg-navy px-6 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Send reply</button>
                </div>
            </form>
        </div>
    </div>
</div>
