<?php
/**
 * Programme settings — one screen for SIWES and every other programme kind.
 *
 * @var array  $programmes     list of ['code','name','status']
 * @var string $selected       active programme code
 * @var array  $snapshot       ['code','name','values','inherited','kind']
 * @var array  $labels         key => label
 * @var array  $selectOptions  key => [value => label]
 * @var array  $booleanKeys    keys rendered as a switch
 * @var string $defaultCode    'SIWES'
 */
$programmes = $programmes ?? [];
$selected = $selected ?? ($defaultCode ?? 'SIWES');
$snapshot = $snapshot ?? ['code' => $selected, 'name' => $selected, 'values' => [], 'inherited' => [], 'kind' => null];
$labels = $labels ?? [];
$selectOptions = $selectOptions ?? [];
$booleanKeys = $booleanKeys ?? [];
$defaultCode = $defaultCode ?? 'SIWES';

$isDefault = $selected === $defaultCode;
$values = $snapshot['values'] ?? [];
$inherited = $snapshot['inherited'] ?? [];
$kind = $snapshot['kind'] ?? null;

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
?>
<div class="acu-fade">
    <div class="grid gap-5 lg:grid-cols-[280px_1fr]">
        <?php /* ------------------------------------------ programme list */ ?>
        <div class="h-fit rounded-[20px] border border-line bg-white">
            <div class="border-b border-line-soft px-5 py-4">
                <div class="text-[14px] font-extrabold">Programmes</div>
                <p class="mt-0.5 text-[12px] text-muted">Each programme keeps its own rules.</p>
            </div>
            <div class="p-2">
                <?php foreach ($programmes as $p): ?>
                    <?php $active = $p['code'] === $selected; ?>
                    <a href="/manage/programme-settings?programme=<?= urlencode((string) $p['code']) ?>"
                       class="flex items-center gap-2 rounded-xl px-3 py-2.5 text-[13px] font-bold no-underline <?= $active ? 'bg-navy-light text-navy' : 'text-ink-2 hover:bg-canvas-2' ?>">
                        <span class="min-w-0 flex-1 truncate"><?= e($p['name']) ?></span>
                        <?php if ((int) ($p['status'] ?? 1) !== 1): ?>
                            <span class="rounded-full bg-line-soft px-2 py-0.5 text-[10px] font-extrabold uppercase text-muted">Off</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <div class="border-t border-line-soft p-3">
                <button type="button" onclick="acuOpenDrawer('acuDrawerProgrammeKind')"
                        class="w-full cursor-pointer rounded-xl border border-line bg-white px-3 py-2 text-[12.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">
                    + Add a programme
                </button>
            </div>
        </div>

        <?php /* -------------------------------------- selected programme */ ?>
        <div class="grid gap-5">
            <div class="rounded-[20px] border border-line bg-white">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line-soft px-6 py-4">
                    <div>
                        <div class="text-[15px] font-extrabold"><?= e($snapshot['name'] ?? $selected) ?></div>
                        <p class="mt-0.5 text-[12px] text-muted">
                            <?php if ($isDefault): ?>
                                Base programme. Other programmes inherit these values unless they set their own.
                            <?php else: ?>
                                Blank fields inherit the SIWES value.
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if (!$isDefault && $kind): ?>
                        <form method="post" action="/manage/programme-settings/<?= urlencode((string) $selected) ?>/toggle" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="cursor-pointer rounded-xl border border-line px-3.5 py-2 text-[12px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">
                                <?= (int) $kind['status'] === 1 ? 'Disable programme' : 'Enable programme' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <form method="post" action="/manage/programme-settings">
                    <?= csrf_field() ?>
                    <input type="hidden" name="programme" value="<?= e($selected) ?>">

                    <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
                        <?php foreach ($labels as $key => $label): ?>
                            <?php $isInherited = !empty($inherited[$key]); ?>
                            <div>
                                <label class="<?= $labelCls ?>" for="pg_<?= e($key) ?>">
                                    <?= e($label) ?>
                                    <?php if (!$isDefault && $isInherited): ?>
                                        <span class="ml-1 rounded-full bg-canvas-2 px-2 py-0.5 text-[10px] font-extrabold uppercase text-muted-2">Inherited</span>
                                    <?php endif; ?>
                                </label>

                                <?php if (in_array($key, $booleanKeys, true)): ?>
                                    <?php $checked = (string) ($values[$key] ?? '') === '1'; ?>
                                    <label class="inline-flex cursor-pointer items-center gap-2.5">
                                        <input type="hidden" name="<?= e($key) ?>" value="0">
                                        <input id="pg_<?= e($key) ?>" type="checkbox" name="<?= e($key) ?>" value="1"
                                               <?= $checked ? 'checked' : '' ?>
                                               class="h-4 w-4 cursor-pointer rounded border-line-2 accent-[#1a3f9e]">
                                        <span class="text-[12.5px] text-muted">Required</span>
                                    </label>

                                <?php elseif (isset($selectOptions[$key])): ?>
                                    <select id="pg_<?= e($key) ?>" name="<?= e($key) ?>" class="<?= $inputCls ?>">
                                        <?php if (!$isDefault): ?>
                                            <option value="">— inherit from SIWES —</option>
                                        <?php endif; ?>
                                        <?php foreach ($selectOptions[$key] as $value => $optionLabel): ?>
                                            <option value="<?= e($value) ?>" <?= (string) ($values[$key] ?? '') === (string) $value ? 'selected' : '' ?>>
                                                <?= e($optionLabel) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                <?php else: ?>
                                    <input id="pg_<?= e($key) ?>" type="number" step="any" name="<?= e($key) ?>"
                                           value="<?= e((string) ($values[$key] ?? '')) ?>"
                                           placeholder="<?= !$isDefault ? 'inherit' : '' ?>" class="<?= $inputCls ?>">
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex justify-end gap-2.5 border-t border-line-soft px-6 py-4">
                        <a href="/manage/programme-settings?programme=<?= urlencode((string) $selected) ?>"
                           class="rounded-xl border border-line bg-white px-5 py-2.5 text-[13px] font-bold text-ink-2 no-underline hover:bg-canvas-2">Reset</a>
                        <button type="submit" class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                            Save <?= e($snapshot['name'] ?? $selected) ?> settings
                        </button>
                    </div>
                </form>
            </div>

            <?php if (!$isDefault && $kind): ?>
                <div class="rounded-[20px] border border-line bg-white">
                    <div class="border-b border-line-soft px-6 py-4">
                        <div class="text-[14px] font-extrabold">Programme details</div>
                        <p class="mt-0.5 text-[12px] text-muted">Shown to students and used in lists and letters.</p>
                    </div>
                    <form method="post" action="/manage/programme-settings/kind">
                        <?= csrf_field() ?>
                        <input type="hidden" name="code" value="<?= e((string) $kind['code']) ?>">
                        <input type="hidden" name="status" value="<?= (int) $kind['status'] ?>">
                        <div class="grid gap-4 px-6 py-5 sm:grid-cols-2">
                            <div>
                                <label class="<?= $labelCls ?>">Name</label>
                                <input type="text" name="name" value="<?= e((string) $kind['name']) ?>" required class="<?= $inputCls ?>">
                            </div>
                            <div>
                                <label class="<?= $labelCls ?>">Duration (months)</label>
                                <input type="number" name="duration_months" min="1" value="<?= (int) $kind['duration_months'] ?>" class="<?= $inputCls ?>">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="<?= $labelCls ?>">Description</label>
                                <input type="text" name="description" value="<?= e((string) ($kind['description'] ?? '')) ?>" class="<?= $inputCls ?>">
                            </div>
                            <div>
                                <label class="<?= $labelCls ?>">Levels</label>
                                <input type="text" name="levels" value="<?= e((string) ($kind['levels'] ?? '')) ?>" placeholder="300,400" class="<?= $inputCls ?>">
                            </div>
                            <div>
                                <label class="<?= $labelCls ?>">Sort order</label>
                                <input type="number" name="sort_order" value="<?= (int) $kind['sort_order'] ?>" class="<?= $inputCls ?>">
                            </div>
                        </div>
                        <div class="flex justify-end border-t border-line-soft px-6 py-4">
                            <button type="submit" class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                                Save details
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php /* --------------------------------------------- add-a-programme drawer */ ?>
<?php ob_start(); ?>
<form id="acuProgrammeKindForm" method="post" action="/manage/programme-settings/kind">
    <?= csrf_field() ?>
    <div class="mb-4 grid grid-cols-2 gap-3">
        <div>
            <label class="<?= $labelCls ?>">Code</label>
            <input name="code" required placeholder="IT" class="<?= $inputCls ?>">
            <p class="mt-1 text-[11px] text-muted-2">Short, uppercase, no spaces.</p>
        </div>
        <div>
            <label class="<?= $labelCls ?>">Duration (months)</label>
            <input name="duration_months" type="number" min="1" value="6" class="<?= $inputCls ?>">
        </div>
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Name</label>
        <input name="name" required placeholder="Industrial Training (IT)" class="<?= $inputCls ?>">
    </div>
    <div class="mb-4">
        <label class="<?= $labelCls ?>">Description</label>
        <input name="description" class="<?= $inputCls ?>">
    </div>
    <div class="mb-4 grid grid-cols-2 gap-3">
        <div>
            <label class="<?= $labelCls ?>">Levels</label>
            <input name="levels" placeholder="200,300,400" class="<?= $inputCls ?>">
        </div>
        <div>
            <label class="<?= $labelCls ?>">Sort order</label>
            <input name="sort_order" type="number" value="90" class="<?= $inputCls ?>">
        </div>
    </div>
    <input type="hidden" name="status" value="1">
</form>
<?php
$drawerId = 'acuDrawerProgrammeKind';
$drawerTitle = 'Add a programme';
$drawerSub = 'Students are assigned to it from their programme record';
$drawerBody = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerProgrammeKind')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuProgrammeKindForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Save programme</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>
