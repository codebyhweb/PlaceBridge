<?php
$currentPath = request()->getPath();
$user = \core\AuthGuard::user();

$logCount = 0;
$paymentConfirmedNav = false;
$supportReplies = 0;
if ($user) {
    $logCount = (int) (db()->fetchOne(
        'SELECT COUNT(*) AS c FROM monitoring_logs WHERE user_id = ? AND status = ?',
        [$user->id, 'pending']
    )['c'] ?? 0);
    try {
        $paymentConfirmedNav = \app\services\WorkflowService::hasConfirmedPayment($user->id);
    } catch (\Throwable $e) {
        $paymentConfirmedNav = false;
    }
    try {
        $supportReplies = \app\models\SupportTicket::unreadReplyCount($user->id);
    } catch (\Throwable $e) {
        $supportReplies = 0;
    }
}

$navItems = [
    ['label' => 'Dashboard', 'href' => '/portal/dashboard', 'paths' => ['/portal', '/portal/dashboard'], 'badge' => null, 'icon' => 'home'],
    ['label' => 'Announcements', 'href' => '/portal/announcements', 'paths' => ['/portal/announcements'], 'badge' => \app\models\Announcement::publishedCount('students') ?: null, 'icon' => 'megaphone'],
    // Payment comes first: it is the key to the practical side of the programme.
    ['label' => 'Payments', 'href' => '/portal/payment', 'paths' => ['/portal/payment', '/portal/clearance'], 'badge' => $paymentConfirmedNav ? null : '!', 'icon' => 'card'],
    ['label' => 'Request letter', 'href' => '/portal/letters', 'paths' => ['/portal/letters'], 'badge' => null, 'icon' => 'doc'],
    ['label' => 'Acceptance letter', 'href' => '/portal/acceptance', 'paths' => ['/portal/acceptance'], 'badge' => null, 'icon' => 'check'],
    ['label' => 'My placement', 'href' => '/portal/placement', 'paths' => ['/portal/placement'], 'badge' => null, 'icon' => 'building'],
    ['label' => 'Logbook', 'href' => '/portal/monitoring', 'paths' => ['/portal/monitoring'], 'badge' => $logCount ?: null, 'icon' => 'book'],
    ['label' => 'Attendance', 'href' => '/portal/attendance', 'paths' => ['/portal/attendance'], 'badge' => null, 'icon' => 'calendar'],
    ['label' => 'Documents', 'href' => '/portal/documents', 'paths' => ['/portal/documents'], 'badge' => null, 'icon' => 'file'],
    ['label' => 'Certificates', 'href' => '/portal/certificates', 'paths' => ['/portal/certificates'], 'badge' => null, 'icon' => 'shield'],
    ['label' => 'Support', 'href' => '/portal/support', 'paths' => ['/portal/support'], 'badge' => $supportReplies ?: null, 'icon' => 'help'],
];

/** Inline 24×24 stroke icons used by the sidebar. */
require __DIR__ . '/../partials/icons.php';

