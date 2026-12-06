<?php
/** @var array $letters @var \app\models\User $user @var array $partners */

$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$errorCls = 'mt-1 text-[11.5px] font-semibold text-[#b42318]';
$partners = $partners ?? [];
?>

<div class="acu-fade">
    <div class="rounded-[20px] border border-line bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-6 py-4">
            <div>
                <div class="text-[15px] font-extrabold">Your letters <span class="font-semibold text-muted-2">(<?= count($letters) ?>)</span></div>
                <p class="mt-0.5 text-[12px] text-muted">
                    You may send the same request to <b>several industries</b>. Each organisation gets its own
                    letter and reference number. Opening a letter generates your application letter automatically.
                </p>
            </div>
            <button type="button" onclick="acuOpenDrawer('acuDrawerLetter')"
                    class="cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                + New request
            </button>
        </div>

        <?php if (!empty($letters)): ?>
            <div class="divide-y divide-[#f1f3f8]">
                <?php foreach ($letters as $l): ?>
                    <div class="flex flex-wrap items-center gap-3 px-6 py-4">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-navy-light text-[11px] font-extrabold text-navy">
                            <?= e(strtoupper(substr((string) $l['organisation_name'], 0, 2))) ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="truncate text-[13.5px] font-bold"><?= e($l['organisation_name']) ?></span>
                                <?php $isGenerated = !empty($l['generated_at']); ?>
                                <?php if ($isGenerated): ?>
                                    <span class="rounded-full bg-okc-bg px-2 py-0.5 text-[10.5px] font-extrabold uppercase tracking-wide text-okc-text">Application letter ✓</span>
                                <?php else: ?>
                                    <span class="rounded-full bg-line-soft px-2 py-0.5 text-[10.5px] font-extrabold uppercase tracking-wide text-muted">Not generated</span>
                                <?php endif; ?>
                            </div>
                            <div class="truncate font-mono text-[11.5px] text-muted-2">
                                <?= e($l['reference']) ?>
                                <?php if (!empty($l['organisation_city'])): ?> · <?= e($l['organisation_city']) ?><?php endif; ?>
                            </div>
                        </div>
                        <div class="shrink-0 text-[11.5px] text-muted-2">
                            <?= e(date('j M Y', strtotime((string) ($l['letter_date'] ?: $l['created_at'])))) ?>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <a href="/portal/letters/<?= e($l['uuid']) ?>" title="View letter" aria-label="View letter"
                               class="flex h-8 w-8 items-center justify-center rounded-lg border border-line text-ink-2 no-underline hover:border-navy hover:text-navy">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                            </a>
                            <a href="/portal/letters/<?= e($l['uuid']) ?>/print" target="_blank" rel="noopener" title="Print letter" aria-label="Print letter"
                               class="flex h-8 w-8 items-center justify-center rounded-lg border border-line text-ink-2 no-underline hover:border-navy hover:text-navy">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/>
                                </svg>
                            </a>
                            <form method="post" action="/portal/letters/<?= e($l['uuid']) ?>/delete" class="m-0"
                                  onsubmit="return confirm('Delete this letter?')">
                                <?= csrf_field() ?>
                                <button type="submit" title="Delete letter" aria-label="Delete letter"
                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg border border-line text-[#b42318] hover:border-[#f6c4bf] hover:bg-[#fee4e2]">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 15H6L5 6"/><path d="M10 11v6M14 11v6"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="px-6 py-16 text-center">
                <div class="text-[13.5px] font-bold text-ink-2">No letters yet</div>
                <p class="mt-1 text-[12.5px] text-muted">Create request letters to take to the industries you are applying to.</p>
                <button type="button" onclick="acuOpenDrawer('acuDrawerLetter')"
                        class="mt-4 cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13px] font-extrabold text-white hover:bg-navy-dark">
                        Create your first letter
                    </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="mt-4 rounded-[20px] border border-line bg-white px-6 py-4">
        <div class="text-[13px] font-extrabold">Going to more than one industry?</div>
        <p class="mt-1 text-[12.5px] leading-relaxed text-muted">
            Open <b>New request</b> and either tick the industries you are applying to from the list, or type several
            organisations (one per line, in the form <code>Name | City | Address</code>). One letter is created for each.
        </p>
    </div>
</div>

<?php /* ------------------------------------------------------- Request drawer */ ?>
<?php ob_start(); ?>
<form id="acuLetterForm" method="post" action="/portal/letters">
    <?= csrf_field() ?>

    <div class="mb-4 rounded-xl bg-navy-light px-4 py-3">
        <p class="text-[12px] leading-relaxed text-ink-2">
            This letter is addressed to each organisation you choose. Take it with you when you apply —
            the dates will be confirmed on the acceptance letter they give you.
        </p>
    </div>

    <?php if (!empty($partners)): ?>
        <div class="mb-4">
            <label class="<?= $labelCls ?>">Choose from the industry list <span class="font-semibold text-muted-2">(tick any)</span></label>
            <div class="max-h-[190px] overflow-y-auto rounded-xl border border-line-2 bg-canvas-3 p-2">
                <?php foreach ($partners as $p): ?>
                    <label class="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1.5 hover:bg-white">
                        <input type="checkbox" name="partner_ids[]" value="<?= (int) $p['id'] ?>" class="mt-0.5 h-4 w-4 accent-[#1a3f9e]">
                        <span class="text-[12.5px] leading-snug">
                            <b><?= e($p['name']) ?></b>
                            <?php if (!empty($p['city'])): ?><span class="text-muted-2">· <?= e($p['city']) ?></span><?php endif; ?>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="mb-4">
        <label class="<?= $labelCls ?>" for="industries">Or type organisations <span class="font-semibold text-muted-2">(one per line)</span></label>
        <textarea id="industries" name="industries" rows="4"
                  placeholder="Techpoint Nigeria Ltd | Victoria Island, Lagos | 12 Adeola Odeku Street&#10;MTN Nigeria | Ikoyi, Lagos"
                  class="<?= $inputCls ?>"><?= e(old('industries')) ?></textarea>
        <p class="mt-1 text-[11.5px] leading-relaxed text-muted-2">
            Format: <code>Organisation name | City | Address</code>. City and address are optional.
        </p>
        <?php if ($err = errors('industries')): ?><p class="<?= $errorCls ?>"><?= e($err) ?></p><?php endif; ?>
    </div>
</form>
<?php
$drawerId    = 'acuDrawerLetter';
$drawerTitle = 'New request letters';
$drawerSub   = 'One or many industries';
$drawerBody  = (string) ob_get_clean();
ob_start();
?>
<div class="flex gap-2.5">
    <button type="button" onclick="acuCloseDrawer('acuDrawerLetter')"
            class="flex-1 cursor-pointer rounded-xl border border-line bg-white px-4 py-2.5 text-[13.5px] font-bold text-ink-2 hover:bg-canvas-2">Cancel</button>
    <button type="submit" form="acuLetterForm"
            class="flex-1 cursor-pointer rounded-xl bg-navy px-4 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Generate letters</button>
</div>
<?php
$drawerFooter = (string) ob_get_clean();
include __DIR__ . '/../partials/drawer.php';
?>

<?php if (errors('industries') || errors('organisation_name')): ?>
<script>
    document.addEventListener('DOMContentLoaded', function () { acuOpenDrawer('acuDrawerLetter'); });
</script>
<?php endif; ?>
