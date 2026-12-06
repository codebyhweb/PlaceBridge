<?php
$currentPath = request()->getPath();
$admin = \core\AuthGuard::admin();

$nav = [
    ['group' => 'Overview'],
    ['label' => 'Dashboard', 'href' => '/manage/dashboard', 'match' => '/manage', 'perm' => null, 'icon' => 'home'],
    ['group' => 'Submission'],
    ['label' => 'Clearances', 'href' => '/manage/clearances', 'match' => '/manage/clearances', 'perm' => 'clearances', 'icon' => 'check'],
    ['label' => 'Payments', 'href' => '/manage/payments', 'match' => '/manage/payments', 'perm' => 'payments.view', 'icon' => 'card'],
    ['label' => 'Payment receipts', 'href' => '/manage/receipts', 'match' => '/manage/receipts', 'perm' => 'payments.view', 'icon' => 'doc'],
    ['label' => 'Payment settings', 'href' => '/manage/payment-settings', 'match' => '/manage/payment-settings', 'perm' => 'payments.manage', 'icon' => 'card'],
    ['group' => 'Programme'],
    ['label' => 'Documents', 'href' => '/manage/documents', 'match' => '/manage/documents', 'perm' => 'documents', 'icon' => 'file'],
    ['label' => 'Placements', 'href' => '/manage/placements', 'match' => '/manage/placements', 'perm' => 'placements', 'icon' => 'building'],
    ['label' => 'Acceptance letters', 'href' => '/manage/acceptance', 'match' => '/manage/acceptance', 'perm' => 'placements', 'icon' => 'check'],
    ['label' => 'Industry partners', 'href' => '/manage/industry-partners', 'match' => '/manage/industry-partners', 'perm' => 'placements', 'icon' => 'building'],

    ['label' => 'Visits', 'href' => '/manage/visits', 'match' => '/manage/visits', 'perm' => 'visits', 'icon' => 'clipboard'],
    ['label' => 'Logbook', 'href' => '/manage/logbook', 'match' => '/manage/logbook', 'perm' => 'visits', 'icon' => 'book'],
    ['label' => 'Defence & assessment', 'href' => '/manage/defence', 'match' => '/manage/defence', 'perm' => 'defence', 'icon' => 'presentation'],
    ['label' => 'Reports', 'href' => '/manage/reports', 'match' => '/manage/reports', 'perm' => 'reports', 'icon' => 'doc'],
    ['label' => 'Certificates', 'href' => '/manage/certificates', 'match' => '/manage/certificates', 'perm' => 'documents', 'icon' => 'shield'],
    ['label' => 'Support', 'href' => '/manage/support', 'match' => '/manage/support', 'perm' => null, 'icon' => 'help'],
    ['label' => 'Announcements', 'href' => '/manage/announcements', 'match' => '/manage/announcements', 'perm' => null, 'icon' => 'megaphone'],
    ['group' => 'Administration'],
    ['label' => 'Students', 'href' => '/manage/students', 'match' => '/manage/students', 'perm' => 'users', 'icon' => 'users'],
    ['label' => 'Masters list (CSV)', 'href' => '/manage/masters-list', 'match' => '/manage/masters-list', 'perm' => 'users', 'icon' => 'doc'],
    ['label' => 'Academic sessions', 'href' => '/manage/sessions', 'match' => '/manage/sessions', 'perm' => 'users', 'icon' => 'calendar'],
    ['label' => 'Attachment letters', 'href' => '/manage/letters', 'match' => '/manage/letters', 'perm' => 'users', 'icon' => 'doc'],
    ['label' => 'Faculties', 'href' => '/manage/faculties', 'match' => '/manage/faculties', 'perm' => 'departments', 'icon' => 'layers'],
    ['label' => 'Departments', 'href' => '/manage/departments', 'match' => '/manage/departments', 'perm' => 'departments', 'icon' => 'layers'],
    ['label' => 'Programmes', 'href' => '/manage/programs', 'match' => '/manage/programs', 'perm' => 'programs', 'icon' => 'book'],
    ['label' => 'Administrators', 'href' => '/manage/admins', 'match' => '/manage/admins', 'perm' => 'admins', 'icon' => 'shield'],
    ['label' => 'SIWES settings', 'href' => '/manage/settings', 'match' => '/manage/settings', 'perm' => 'users', 'icon' => 'settings'],
    ['label' => 'Programmes', 'href' => '/manage/programmes', 'match' => '/manage/programmes', 'perm' => 'users', 'icon' => 'book'],
    ['label' => 'Programme settings', 'href' => '/manage/programme-settings', 'match' => '/manage/programme-settings', 'perm' => 'users', 'icon' => 'settings'],
    ['label' => 'Letterhead & stamp', 'href' => '/manage/letterhead', 'match' => '/manage/letterhead', 'perm' => 'users', 'icon' => 'doc'],
];

require __DIR__ . '/../partials/icons.php';

// Hide anything this administrator cannot open, then drop empty groups.
$visibleNav = [];
$pendingGroup = null;
$groupUsed = false;
foreach ($nav as $item) {
    if (isset($item['group'])) {
        $pendingGroup = $item;
        $groupUsed = false;
        continue;
    }
    if ($admin && $item['perm'] !== null && !$admin->can($item['perm'])) {
        continue;
    }
    if ($pendingGroup !== null && !$groupUsed) {
        $visibleNav[] = $pendingGroup;
        $groupUsed = true;
    }
    $visibleNav[] = $item;
}
$nav = $visibleNav;