$firstName = explode(' ', trim((string) ($user?->fullName() ?? 'Student')))[0];
$hour = (int) date('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<?php include __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="bg-canvas text-ink">
<div class="flex min-h-screen">

    <!-- Sidebar: navy blue on every breakpoint; off-canvas drawer on mobile -->
    <aside id="acuSidebar"
           class="fixed inset-y-0 left-0 z-50 flex w-[264px] shrink-0 -translate-x-full flex-col gap-6 overflow-y-auto bg-[#0e2a6b] px-4 py-[22px] text-[#c7d4ee] transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
        <a href="/portal/dashboard" class="flex items-center gap-3 px-1.5 pt-0.5 no-underline">
            <img src="/assets/img/icon-512.png" alt="Northgate University crest"
                 class="h-[42px] w-[42px] shrink-0 rounded-[11px] border-2 border-gold/70 bg-white object-contain p-0.5">
            <div class="leading-tight">
                <div class="text-[15px] font-extrabold text-white">Northgate University</div>
                <div class="text-[10.5px] font-bold tracking-[0.08em] text-[#8aa3d4]">EXPERIENTIAL LEARNING</div>
            </div>
        </a>

        <nav class="flex flex-col gap-1">
            <?php foreach ($navItems as $item): ?>
                <?php $active = in_array($currentPath, $item['paths'], true); ?>
                <a href="<?= e($item['href']) ?>" title="<?= e($item['label']) ?>"
                   class="flex items-center gap-3 rounded-xl px-3.5 py-[11px] text-[14.5px] font-bold no-underline transition-colors <?= $active ? 'bg-white text-[#0e2a6b]' : 'text-[#c7d4ee] hover:bg-white/10 hover:text-white' ?>">
                    <svg class="h-[18px] w-[18px] shrink-0 text-gold" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true"><?= $icons[$item['icon']] ?? $icons['home'] ?></svg>
                    <span><?= e($item['label']) ?></span>
                    <?php if (!empty($item['badge'])): ?>
                        <span class="ml-auto rounded-full bg-gold px-2 py-0.5 text-[11px] font-extrabold text-[#3a2c05]"><?= (int) $item['badge'] ?></span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="mt-auto rounded-2xl bg-white/[0.08] p-4">
            <strong class="text-[13px] font-extrabold text-white">Need a hand?</strong>
            <p class="mt-1 text-[12.5px] leading-snug text-[#a9bde3]">Your SIWES coordinator is one message away.</p>
            <a href="/portal/support" class="mt-2.5 inline-block text-[13px] font-extrabold text-gold no-underline">Message →</a>
        </div>

        <div class="flex items-center gap-2.5 border-t border-white/10 px-1 pt-3.5">
            <div class="flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-full border-2 border-gold/70 bg-white/10 text-[12.5px] font-extrabold text-white">
                <?= e($user?->initials() ?? 'ST') ?>
            </div>
            <div class="min-w-0 flex-1">
                <b class="block truncate text-[13px] font-extrabold text-white"><?= e($user?->fullName() ?? 'Student') ?></b>
                <span class="text-[11px] text-[#8aa3d4]"><?= e($user?->matricNumber() ?: 'No matric number') ?></span>
            </div>
        </div>
    </aside>

    <div id="acuBackdrop" onclick="acuToggleSidebar()"
         class="fixed inset-0 z-40 hidden bg-black/50 lg:hidden"></div>

    <!-- Main column -->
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

                <div class="relative min-w-0 flex-1 md:max-w-[420px]">
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
                    </svg>
                    <input type="search" placeholder="Search…" aria-label="Search"
                           class="w-full rounded-xl border border-line bg-canvas-3 py-2.5 pl-9 pr-3 text-[13.5px] focus:border-navy">
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <?php
                    $acctName     = $user?->fullName() ?? 'Student';
                    $acctRole     = 'Student';
                    $acctInitials = $user?->initials() ?? 'ST';
                    $acctPhoto    = $user?->passportPath()
                        ? '/portal/passport?v=' . substr(md5((string) $user->passport_path), 0, 8)
                        : null;
                    $acctLogout   = '/portal/logout';
                    $acctHome     = '/portal/dashboard';
                    $acctSupport  = '/portal/support';
                    $acctLinks    = [
                        ['label' => 'My profile', 'href' => '/portal/profile', 'icon' => 'user'],
                    ];
                    include __DIR__ . '/../partials/account-menu.php';
                    ?>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-full flex-1 p-4">
            <div class="mb-6 flex flex-wrap items-end justify-between gap-3">
                <div class="flex min-w-0 flex-1 items-center gap-3.5">
                    <?php $passport = $user?->passportPath(); ?>
                    <?php if (empty($hidePageAvatar)): ?>
                    <?php if ($passport): ?>
                        <img src="/portal/passport?v=<?= e(substr(md5((string) ($user?->passport_path ?? '')), 0, 8)) ?>" alt="Passport photograph"
                             class="h-14 w-14 shrink-0 rounded-full border-2 border-navy/20 object-cover">
                    <?php else: ?>
                        <div class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full border-2 border-navy/20 bg-navy-light text-[15px] font-extrabold text-navy">
                            <?= e($user?->initials() ?? 'ST') ?>
                        </div>
                    <?php endif; ?>
                    <?php endif; ?>
                    <div class="min-w-0 flex-1">
                        <h1 class="text-[19px] font-extrabold leading-snug tracking-tight sm:text-[22px] lg:text-[24px]"><?= e($heading ?? 'Welcome') ?></h1>
                        <p class="mt-0.5 truncate text-[12.5px] text-muted sm:text-[13.5px]">
                            <?= e($subheading ?? ($greeting . ', ' . $firstName)) ?>
                        </p>
                        <?php if (empty($hidePageMeta)): ?>
                        <p class="mt-0.5 truncate text-[12px] text-muted-2">
                            <?= e($user?->fullName() ?? 'Student') ?>
                            · <span class="font-mono"><?= e($user?->matricNumber() ?: 'No matric number') ?></span>
                            <?php if ($user?->programmeLabel()): ?> · <?= e($user?->programmeLabel()) ?><?php endif; ?>
                        </p>
                        <?php endif; ?>
                    </div>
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
