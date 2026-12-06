<?php
/**
 * One programme: overview, records, quick actions and inline settings.
 *
 * @var string $code
 * @var array  $snapshot       code, name, values, inherited, kind
 * @var array  $kind           program_kind_sources row (null for SIWES)
 * @var array  $stats
 * @var array  $programRows
 * @var bool   $isDefault
 * @var array  $labels         key => label
 * @var array  $selectOptions  key => [value => label]
 * @var array  $booleanKeys
 * @var string $logbookMode
 * @var string $acceptanceMode
 */
$code = $code ?? 'SIWES';
$snapshot = $snapshot ?? ['code' => $code, 'name' => $code, 'values' => [], 'inherited' => [], 'kind' => null];
$kind = $kind ?? null;
$stats = $stats ?? [];
$programRows = $programRows ?? [];
$isDefault = $isDefault ?? ($code === 'SIWES');
$labels = $labels ?? [];
$selectOptions = $selectOptions ?? [];
$booleanKeys = $booleanKeys ?? [];
$logbookMode = $logbookMode ?? 'manual';
$acceptanceMode = $acceptanceMode ?? 'manual';

$values = $snapshot['values'] ?? [];
$inherited = $snapshot['inherited'] ?? [];

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$cardCls = 'rounded-[20px] border border-line bg-white';

