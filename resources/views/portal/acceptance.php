<?php
/** @var array $rows @var array $letters @var \app\models\User $user */

use app\models\AcceptanceLetter;

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$errorCls = 'mt-1 text-[11.5px] font-semibold text-[#b42318]';
$has      = !empty($rows);
?>

<div class="acu-fade">
    <div class="mb-5 rounded-[20px] border <?= $has ? 'border-[#c7ebd8] bg-[#f2fdf7]' : 'border-[#fde3c7] bg-[#fffaf2]' ?> px-6 py-5">
        <div class="flex items-start gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl <?= $has ? 'bg-[#d6f5e4] text-[#0b7a4b]' : 'bg-[#fdeccf] text-[#a35a00]' ?>">
                <?php if ($has): ?>
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
                <?php else: ?>
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                <?php endif; ?>
            </div>
            <div class="min-w-0">
                <div class="text-[14px] font-extrabold <?= $has ? 'text-[#0b7a4b]' : 'text-[#a35a00]' ?>">
                    <?= $has ? 'Acceptance letter on file' : 'Acceptance letter required' ?>
                </div>
                <p class="mt-1 text-[12.5px] leading-relaxed text-ink-2">
                    <?php if ($has): ?>
                        You have uploaded your acceptance letter. The logbook, attendance, placement and other
                        practical sections are now unlocked.
                    <?php else: ?>
                        Once the organisation accepts you, upload the signed acceptance letter they issue.
                        Your <strong>logbook, attendance, placement, monitoring, report and defence</strong>
                        sections stay locked until it is uploaded.
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_360px]">
        <?php /* ---------------------------------------------------- Uploaded list */ ?>
        <div class="rounded-[20px] border border-line bg-white">
            <div class="border-b border-line-soft px-6 py-4">
                <div class="text-[15px] font-extrabold">Uploaded letters <span class="font-semibold text-muted-2">(<?= count($rows) ?>)</span></div>
                <p class="mt-0.5 text-[12px] text-muted">Only one letter needs to be on file</p>
            </div>

            <?php if ($has): ?>
                <div class="divide-y divide-[#f1f3f8]">
                    <?php foreach ($rows as $r): ?>
                        <div class="flex flex-wrap items-center gap-3 px-6 py-4">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-navy-light text-[10px] font-extrabold uppercase text-navy">
                                <?= e(strtoupper(pathinfo((string) $r['original_name'], PATHINFO_EXTENSION))) ?>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="truncate text-[13.5px] font-bold"><?= e($r['organisation_name']) ?></div>
                                <div class="truncate text-[11.5px] text-muted-2">
                                    <?= e($r['original_name']) ?> · <?= e(AcceptanceLetter::formatSize((int) $r['file_size'])) ?>
                                    · <?= e(date('j M Y', strtotime((string) $r['created_at']))) ?>
                                </div>
                            </div>
                            <?php if (($r['status'] ?? '') === 'approved'): ?>
                                <span class="shrink-0 rounded-full bg-[#e7f8ef] px-2.5 py-1 text-[11px] font-extrabold text-[#0b7a4b]">Approved</span>
                            <?php elseif (($r['status'] ?? '') === 'rejected'): ?>
                                <span class="shrink-0 rounded-full bg-[#fee4e2] px-2.5 py-1 text-[11px] font-extrabold text-[#b42318]">Rejected</span>
                            <?php else: ?>
                                <span class="shrink-0 rounded-full bg-[#f1f3f8] px-2.5 py-1 text-[11px] font-extrabold text-ink-2">Uploaded</span>
                            <?php endif; ?>
                            <div class="flex shrink-0 gap-1.5">
                                <?php if (($r['status'] ?? '') === 'approved'): ?>
                                    <a href="/portal/acceptance/<?= (int) $r['id'] ?>/download"
                                       class="rounded-lg bg-navy px-3 py-1.5 text-[12px] font-extrabold text-white no-underline hover:bg-navy-dark">Download</a>
                                <?php endif; ?>
                                <a href="/portal/acceptance/<?= (int) $r['id'] ?>/file" target="_blank"
                                   class="rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 no-underline hover:border-navy hover:text-navy">View</a>
                                <form method="post" action="/portal/acceptance/<?= (int) $r['id'] ?>/delete" class="m-0"
                                      onsubmit="return confirm('Delete this acceptance letter?')">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="cursor-pointer rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-[#b42318] hover:border-[#f6c4bf] hover:bg-[#fee4e2]">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="px-6 py-14 text-center">
                    <div class="text-[13.5px] font-bold text-ink-2">Nothing uploaded yet</div>
                    <p class="mx-auto mt-1 max-w-[320px] text-[12.5px] text-muted">
                        Use the form to upload the acceptance letter you received from the organisation.
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <?php /* --------------------------------------------------------- Upload form */ ?>
        <div class="rounded-[20px] border border-line bg-white">
            <div class="border-b border-line-soft px-6 py-4">
                <div class="text-[15px] font-extrabold">Upload letter</div>
                <p class="mt-0.5 text-[12px] text-muted">PDF, JPG or PNG · max 5 MB</p>
            </div>
            <form method="post" action="/portal/acceptance" enctype="multipart/form-data" class="px-6 py-5">
                <?= csrf_field() ?>

                <div class="mb-4">
                    <label class="<?= $labelCls ?>">Organisation</label>
                    <?php if (!empty($letters)): ?>
                        <select name="organisation_name" required class="<?= $inputCls ?>">
                            <option value="">Select the organisation</option>
                            <?php foreach ($letters as $l): ?>
                                <option value="<?= e($l['organisation_name']) ?>" <?= old('organisation_name') === $l['organisation_name'] ? 'selected' : '' ?>>
                                    <?= e($l['organisation_name']) ?>
                                </option>
                            <?php endforeach; ?>
                            <option value="__other">Other (type below)</option>
                        </select>
                    <?php else: ?>
                        <input name="organisation_name" required value="<?= e(old('organisation_name')) ?>"
                               placeholder="e.g. Techpoint Nigeria Ltd" class="<?= $inputCls ?>">
                    <?php endif; ?>
                    <?php if ($err = errors('organisation_name')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
                </div>

                <?php if (!empty($approved ?? [])): ?>
                    <div class="mb-4 rounded-xl border border-[#c7ebd8] bg-[#f2fdf7] px-4 py-3">
                        <div class="text-[12px] font-extrabold text-[#0b7a4b]">Download your acceptance letter</div>
                        <p class="mt-0.5 text-[11.5px] leading-relaxed text-ink-2">
                            The industry's letter has been verified. Download it to keep for your records.
                        </p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <?php foreach ($approved as $a): ?>
                                <a href="/portal/acceptance/<?= (int) $a['id'] ?>/download"
                                   class="rounded-lg bg-navy px-3 py-1.5 text-[12px] font-extrabold text-white no-underline hover:bg-navy-dark">
                                    ↓ <?= e($a['organisation_name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($letters)): ?>
                    <div class="mb-4">
                        <label class="<?= $labelCls ?>">Or type a new organisation</label>
                        <input name="organisation_other" value="<?= e(old('organisation_other')) ?>"
                               placeholder="Only if not in the list" class="<?= $inputCls ?>">
                    </div>
                <?php endif; ?>

                <div class="mb-4">
                    <label class="<?= $labelCls ?>">Letter date <span class="font-semibold text-muted-2">(optional)</span></label>
                    <input type="date" name="letter_date" value="<?= e(old('letter_date')) ?>" class="<?= $inputCls ?>">
                </div>

                <div class="mb-4">
                    <label class="<?= $labelCls ?>">Scan of the letter</label>
                    <input type="file" name="document" required accept=".pdf,.jpg,.jpeg,.png"
                           class="w-full cursor-pointer rounded-xl border border-dashed border-line-2 bg-canvas-3 px-3.5 py-3 text-[12.5px] file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-navy file:px-3 file:py-1.5 file:text-[12px] file:font-bold file:text-white">
                    <?php if ($err = errors('document')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
                </div>

                <button type="submit"
                        class="w-full cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">
                    Upload acceptance letter
                </button>
            </form>
        </div>
    </div>
</div>
