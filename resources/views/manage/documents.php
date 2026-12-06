<?php
/** @var array $rows @var array $targets @var array $kinds @var array $categories */
$rows = $rows ?? [];
$targets = $targets ?? [];
$kinds = $kinds ?? [];
$categories = $categories ?? \app\models\DocumentLibrary::CATEGORIES;
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';

/** Display name for a programme kind keyed by code. */
$kindNames = [];
foreach ($kinds as $k) {
    $kindNames[(string) $k['code']] = (string) $k['name'];
}

/** Human-readable file size for a byte count. */
function acu_doc_size(int $bytes): string
{
    $bytes = max(0, $bytes);
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return $bytes . ' B';
}
?>
<div class="acu-fade">
    <div class="overflow-hidden rounded-[20px] border border-line bg-white">
        <?php if (!empty($rows)): ?>
            <div class="divide-y divide-[#f1f3f8]">
                <?php foreach ($rows as $d): ?>
                    <?php
                    $docTargets = $targets[(int) $d['id']] ?? [];
                    $isGeneral = (int) $d['general'] === 1;
                    $ext = strtoupper(pathinfo((string) $d['file_name'], PATHINFO_EXTENSION));
                    ?>
                    <div class="flex flex-wrap items-center gap-3 px-6 py-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-navy-light text-[10px] font-extrabold uppercase text-navy">
                            <?= e($ext ?: 'FILE') ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-[13.5px] font-bold"><?= e($d['title']) ?></span>
                                <span class="rounded-full bg-line-soft px-2 py-0.5 text-[10.5px] font-extrabold uppercase tracking-wide text-muted"><?= e($categories[$d['category']] ?? $d['category']) ?></span>
                                <?php if ($d['status'] === 'draft'): ?>
                                    <span class="rounded-full bg-warnc-bg px-2 py-0.5 text-[10.5px] font-extrabold uppercase tracking-wide text-warnc">Draft</span>
                                <?php endif; ?>
                            </div>
                            <div class="truncate text-[11.5px] text-muted-2">
                                <?= e($d['file_name']) ?> · <?= e(acu_doc_size((int) $d['file_size'])) ?>
                                · <?= e(date('j M Y', strtotime((string) $d['created_at']))) ?>
                            </div>
                        </div>
                        <div class="flex max-w-[260px] shrink-0 flex-wrap gap-1">
                            <?php if ($isGeneral): ?>
                                <span class="rounded-full bg-okc-bg px-2.5 py-1 text-[11px] font-extrabold text-okc-text">General — all students</span>
                            <?php elseif (!empty($docTargets)): ?>
                                <?php foreach ($docTargets as $code): ?>
                                    <span class="rounded-full bg-navy-light px-2.5 py-1 text-[11px] font-extrabold text-navy"><?= e($kindNames[$code] ?? $code) ?></span>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span class="rounded-full bg-line-soft px-2.5 py-1 text-[11px] font-extrabold text-muted">Not assigned</span>
                            <?php endif; ?>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <button type="button" onclick="acuOpenDocEdit('<?= e($d['uuid']) ?>')"
                                    class="rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 hover:border-navy hover:text-navy">Assign</button>
                            <a href="/manage/documents/<?= e($d['uuid']) ?>/file" target="_blank"
                               class="rounded-lg border border-line px-3 py-1.5 text-[12px] font-bold text-ink-2 no-underline hover:border-navy hover:text-navy">View</a>
                            <a href="/manage/documents/<?= e($d['uuid']) ?>/file?download=1"
                               class="rounded-lg bg-navy px-3 py-1.5 text-[12px] font-extrabold text-white no-underline hover:bg-navy-dark">↓</a>
                            <form method="post" action="/manage/documents/<?= e($d['uuid']) ?>/delete" class="m-0"
                                  onsubmit="return confirm('Delete this document? Students will no longer be able to download it.')">
                                <?= csrf_field() ?>
                                <button type="submit" class="cursor-pointer rounded-lg border border-line px-2.5 py-1.5 text-[12px] font-bold text-[#b42318] hover:bg-[#fee4e2]">Delete</button>
                            </form>
                        </div>
                    </div>

                    <?php /* Hidden assign form revealed by the Assign button. */ ?>
                    <div id="docEdit-<?= e($d['uuid']) ?>" class="hidden border-t border-dashed border-line-soft bg-canvas-3 px-6 py-4">
                        <form method="post" action="/manage/documents/<?= e($d['uuid']) ?>/update">
                            <?= csrf_field() ?>
                            <div class="grid gap-4 lg:grid-cols-3">
                                <div class="lg:col-span-2">
                                    <label class="<?= $labelCls ?>">Assign to programmes</label>
                                    <div class="grid max-h-[160px] grid-cols-2 gap-1 overflow-y-auto rounded-xl border border-line-2 bg-white p-2 max-[700px]:grid-cols-1">
                                        <?php foreach ($kinds as $k): ?>
                                            <label class="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1.5 hover:bg-canvas-2">
                                                <input type="checkbox" name="kinds[]" value="<?= e($k['code']) ?>" class="mt-0.5 h-4 w-4 accent-[#1a3f9e]"
                                                    <?= in_array((string) $k['code'], $docTargets, true) ? 'checked' : '' ?>>
                                                <span class="text-[12.5px] leading-snug"><?= e($k['name']) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <div>
                                    <label class="<?= $labelCls ?>">Visibility</label>
                                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-line-2 bg-white px-3 py-2.5">
                                        <input type="checkbox" name="general" value="1" class="h-4 w-4 accent-[#1a3f9e]" <?= $isGeneral ? 'checked' : '' ?>>
                                        <span class="text-[12.5px]">General — every student</span>
                                    </label>
                                    <label class="mt-2 flex cursor-pointer items-center gap-2 rounded-xl border border-line-2 bg-white px-3 py-2.5">
                                        <input type="checkbox" name="status" value="draft" class="h-4 w-4 accent-[#1a3f9e]" <?= $d['status'] === 'draft' ? 'checked' : '' ?>>
                                        <span class="text-[12.5px]">Keep as draft (hidden from students)</span>
                                    </label>
                                </div>
                            </div>
                            <div class="mt-3 flex justify-end gap-2">
                                <button type="button" onclick="acuCloseDocEdit('<?= e($d['uuid']) ?>')"
                                        class="cursor-pointer rounded-xl border border-line bg-white px-4 py-2 text-[12.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
                                <button type="submit" class="cursor-pointer rounded-xl bg-navy px-4 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">Save assignment</button>
                            </div>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="px-6 py-16 text-center">
                <div class="text-[13.5px] font-bold text-ink-2">No documents yet</div>
                <p class="mx-auto mt-1 max-w-[380px] text-[12.5px] text-muted">
                    Upload ITF forms, handbooks, SCA forms or any file students should be able to download.
                </p>
                <button type="button" onclick="acuOpenDrawer('acuDrawerDoc')"
                        class="mt-4 cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                    Upload your first document
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php /* ------------------------------------------------------ Upload drawer */ ?>
<?php ob_start(); ?>
<form id="acuDocForm" method="post" action="/manage/documents" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Title</label>
        <input name="title" required value="<?= e(old('title')) ?>" placeholder="e.g. ITF Form 8" class="<?= $inputCls ?>">
    </div>
    <div class="mb-4 grid grid-cols-2 gap-3 max-[600px]:grid-cols-1">
        <div>
            <label class="<?= $labelCls ?>">Category</label>
            <select name="category" class="<?= $inputCls ?>">
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?= e($key) ?>"><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="<?= $labelCls ?>">Sort order</label>
            <input type="number" name="sort_order" value="0" class="<?= $inputCls ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Description <span class="font-semibold text-muted-2">(optional)</span></label>
        <textarea name="description" rows="2" class="<?= $inputCls ?>"><?= e(old('description')) ?></textarea>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Who can download it?</label>
        <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-line-2 bg-canvas-3 px-3 py-2.5">
            <input type="checkbox" name="general" value="1" checked class="h-4 w-4 accent-[#1a3f9e]">
            <span class="text-[12.5px]">General — every student</span>
        </label>
        <p class="mt-1 text-[11.5px] text-muted-2">Untick to assign to specific programmes.</p>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Assign to programmes <span class="font-semibold text-muted-2">(used when not general)</span></label>
        <div class="grid max-h-[150px] grid-cols-2 gap-1 overflow-y-auto rounded-xl border border-line-2 bg-canvas-3 p-2 max-[600px]:grid-cols-1">
            <?php foreach ($kinds as $k): ?>
                <label class="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1.5 hover:bg-white">
                    <input type="checkbox" name="kinds[]" value="<?= e($k['code']) ?>" class="mt-0.5 h-4 w-4 accent-[#1a3f9e]">
                    <span class="text-[12.5px] leading-snug"><?= e($k['name']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">File</label>
        <input type="file" name="document" required
               accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip"
               class="w-full cursor-pointer rounded-xl border border-dashed border-line-2 bg-canvas-3 px-3.5 py-3 text-[12.5px] file:mr-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-navy file:px-3 file:py-1.5 file:text-[12px] file:font-bold file:text-white">
        <p class="mt-1 text-[11.5px] text-muted-2">PDF, Word, Excel, PowerPoint, image or ZIP · max 20 MB.</p>
    </div>
    <label class="flex cursor-pointer items-center gap-2">
        <input type="checkbox" name="status" value="draft" class="h-4 w-4 accent-[#1a3f9e]">
        <span class="text-[12.5px] text-ink-2">Upload as draft (hidden from students)</span>
    </label>
</form>
<?php
$drawerId    = 'acuDrawerDoc';
$drawerTitle = 'Upload document';
$drawerSub   = 'Assign it to a programme or to every student';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerDoc')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuDocForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Upload document</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<script>
    function acuOpenDocEdit(uuid) {
        var el = document.getElementById('docEdit-' + uuid);
        if (el) el.classList.remove('hidden');
    }
    function acuCloseDocEdit(uuid) {
        var el = document.getElementById('docEdit-' + uuid);
        if (el) el.classList.add('hidden');
    }
</script>

<?php if (errors('title')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerDoc'); });
</script>
<?php endif; ?>