// Quick actions, filtered to what makes sense for this programme type.
$actions = [
    [
        'label' => 'Programme settings',
        'hint' => 'Fees, duration and approval rules',
        'icon' => '+',
        'href' => '/manage/programme-settings?programme=' . urlencode($code),
        'primary' => true,
    ],
    [
        'label' => 'Logbook entries',
        'hint' => (int) ($stats['pending_logbook'] ?? 0) . ' awaiting review',
        'icon' => 'B',
        'href' => '/manage/logbook?programme=' . urlencode($code),
    ],
    [
        'label' => 'Placements',
        'hint' => 'Students with an accepted acceptance letter',
        'icon' => 'L',
        'href' => '/manage/placements',
    ],
    [
        'label' => 'Documents',
        'hint' => (int) ($stats['documents'] ?? 0) . ' available to students',
        'icon' => 'D',
        'href' => '/manage/documents',
    ],
];
?>
<div class="acu-fade">
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <a href="/manage/programmes" class="text-[12.5px] font-bold text-muted no-underline hover:text-navy">← All programmes</a>
        <?php if (!$isDefault && $kind): ?>
            <span class="rounded-full bg-navy-light px-2.5 py-1 text-[10.5px] font-extrabold uppercase tracking-wide text-navy"><?= e($code) ?></span>
            <?php if ((int) $kind['status'] !== 1): ?>
                <span class="rounded-full bg-line-soft px-2.5 py-1 text-[10.5px] font-extrabold uppercase tracking-wide text-muted">Disabled</span>
            <?php endif; ?>
        <?php else: ?>
            <span class="rounded-full bg-gold-soft px-2.5 py-1 text-[10.5px] font-extrabold uppercase tracking-wide text-gold-dark">Base programme</span>
        <?php endif; ?>
    </div>

    <?php /* ------------------------------------------------ quick actions */ ?>
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($actions as $a): ?>
            <a href="<?= e($a['href']) ?>"
               class="group flex items-start gap-3 rounded-[18px] border px-4 py-3.5 no-underline transition <?= !empty($a['primary']) ? 'border-navy bg-navy text-white hover:bg-navy-dark' : 'border-line bg-white hover:border-navy' ?>">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-[12px] font-extrabold <?= !empty($a['primary']) ? 'bg-white/15 text-white' : 'bg-navy-light text-navy' ?>">
                    <?= e($a['icon']) ?>
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-extrabold <?= !empty($a['primary']) ? 'text-white' : 'text-ink' ?>"><?= e($a['label']) ?></span>
                    <span class="block truncate text-[11.5px] <?= !empty($a['primary']) ? 'text-white/70' : 'text-muted-2' ?>"><?= e($a['hint']) ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_360px]">
        <?php /* -------------------------------------------- settings card */ ?>
        <div class="<?= $cardCls ?>">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-line-soft px-6 py-4">
                <div>
                    <div class="text-[14px] font-extrabold">Settings</div>
                    <p class="mt-0.5 text-[12px] text-muted">
                        <?php if ($isDefault): ?>
                            These values are the defaults every other programme inherits.
                        <?php else: ?>
                            Blank fields inherit the SIWES value.
                        <?php endif; ?>
                    </p>
                </div>
                <span class="rounded-full px-3 py-1.5 text-[11.5px] font-bold <?= $logbookMode === 'auto' ? 'bg-okc-bg text-okc-text' : 'bg-line-soft text-muted' ?>">
                    Logbook: <?= $logbookMode === 'auto' ? 'auto' : 'manual' ?>
                </span>
            </div>

            <form method="post" action="/manage/programme-settings">
                <?= csrf_field() ?>
                <input type="hidden" name="programme" value="<?= e($code) ?>">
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

                <div class="flex flex-wrap justify-end gap-2.5 border-t border-line-soft px-6 py-4">
                    <a href="/manage/programme-settings?programme=<?= urlencode($code) ?>"
                       class="rounded-xl border border-line bg-white px-5 py-2.5 text-[13px] font-bold text-ink-2 no-underline hover:bg-canvas-2">Open full settings page</a>
                    <button type="submit" class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                        Save settings
                    </button>
                </div>
            </form>
        </div>

        <?php /* ------------------------------------------------ side column */ ?>
        <div class="grid gap-5">
            <div class="<?= $cardCls ?>">
                <div class="border-b border-line-soft px-6 py-4">
                    <div class="text-[14px] font-extrabold">At a glance</div>
                </div>
                <div class="grid grid-cols-2 gap-px bg-line-soft">
                    <?php
                    $tiles = [
                        ['Students', (int) ($stats['students'] ?? 0)],
                        ['Programmes', (int) ($stats['programs'] ?? 0)],
                        ['Placements', (int) ($stats['placements'] ?? 0)],
                        ['Logbook entries', (int) ($stats['logbook'] ?? 0)],
                        ['Acceptance letters', (int) ($stats['acceptance'] ?? 0)],
                        ['Under review', (int) ($stats['pending_logbook'] ?? 0)],
                    ];
                    foreach ($tiles as [$label, $value]): ?>
                        <div class="bg-white px-5 py-3.5">
                            <div class="text-[18px] font-extrabold text-ink"><?= $value ?></div>
                            <div class="text-[11.5px] text-muted"><?= e($label) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if (!$isDefault && $kind): ?>
                <div class="<?= $cardCls ?>">
                    <div class="border-b border-line-soft px-6 py-4">
                        <div class="text-[14px] font-extrabold">Programme details</div>
                        <p class="mt-0.5 text-[12px] text-muted">Shown to students and used in lists.</p>
                    </div>
                    <form method="post" action="/manage/programme-settings/kind">
                        <?= csrf_field() ?>
                        <input type="hidden" name="code" value="<?= e($code) ?>">
                        <input type="hidden" name="status" value="<?= (int) $kind['status'] ?>">
                        <div class="grid gap-3 px-6 py-4">
                            <div>
                                <label class="<?= $labelCls ?>">Name</label>
                                <input type="text" name="name" value="<?= e((string) $kind['name']) ?>" required class="<?= $inputCls ?>">
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="<?= $labelCls ?>">Duration (months)</label>
                                    <input type="number" name="duration_months" min="1" value="<?= (int) $kind['duration_months'] ?>" class="<?= $inputCls ?>">
                                </div>
                                <div>
                                    <label class="<?= $labelCls ?>">Levels</label>
                                    <input type="text" name="levels" value="<?= e((string) ($kind['levels'] ?? '')) ?>" placeholder="300,400" class="<?= $inputCls ?>">
                                </div>
                            </div>
                            <div>
                                <label class="<?= $labelCls ?>">Description</label>
                                <input type="text" name="description" value="<?= e((string) ($kind['description'] ?? '')) ?>" class="<?= $inputCls ?>">
                            </div>
                            <input type="hidden" name="sort_order" value="<?= (int) $kind['sort_order'] ?>">
                        </div>
                        <div class="flex items-center justify-between gap-2 border-t border-line-soft px-6 py-3.5">
                            <button type="submit" form="acuToggleProgramme<?= e($code) ?>"
                                    class="cursor-pointer rounded-lg border border-line px-3 py-1.5 text-[11.5px] font-extrabold text-ink-2 hover:border-navy hover:text-navy">
                                <?= (int) $kind['status'] === 1 ? 'Disable' : 'Enable' ?>
                            </button>
                            <button type="submit" class="cursor-pointer rounded-xl bg-navy px-4 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">
                                Save details
                            </button>
                        </div>
                    </form>
                    <form id="acuToggleProgramme<?= e($code) ?>" method="post"
                          action="/manage/programme-settings/<?= urlencode($code) ?>/toggle" class="hidden">
                        <?= csrf_field() ?>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php /* ------------------------------------------------ program rows */ ?>
    <div class="mt-5 <?= $cardCls ?>">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-6 py-4">
            <div>
                <div class="text-[14px] font-extrabold">Programme records</div>
                <p class="mt-0.5 text-[12px] text-muted">Levels students can be assigned to under <?= e($snapshot['name'] ?? $code) ?>.</p>
            </div>
            <span class="rounded-full bg-canvas-2 px-3 py-1.5 text-[11.5px] font-bold text-ink-2"><?= count($programRows) ?> record(s)</span>
        </div>
        <?php if (!empty($programRows)): ?>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] border-collapse text-[13.5px]">
                    <thead>
                        <tr>
                            <?php foreach (['Department', 'Level', 'Duration', 'Session', 'Status'] as $h): ?>
                                <th class="border-b border-line bg-canvas-3 px-5 py-2.5 text-left text-[11px] font-extrabold uppercase tracking-[0.07em] text-muted-2"><?= $h ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach (array_slice($programRows, 0, 60) as $r): ?>
                        <tr class="hover:bg-canvas-3">
                            <td class="border-b border-line-soft px-5 py-3 text-[13px] font-semibold"><?= e($r['department'] ?: '—') ?></td>
                            <td class="border-b border-line-soft px-5 py-3 text-[13px]"><?= e((string) $r['level']) ?></td>
                            <td class="border-b border-line-soft px-5 py-3 text-[13px]"><?= (int) $r['duration_months'] ?> months</td>
                            <td class="border-b border-line-soft px-5 py-3 text-[12.5px] text-muted"><?= e($r['session'] ?: '—') ?></td>
                            <td class="border-b border-line-soft px-5 py-3">
                                <span class="rounded-full px-2.5 py-1 text-[11px] font-extrabold <?= (int) $r['status'] === 1 ? 'bg-okc-bg text-okc-text' : 'bg-line-soft text-muted' ?>">
                                    <?= (int) $r['status'] === 1 ? 'Active' : 'Inactive' ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($programRows) > 60): ?>
                <div class="px-6 py-3 text-[12px] text-muted-2">Showing the first 60 of <?= count($programRows) ?> records.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="px-6 py-12 text-center text-[13.5px] text-muted-2">
                No programme records yet for <?= e($snapshot['name'] ?? $code) ?>.
            </div>
        <?php endif; ?>
    </div>
</div>
