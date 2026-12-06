<?php
/** @var array $rows @var string $status @var string $mode */
$rows = $rows ?? [];
$status = $status ?? 'uploaded';
$mode = $mode ?? \app\services\AcceptancePolicy::mode();
$auto = $mode === \app\services\AcceptancePolicy::MODE_AUTO;
$tabs = ['uploaded' => 'Awaiting review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'];
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
?>
<div class="acu-fade">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <?php foreach ($tabs as $key => $label): ?>
            <a href="/manage/acceptance?status=<?= e($key) ?>"
               class="rounded-full border px-3.5 py-1.5 text-[12.5px] font-bold no-underline <?= $status === $key ? 'border-navy bg-navy text-white' : 'border-line bg-white text-ink-2 hover:border-navy hover:text-navy' ?>">
                <?= e($label) ?>
            </a>
        <?php endforeach; ?>
        <span class="ml-1 rounded-full px-3 py-1.5 text-[11.5px] font-bold <?= $auto ? 'bg-okc-bg text-okc-text' : 'bg-line-soft text-muted' ?>">
            <?= $auto ? 'Auto-approve is ON' : 'Manual verification' ?>
        </span>
    </div>

    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php if (!empty($rows)): ?>
            <div class="divide-y divide-[#f1f3f8]">
                <?php foreach ($rows as $r): ?>
                    <?php
                    $student = trim(($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
                    $fileExt = strtoupper(pathinfo((string) ($r['original_name'] ?? $r['file_path'] ?? ''), PATHINFO_EXTENSION));
                    $badge = $r['status'] === 'approved' ? 'bg-okc-bg text-okc-text'
                        : ($r['status'] === 'rejected' ? 'bg-[#fee4e2] text-[#b42318]' : 'bg-warnc-bg text-warnc');
                    ?>
                    <div class="flex flex-wrap items-center gap-3 px-6 py-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-navy-light text-[10px] font-extrabold uppercase text-navy">
                            <?= e($fileExt ?: '-') ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[13.5px] font-bold">
                                <?= e($r['organisation_name']) ?>
                                <span class="font-normal text-muted-2">&middot; <?= e($student ?: 'Unknown student') ?></span>
                                <span class="ml-1.5 rounded-full px-2 py-0.5 text-[10.5px] font-extrabold <?= $badge ?>"><?= e(ucfirst((string) $r['status'])) ?></span>
                            </div>
                            <div class="truncate text-[11.5px] text-muted-2">
                                <?= e($r['original_name']) ?> &middot; <span class="font-mono"><?= e($r['username'] ?? '') ?></span>
                                &middot; <?= e(date('j M Y', strtotime((string) $r['created_at']))) ?>
                            </div>
                            <?php if (!empty($r['review_note'])): ?>
                                <div class="mt-0.5 truncate text-[11.5px] text-muted">Office note: <?= e($r['review_note']) ?></div>
                            <?php endif; ?>
                        </div>
                        <a href="/manage/acceptance/<?= (int) $r['id'] ?>/file" target="_blank"
                           class="rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 no-underline hover:border-navy hover:text-navy">Open</a>
                        <a href="/manage/acceptance/<?= (int) $r['id'] ?>/download"
                           class="rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 no-underline hover:border-navy hover:text-navy">Download</a>
                        <form method="post" action="/manage/acceptance/<?= (int) $r['id'] ?>/review" class="m-0 flex items-center gap-1.5">
                            <?= csrf_field() ?>
                            <input name="note" placeholder="Note (optional)" class="w-[150px] rounded-lg border border-line px-2.5 py-1.5 text-[12px]">
                            <?php if ($r['status'] !== 'approved'): ?>
                                <button type="submit" name="decision" value="approve" class="cursor-pointer rounded-lg bg-[#0b7a4b] px-3 py-1.5 text-[12px] font-extrabold text-white hover:brightness-110">Approve</button>
                            <?php endif; ?>
                            <?php if ($r['status'] !== 'rejected'): ?>
                                <button type="submit" name="decision" value="reject" class="cursor-pointer rounded-lg border border-[#f6c4bf] px-3 py-1.5 text-[12px] font-extrabold text-[#b42318] hover:bg-[#fee4e2]">Reject</button>
                            <?php endif; ?>
                        </form>
                        <button type="button" onclick="acuOpenDrawer('acuDrawerAccReplace<?= (int) $r['id'] ?>')"
                                class="cursor-pointer rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 hover:border-navy hover:text-navy">Replace</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="px-6 py-14 text-center text-[13.5px] text-muted-2">Nothing in this queue.</div>
        <?php endif; ?>
    </div>
</div>

<?php /* ---------------------------------------------- replace-a-file drawers */ ?>
<?php foreach ($rows as $r): ?>
    <?php ob_start(); ?>
    <p class="mb-3 text-[12.5px] leading-relaxed text-muted">
        Upload the correct letter for <b><?= e(trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></b>.
        The current file is moved to <span class="font-mono text-[11.5px]">storage/uploads/acceptance/old/</span> &mdash; nothing is deleted.
    </p>
    <form id="acuAccReplace<?= (int) $r['id'] ?>" method="post" enctype="multipart/form-data"
          action="/manage/acceptance/<?= (int) $r['id'] ?>/replace">
        <?= csrf_field() ?>
        <label class="<?= $labelCls ?>">New file (PDF, JPG or PNG, max 5 MB)</label>
        <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required class="<?= $inputCls ?>">
    </form>
    <?php
    $drawerId = 'acuDrawerAccReplace' . (int) $r['id'];
    $drawerTitle = 'Replace letter';
    $drawerSub = (string) $r['organisation_name'];
    $drawerBody = (string) ob_get_clean();
    ob_start();
    ?>
    <div class="flex gap-2.5">
        <button type="button" onclick="acuCloseDrawer('<?= e($drawerId) ?>')"
                class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
        <button type="submit" form="acuAccReplace<?= (int) $r['id'] ?>"
                class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Upload replacement</button>
    </div>
    <?php
    $drawerFooter = (string) ob_get_clean();
    include __DIR__ . '/../partials/drawer.php';
    ?>
<?php endforeach; ?>

<?php /* ---------------------------------------------------- settings drawer */ ?>
<?php ob_start(); ?>
<form id="acuAccSettingsForm" method="post" action="/manage/acceptance/settings">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="mb-2 flex cursor-pointer items-start gap-2.5 rounded-xl border border-line p-3 hover:border-navy">
            <input type="radio" name="acceptance_approval_mode" value="auto" class="mt-0.5 h-4 w-4 accent-[#1a3f9e]" <?= $auto ? 'checked' : '' ?>>
            <span>
                <span class="block text-[13px] font-bold">Auto-approve on upload</span>
                <span class="block text-[11.5px] leading-relaxed text-muted-2">Every letter is accepted the moment it is uploaded, so the practical sections unlock immediately. Use this when the letter is already signed by the industry.</span>
            </span>
        </label>
        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line p-3 hover:border-navy">
            <input type="radio" name="acceptance_approval_mode" value="manual" class="mt-0.5 h-4 w-4 accent-[#1a3f9e]" <?= $auto ? '' : 'checked' ?>>
            <span>
                <span class="block text-[13px] font-bold">Manual - verify each letter</span>
                <span class="block text-[11.5px] leading-relaxed text-muted-2">Letters wait in "Awaiting review" until the SIWES office approves them.</span>
            </span>
        </label>
    </div>

    <div class="mb-4 rounded-xl bg-canvas-3 p-3 text-[11.5px] leading-relaxed text-muted">
        Switching the mode also updates every letter already on file. Rejected letters are left as they are.
    </div>

    <div class="mb-2">
        <div class="text-[12.5px] font-bold text-ink-2">File naming</div>
        <p class="mt-1 text-[11.5px] leading-relaxed text-muted">
            New uploads are saved as<br>
            <span class="font-mono text-[11px]">SURNAME_Firstname_Matric_Organisation_Date.ext</span><br>
            inside <span class="font-mono text-[11px]">storage/uploads/acceptance/&lt;year&gt;/</span>.
        </p>
        <p class="mt-2 text-[11.5px] leading-relaxed text-muted-2">
            Older files still named <span class="font-mono text-[11px]">acc_&lt;id&gt;_&lt;random&gt;</span> can be renamed from the
            student details. Run this once after deploying to production.
        </p>
    </div>
</form>
<?php
$drawerId = 'acuDrawerAccSettings';
$drawerTitle = 'Acceptance letter settings';
$drawerSub = 'Approval handling and file naming';
$drawerBody = (string) ob_get_clean();
ob_start();
?>
<div class="flex items-center gap-2.5">
    <form id="acuAccRenameForm" method="post" action="/manage/acceptance/rename-files" class="m-0 flex-1"
          onsubmit="return confirm('Rename old acceptance files from the student details? Files are moved, not deleted.');">
        <?= csrf_field() ?>
        <button type="submit" class="w-full cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">
            Rename old files
        </button>
    </form>
    <button type="submit" form="acuAccSettingsForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Save settings</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>