$initials = strtoupper(substr((string) ($admin?->name ?? 'AD'), 0, 2));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php $title = $title ?? 'Management'; include __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="bg-canvas text-ink">
<div class="flex min-h-screen">

    <!-- Sidebar: navy blue on every breakpoint; off-canvas drawer on mobile -->
    <aside id="acuSidebar"
           class="fixed inset-y-0 left-0 z-50 flex w-[264px] shrink-0 -translate-x-full flex-col gap-5 overflow-y-auto bg-[#0e2a6b] px-4 py-[22px] text-[#c7d4ee] transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <a href="/manage/dashboard" class="flex items-center gap-3 px-1.5 pt-0.5 no-underline">
            <img src="/assets/img/icon-512.png" alt="Northgate University crest"
                 class="h-[42px] w-[42px] shrink-0 rounded-[11px] border-2 border-gold/70 bg-white object-contain p-0.5">
            <div class="leading-tight">
                <div class="text-[15px] font-extrabold text-white">Northgate University</div>
                <div class="text-[10.5px] font-bold tracking-[0.08em] text-[#8aa3d4]">COORDINATOR CONSOLE</div>
            </div>
        </a>

        <nav class="flex flex-col gap-1">
            <?php foreach ($nav as $item): ?>
                <?php if (isset($item['group'])): ?>
                    <div class="px-3 pb-1 pt-3 text-[10.5px] font-extrabold uppercase tracking-[0.09em] text-[#6f8ac4]"><?= e($item['group']) ?></div>
                <?php else: ?>
                    <?php
                    $isActive = $item['match'] === '/manage'
                        ? in_array($currentPath, ['/manage', '/manage/dashboard'], true)
                        : ($currentPath === $item['match'] || str_starts_with($currentPath, $item['match'] . '/'));
                    ?>
                    <a href="<?= e($item['href']) ?>" title="<?= e($item['label']) ?>"
                       class="flex items-center gap-3 rounded-xl px-3.5 py-[10px] text-[14px] font-bold no-underline transition-colors <?= $isActive ? 'bg-white text-[#0e2a6b]' : 'text-[#c7d4ee] hover:bg-white/10 hover:text-white' ?>">
                        <svg class="h-[18px] w-[18px] shrink-0 text-gold" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"
                             aria-hidden="true"><?= $icons[$item['icon']] ?? $icons['home'] ?></svg>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>

        <div class="mt-auto flex items-center gap-2.5 border-t border-white/10 px-1 pt-3.5">
            <div class="flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-full border-2 border-gold/70 bg-white/10 text-[12.5px] font-extrabold text-white">
                <?= e($initials) ?>
            </div>
            <div class="min-w-0 flex-1">
                <b class="block truncate text-[13px] font-extrabold text-white"><?= e($admin?->name ?? 'Administrator') ?></b>
                <span class="text-[11px] text-[#8aa3d4]"><?= e($admin?->roleLabel() ?? '') ?></span>
            </div>
        </div>
    </aside>

    <div id="acuBackdrop" onclick="acuToggleSidebar()"
         class="fixed inset-0 z-40 hidden bg-black/50 lg:hidden"></div>

    <div class="flex min-w-0 flex-1 flex-col">

        <!-- Top header: mobile menu + search + account -->
        <header class="sticky top-0 z-30 border-b border-line bg-white/95 backdrop-blur">
            <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                <button type="button" onclick="acuToggleSidebar()" aria-label="Open menu"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-line text-ink-2 hover:bg-canvas-2 lg:hidden">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                        <path d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                </button>

                <form method="get" action="/manage/students" role="search" class="relative min-w-0 flex-1 md:max-w-[420px]">
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                    <input type="search" name="q" placeholder="Search everything…" aria-label="Search"
                           class="w-full rounded-xl border border-line bg-canvas-3 py-2.5 pl-9 pr-3 text-[13.5px] focus:border-navy">
                </form>

                <div class="ml-auto flex items-center gap-3">
                    <?php
                    $acctName     = $admin?->name ?? 'Administrator';
                    $acctRole     = $admin?->roleLabel() ?? '';
                    $acctInitials = $initials;
                    $acctLogout   = '/manage/logout';
                    $acctHome     = '/manage/dashboard';
                    $acctSupport  = '/manage/support';
                    include __DIR__ . '/../partials/account-menu.php';
                    ?>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-full flex-1 p-4">
            <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <h1 class="text-[17px] font-extrabold leading-snug tracking-tight sm:text-[19px] lg:text-[21px]"><?= e($heading ?? 'Management console') ?></h1>
                    <p class="mt-0.5 text-[12px] text-muted sm:text-[12.5px]"><?= e($subheading ?? 'SIWES Coordination Office') ?></p>
                </div>
                <?php if (!empty($actions)): ?><div class="flex shrink-0 gap-2"><?= $actions ?></div><?php endif; ?>
            </div>

            <?php include __DIR__ . '/../partials/flash.php'; ?>
            {{content}}
        </main>
    </div>
</div>

<script>
    function acuToggleSidebar() {
        const sb = document.getElementById('acuSidebar');
        const bd = document.getElementById('acuBackdrop');
        const open = sb.classList.contains('-translate-x-full');
        sb.classList.toggle('-translate-x-full', !open);
        sb.classList.toggle('translate-x-0', open);
        bd.classList.toggle('hidden', !open);
        document.body.classList.toggle('overflow-hidden', open);
    }
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            const sb = document.getElementById('acuSidebar');
            if (sb && !sb.classList.contains('-translate-x-full')) acuToggleSidebar();
        }
    });
</script>
</body>
</html>
