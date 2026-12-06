<?php
/** @var array $groups */

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';

$groupTitles = [
    'programme'  => ['Programme', 'Session and placement length'],
    'payments'   => ['Payments', 'Logbook fees and prerequisites'],
    'placement'  => ['Placement', 'Approval rules for organisations'],
    'monitoring' => ['Monitoring', 'Visits, logbook and acceptance letters'],
    'defence'    => ['Defence', 'Assessment thresholds'],
    'reports'    => ['Reports', 'Submission deadlines'],
    'advanced'   => ['Advanced', 'Import and account defaults'],
];

/** Friendly labels for select options that are stored as short codes. */
$optionLabels = [
    'logbook_approval_mode' => [
        'auto' => 'Auto-approve — approve each entry the moment it is submitted',
        'manual' => 'Manual — entries wait for the SIWES office to approve them',
    ],
    'acceptance_approval_mode' => [
        'auto' => 'Auto-approve — accept each letter the moment it is uploaded',
        'manual' => 'Manual — letters wait for the SIWES office to verify them',
    ],
];
?>

<div class="acu-fade">
    <form method="post" action="/manage/settings">
        <?= csrf_field() ?>

        <div class="grid gap-5 lg:grid-cols-2">
            <?php foreach ($groups as $groupKey => $rows): ?>
                <?php
                $meta = $groupTitles[$groupKey] ?? [ucfirst(str_replace('_', ' ', $groupKey)), ''];
                ?>
                <div class="rounded-[20px] border border-line bg-white">
                    <div class="border-b border-line-soft px-6 py-4">
                        <div class="text-[14px] font-extrabold"><?= e($meta[0]) ?></div>
                        <?php if ($meta[1] !== ''): ?>
                            <p class="mt-0.5 text-[12px] text-muted"><?= e($meta[1]) ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="px-6 py-4">
                        <?php foreach ($rows as $i => $row): ?>
                            <?php $key = (string) $row['setting_key']; ?>
                            <div class="<?= $i > 0 ? 'mt-4' : '' ?>">
                                <label class="<?= $labelCls ?>" for="set_<?= e($key) ?>">
                                    <?= e($row['label'] ?: $key) ?>
                                </label>

                                <?php if ($row['input_type'] === 'boolean'): ?>
                                    <?php $checked = (string) $row['setting_value'] === '1'; ?>
                                    <label class="inline-flex cursor-pointer items-center gap-2.5">
                                        <input type="hidden" name="<?= e($key) ?>" value="0">
                                        <input id="set_<?= e($key) ?>" type="checkbox" name="<?= e($key) ?>" value="1"
                                               <?= $checked ? 'checked' : '' ?>
                                               class="h-4 w-4 cursor-pointer rounded border-line-2 accent-[#1a3f9e]">
                                        <span class="text-[12.5px] text-muted">Enabled</span>
                                    </label>

                                <?php elseif ($row['input_type'] === 'select'): ?>
                                    <?php $opts = array_filter(array_map('trim', explode(',', (string) $row['options']))); ?>
                                    <select id="set_<?= e($key) ?>" name="<?= e($key) ?>" class="<?= $inputCls ?>">
                                        <?php foreach ($opts as $opt): ?>
                                            <option value="<?= e($opt) ?>" <?= (string) $row['setting_value'] === $opt ? 'selected' : '' ?>>
                                                <?= e($optionLabels[$key][$opt] ?? $opt) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($key === 'logbook_approval_mode'): ?>
                                        <p class="mt-1 text-[11.5px] leading-relaxed text-muted-2">
                                            Auto-approve approves new entries immediately and lets students edit theirs.
                                            Switching the mode also updates all existing logbook entries.
                                        </p>
                                    <?php elseif ($key === 'acceptance_approval_mode'): ?>
                                        <p class="mt-1 text-[11.5px] leading-relaxed text-muted-2">
                                            Auto-approve accepts each uploaded letter immediately and unlocks the practical
                                            sections. Switching the mode also updates all existing acceptance letters.
                                        </p>
                                    <?php endif; ?>

                                <?php elseif ($row['input_type'] === 'number'): ?>
                                    <input id="set_<?= e($key) ?>" type="number" step="any" name="<?= e($key) ?>"
                                           value="<?= e((string) $row['setting_value']) ?>"
                                           placeholder="0" class="<?= $inputCls ?>">

                                <?php elseif ($row['input_type'] === 'date'): ?>
                                    <input id="set_<?= e($key) ?>" type="date" name="<?= e($key) ?>"
                                           value="<?= e((string) $row['setting_value']) ?>" class="<?= $inputCls ?>">

                                <?php else: ?>
                                    <input id="set_<?= e($key) ?>" type="text" name="<?= e($key) ?>"
                                           value="<?= e((string) $row['setting_value']) ?>"
                                           placeholder="<?= e($row['label'] ?: $key) ?>" class="<?= $inputCls ?>">
                                <?php endif; ?>

                                <p class="mt-1 font-mono text-[10.5px] text-muted-2"><?= e($key) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="mt-5 flex justify-end gap-2.5">
            <a href="/manage/dashboard"
               class="rounded-xl border border-line bg-white px-5 py-2.5 text-[13.5px] font-bold text-ink-2 no-underline hover:bg-canvas-2">
                Cancel
            </a>
            <button type="submit"
                    class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">
                Save settings
            </button>
        </div>
    </form>
</div>
