<?php
/**
 * Standard table toolbar: a search box plus one or more select filters, all in a
 * single GET form so the current query string can be rebuilt on submit.
 *
 * Expects:
 *   $filterAction  string  Form action, e.g. '/manage/payments'.
 *   $filterSearch  string  Current search term ('' = none). Pass null to hide the box.
 *   $filterPlaceholder string  Optional placeholder for the search box.
 *   $filterSelects array   List of ['name' => 'status', 'label' => 'Status',
 *                          'value' => 'approved', 'options' => ['approved' => 'Approved']].
 *
 * The "Clear" link only appears when at least one filter is active.
 */
$filterAction = $filterAction ?? '';
$filterSearch = $filterSearch ?? '';
$filterPlaceholder = $filterPlaceholder ?? 'Search…';
$filterSelects = $filterSelects ?? [];

$active = $filterSearch !== '' && $filterSearch !== null;
foreach ($filterSelects as $sel) {
    if (($sel['value'] ?? '') !== '') {
        $active = true;
    }
}

$selectCls = 'w-full cursor-pointer rounded-xl border border-line bg-white px-3 py-2 text-[12.5px] font-bold text-ink-2 hover:border-navy';
$labelCls = 'mb-1.5 block text-[12px] font-bold text-ink-2';
?>
<div class="border-b border-line p-4">
    <form method="get" action="<?= e($filterAction) ?>" class="flex flex-wrap items-end gap-3">
        <?php if ($filterSearch !== null): ?>
            <div class="min-w-[240px] flex-[2_1_240px]">
                <label class="<?= $labelCls ?>" for="flt_q">Search</label>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2" width="14" height="14"
                         viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                    <input id="flt_q" type="search" name="q" value="<?= e((string) $filterSearch) ?>" placeholder="<?= e($filterPlaceholder) ?>"
                           class="w-full rounded-xl border border-line bg-white py-2 pl-9 pr-3 text-[12.5px] focus:border-navy">
                </div>
            </div>
        <?php endif; ?>

        <?php foreach ($filterSelects as $sel): ?>
            <div class="min-w-[150px]">
                <label class="<?= $labelCls ?>" for="flt_<?= e($sel['name']) ?>"><?= e($sel['label'] ?? ucfirst($sel['name'])) ?></label>
                <select id="flt_<?= e($sel['name']) ?>" name="<?= e($sel['name']) ?>" onchange="this.form.submit()" class="<?= $selectCls ?>">
                    <?php foreach (($sel['options'] ?? []) as $key => $text): ?>
                        <option value="<?= e((string) $key) ?>" <?= (string) ($sel['value'] ?? '') === (string) $key ? 'selected' : '' ?>><?= e($text) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="cursor-pointer rounded-xl bg-navy px-4 py-2 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">
            Search
        </button>

        <?php if ($active): ?>
            <a href="<?= e($filterAction) ?>" class="rounded-xl border border-line px-4 py-2 text-[12.5px] font-extrabold text-ink-2 no-underline hover:border-navy hover:text-navy">
                Clear
            </a>
        <?php endif; ?>
    </form>
</div>
