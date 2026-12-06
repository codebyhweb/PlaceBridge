<!DOCTYPE html>
<html lang="en">
<head>
<?php $title = $title ?? 'SIWES Office'; include __DIR__ . '/../partials/head.php'; ?>
</head>
<body class="bg-canvas text-ink">
<header class="sticky top-0 z-10 border-b border-line bg-white">
    <div class="mx-auto flex max-w-[1080px] items-center justify-between gap-4 px-6 py-3.5 max-[820px]:flex-col max-[820px]:items-start">
        <a href="/" class="flex items-center gap-2.5 no-underline">
            <img src="/assets/img/icon-512.png" alt="Ajayi Crowther University crest" class="h-10 w-10 object-contain">
            <div class="leading-tight">
                <strong class="block text-[15px] font-extrabold text-ink">Acuplace SIWES</strong>
                <span class="text-[11.5px] text-muted-2">Ajayi Crowther University</span>
            </div>
        </a>
        <nav class="flex flex-wrap items-center gap-2">
            <a href="/login" class="rounded-lg px-3 py-1.5 text-[13.5px] font-semibold text-muted hover:bg-canvas-2 hover:text-navy">Sign in</a>
            <a href="/manage/signin" class="rounded-lg px-3 py-1.5 text-[13.5px] font-semibold text-muted hover:bg-canvas-2 hover:text-navy">Management</a>
        </nav>
    </div>
</header>

<main>
    {{content}}
</main>

<footer class="mt-8 border-t border-line bg-white">
    <div class="mx-auto flex max-w-[1080px] flex-wrap justify-between gap-4 px-6 py-5 text-[12.5px] text-muted-2">
        <span>&copy; <?= date('Y') ?> Ajayi Crowther University · SIWES Office</span>
        <span>Scientia Probitas · Annual SIWES Programme</span>
    </div>
</footer>
</body>
</html>
