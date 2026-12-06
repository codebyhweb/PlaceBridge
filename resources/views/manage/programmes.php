<?php
/**
 * Programme types index — SIWES plus every other programme kind.
 *
 * @var array $siwesStats
 * @var array $kinds  each: code, name, description, duration_months, levels, status, stats
 */
$siwesStats = $siwesStats ?? [];
$kinds = $kinds ?? [];

$statChip = 'rounded-lg bg-canvas-3 px-2.5 py-1 text-[11.5px] font-bold text-ink-2';
?>
<div class="acu-fade">
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <p class="max-w-[620px] text-[13px] leading-relaxed text-muted">
            Each programme keeps its own fees, duration and approval rules. Open a programme to see
            its records and change its settings.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <?php /* ------------------------------------------------ SIWES first */ ?>
        <a href="/manage/programmes/<?= urlencode('SIWES') ?>"
           class="group flex flex-col rounded-[20px] border border-line bg-white p-5 no-underline transition hover:border-navy hover:shadow-[0_10px_30px_-16px_rgba(16,24,40,.35)]">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="text-[15px] font-extrabold text-ink">SIWES</span>
                        <span class="rounded-full bg-gold-soft px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-gold-dark">Base</span>
                    </div>
                    <p class="mt-1 text-[12px] leading-relaxed text-muted">Students Industrial Work Experience Scheme. Other programmes inherit its settings.</p>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap gap-1.5">
                <span class="<?= $statChip ?>"><?= (int) ($siwesStats['programs'] ?? 0) ?> programmes</span>
                <span class="<?= $statChip ?>"><?= (int) ($siwesStats['students'] ?? 0) ?> students</span>
                <span class="<?= $statChip ?>"><?= (int) ($siwesStats['logbook'] ?? 0) ?> logbook</span>
            </div>
            <div class="mt-4 text-[12px] font-extrabold text-navy group-hover:underline">Open programme →</div>
        </a>

        <?php foreach ($kinds as $k): ?>
            <?php $s = $k['stats'] ?? []; ?>
            <a href="/manage/programmes/<?= urlencode((string) $k['code']) ?>"
               class="group flex flex-col rounded-[20px] border border-line bg-white p-5 no-underline transition hover:border-navy hover:shadow-[0_10px_30px_-16px_rgba(16,24,40,.35)]">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="truncate text-[15px] font-extrabold text-ink"><?= e($k['name']) ?></span>
                            <?php if ((int) $k['status'] !== 1): ?>
                                <span class="rounded-full bg-line-soft px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-muted">Off</span>
                            <?php endif; ?>
                        </div>
                        <p class="mt-1 line-clamp-2 text-[12px] leading-relaxed text-muted"><?= e($k['description'] ?: 'No description yet.') ?></p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-navy-light px-2 py-1 text-[10px] font-extrabold uppercase text-navy"><?= e($k['code']) ?></span>
                </div>
                <div class="mt-4 flex flex-wrap gap-1.5">
                    <span class="<?= $statChip ?>"><?= (int) $k['duration_months'] ?> months</span>
                    <span class="<?= $statChip ?>"><?= (int) ($s['programs'] ?? 0) ?> programmes</span>
                    <span class="<?= $statChip ?>"><?= (int) ($s['students'] ?? 0) ?> students</span>
                    <?php if ((int) ($s['pending_logbook'] ?? 0) > 0): ?>
                        <span class="rounded-lg bg-warnc-bg px-2.5 py-1 text-[11.5px] font-bold text-warnc"><?= (int) $s['pending_logbook'] ?> to review</span>
                    <?php endif; ?>
                </div>
                <div class="mt-4 text-[12px] font-extrabold text-navy group-hover:underline">Open programme →</div>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php /* --------------------------------------------- add-a-programme drawer */ ?>
<?php ob_start(); ?>
<form id="acuProgrammeKindForm" method="post" action="/manage/programme-settings/kind">
    <?= csrf_field() ?>
    <div class="mb-4 grid grid-cols-2 gap-3">
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Code</label>
            <input name="code" required placeholder="IT" class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none">
            <p class="mt-1 text-[11px] text-muted-2">Short, uppercase, no spaces.</p>
        </div>
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Duration (months)</label>
            <input name="duration_months" type="number" min="1" value="6" class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none">
        </div>
    </div>
    <div class="mb-4">
        <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Name</label>
        <input name="name" required placeholder="Industrial Training (IT)" class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none">
    </div>
    <div class="mb-4">
        <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Description</label>
        <input name="description" class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none">
    </div>
    <div class="mb-4 grid grid-cols-2 gap-3">
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Levels</label>
            <input name="levels" placeholder="200,300,400" class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none">
        </div>
        <div>
            <label class="mb-1.5 block text-[12.5px] font-bold text-ink-2">Sort order</label>
            <input name="sort_order" type="number" value="90" class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] focus:border-navy focus:bg-white focus:outline-none">
        </div>
    </div>
    <input type="hidden" name="status" value="1">
    <p class="text-[11.5px] leading-relaxed text-muted-2">
        A program row is created for each level, so students can be assigned to it immediately.
    </p>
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
