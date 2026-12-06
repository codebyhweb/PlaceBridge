<?php
/** @var array $documents */
$documents = $documents ?? [];

/** Human-readable file size. */
function acu_portal_size(int $bytes): string
{
    $bytes = max(0, $bytes);
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1) . ' MB';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0) . ' KB';
    }
    return $bytes . ' B';
}

$accent = [
    'general'     => ['bg-navy-light text-navy', '📄'],
    'template'    => ['bg-gold-soft text-gold-dark', '📝'],
    'guide'       => ['bg-okc-bg text-okc-text', '📘'],
    'letter'      => ['bg-navy-light text-navy', '✉️'],
    'certificate' => ['bg-gold-soft text-gold-dark', '🏅'],
];
?>
<div class="acu-fade">
    <?php if (!empty($documents)): ?>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 max-[900px]:grid-cols-1">
            <?php foreach ($documents as $d): ?>
                <?php
                $ext = strtoupper(pathinfo((string) $d['file_name'], PATHINFO_EXTENSION));
                [$chip, $emoji] = $accent[$d['category']] ?? ['bg-navy-light text-navy', '📄'];
                ?>
                <div class="flex flex-col rounded-[20px] border border-line bg-white p-5 transition hover:border-[#c7d0e4]">
                    <div class="flex items-center gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl <?= e($chip) ?> text-[10px] font-extrabold uppercase">
                            <?= e($ext ?: 'FILE') ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[14px] font-extrabold"><?= e($d['title']) ?></div>
                            <div class="truncate text-[11.5px] text-muted-2">
                                <?= e(\app\models\DocumentLibrary::CATEGORIES[$d['category']] ?? ucfirst($d['category'])) ?>
                                · <?= e(acu_portal_size((int) $d['file_size'])) ?>
                            </div>
                        </div>
                    </div>
                    <?php if (!empty($d['description'])): ?>
                        <p class="mt-3 line-clamp-3 text-[12.5px] leading-relaxed text-muted"><?= e($d['description']) ?></p>
                    <?php endif; ?>
                    <div class="mt-auto pt-4">
                        <a href="/portal/documents/<?= e($d['uuid']) ?>/download"
                           class="flex w-full items-center justify-center gap-2 rounded-xl bg-navy px-4 py-2.5 text-[13px] font-extrabold text-white no-underline hover:bg-navy-dark">
                            ↓ Download
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="rounded-[20px] border border-line bg-white px-6 py-16 text-center">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-xl bg-navy-light text-navy">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/>
                </svg>
            </div>
            <div class="text-[13.5px] font-bold text-ink-2">No documents yet</div>
            <p class="mx-auto mt-1 max-w-[360px] text-[12.5px] text-muted">
                When the SIWES office publishes a document for your programme it will appear here to download.
            </p>
        </div>
    <?php endif; ?>
</div>
