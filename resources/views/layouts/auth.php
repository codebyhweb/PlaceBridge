<!DOCTYPE html>
<html lang="en">
<head>
<?php $title = $title ?? 'Sign in'; include __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="bg-canvas text-ink">
<?php
    // Card width is overridable per screen; onboarding forms need more room than a sign-in.
    $authCardWidth = $authCardWidth ?? 'max-w-[430px]';
?>
<div class="flex min-h-screen items-center justify-center p-6 py-10"
     style="background:radial-gradient(1100px 520px at 12% -10%, #dfe6f7 0%, transparent 60%), radial-gradient(900px 480px at 92% 108%, #f4eecd 0%, transparent 62%), #eef1f7;">
    <div class="w-full <?= e($authCardWidth) ?>">
        <div class="mb-6 flex items-center justify-center gap-3">
            <img src="/assets/img/icon-512.png" alt="Northgate University crest" class="h-12 w-12 rounded-xl object-contain">
            <div class="leading-tight">
                <div class="text-[15px] font-extrabold">Northgate University</div>
                <div class="text-[11px] font-bold tracking-[0.06em] text-muted-2"><?= e($brandLine ?? 'EXPERIENTIAL LEARNING') ?></div>
            </div>
        </div>

        <div class="rounded-2xl border border-line bg-white p-7 pb-7 shadow-[0_18px_40px_-28px_rgba(26,63,158,.45)]">
            <?php include __DIR__ . '/../partials/flash.php'; ?>

            <h1 class="text-[22px] font-extrabold tracking-tight"><?= e($heading ?? 'Welcome back') ?></h1>
            <p class="mb-6 mt-1 text-[13.5px] text-muted"><?= e($subheading ?? 'Sign in to continue.') ?></p>

            {{content}}

            <?php if (!empty($altLink)): ?>
                <p class="mt-2 text-center text-[13px] text-muted"><a href="<?= e($altLink) ?>" class="font-bold text-navy"><?= e($altLabel ?? 'Management sign in') ?></a></p>
            <?php endif; ?>
        </div>

        <p class="mt-5 text-center text-[11.5px] text-muted-2">Scientia Probitas · SIWES Office</p>
    </div>
</div>
</body>
</html>
