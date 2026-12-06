<?php
/**
 * Account dropdown for the top header.
 *
 * Expected variables:
 *   $acctName    string  Full display name.
 *   $acctRole    string  Small role / subtitle line.
 *   $acctInitials string Initials shown in the avatar circle.
 *   $acctLogout  string  POST URL used to sign out.
 *   $acctLinks   array   Optional extra menu items: [['label'=>, 'href'=>, 'icon'=>], ...]
 */
$acctLinks = $acctLinks ?? [];
$acctPhoto = $acctPhoto ?? null;
$acctMenu  = [
    ['label' => 'Dashboard', 'href' => $acctHome ?? '/', 'icon' => 'home'],
    ['label' => 'Support',   'href' => $acctSupport ?? '#', 'icon' => 'help'],
];
$acctMenu = array_merge($acctMenu, $acctLinks);

if (!isset($icons)) {
    require __DIR__ . '/icons.php';
}
?>
<div class="relative" id="acuAccount">
    <button type="button" onclick="acuToggleAccount(event)" aria-haspopup="menu" aria-expanded="false"
            aria-controls="acuAccountMenu"
            class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-transparent p-1 pr-2 transition-colors hover:border-line hover:bg-canvas-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#0e2a6b] text-[12px] font-extrabold text-white ring-2 ring-white">
            <?php if (!empty($acctPhoto)): ?>
                <img src="<?= e(str_starts_with((string) $acctPhoto, '/') ? $acctPhoto : '/' . ltrim((string) $acctPhoto, '/')) ?>" alt="<?= e($acctName) ?>"
                     class="h-full w-full object-cover">
            <?php else: ?>
                <?= e($acctInitials) ?>
            <?php endif; ?>
        </span>
        <span class="hidden text-left leading-tight xl:block">
            <span class="block max-w-[150px] truncate text-[12.5px] font-extrabold text-ink"><?= e($acctName) ?></span>
            <span class="block truncate text-[11px] text-muted-2"><?= e($acctRole) ?></span>
        </span>
        <svg class="hidden h-4 w-4 shrink-0 text-muted-2 sm:block" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6"/>
        </svg>
    </button>

    <div id="acuAccountMenu" role="menu"
         class="absolute right-0 top-[calc(100%+10px)] z-40 hidden w-[248px] origin-top-right rounded-xl2 border border-line bg-white p-1.5 shadow-[0_18px_40px_-12px_rgba(16,24,40,.24)]">
        <div class="px-3 pb-2.5 pt-2">
            <div class="flex items-center gap-2.5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-[#0e2a6b] text-[13px] font-extrabold text-white">
                    <?php if (!empty($acctPhoto)): ?>
                        <img src="<?= e(str_starts_with((string) $acctPhoto, '/') ? $acctPhoto : '/' . ltrim((string) $acctPhoto, '/')) ?>" alt="" class="h-full w-full object-cover">
                    <?php else: ?>
                        <?= e($acctInitials) ?>
                    <?php endif; ?>
                </span>
                <span class="min-w-0">
                    <span class="block truncate text-[13px] font-extrabold text-ink"><?= e($acctName) ?></span>
                    <span class="block truncate text-[11.5px] text-muted-2"><?= e($acctRole) ?></span>
                </span>
            </div>
        </div>
        <div class="mb-1 h-px bg-line"></div>

        <?php foreach ($acctMenu as $link): ?>
            <a href="<?= e($link['href']) ?>" role="menuitem"
               class="flex items-center gap-2.5 rounded-lg px-3 py-2 text-[13px] font-bold text-ink-2 no-underline hover:bg-canvas-2 hover:text-navy">
                <svg class="h-4 w-4 shrink-0 text-muted-2" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true"><?= $icons[$link['icon']] ?? $icons['home'] ?></svg>
                <?= e($link['label']) ?>
            </a>
        <?php endforeach; ?>

        <div class="my-1 h-px bg-line"></div>
        <form method="post" action="<?= e($acctLogout) ?>" class="m-0" data-acu-no-busy>
            <?= csrf_field() ?>
            <button type="submit" role="menuitem"
                    class="flex w-full cursor-pointer items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[13px] font-bold text-[#b42318] hover:bg-[#fee4e2]">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M9 21H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h3"/>
                    <path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>
                </svg>
                Sign out
            </button>
        </form>
    </div>
</div>

<script>
    function acuToggleAccount(e) {
        if (e) e.stopPropagation();
        const wrap = document.getElementById('acuAccount');
        const menu = document.getElementById('acuAccountMenu');
        const btn = wrap.querySelector('button');
        const open = menu.classList.contains('hidden');
        menu.classList.toggle('hidden', !open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('acuAccount');
        const menu = document.getElementById('acuAccountMenu');
        if (!wrap || !menu || menu.classList.contains('hidden')) return;
        if (!wrap.contains(e.target)) acuToggleAccount();
    });
    document.addEventListener('keydown', function (e) {
        const menu = document.getElementById('acuAccountMenu');
        if (e.key === 'Escape' && menu && !menu.classList.contains('hidden')) acuToggleAccount();
    });
</script>
