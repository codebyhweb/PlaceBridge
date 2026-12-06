<?php
/** @var \app\models\AttachmentLetter $letter @var \app\models\User $student */

$html = \app\services\LetterRenderer::body($letter, $student);
?>

<div class="acu-fade">
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <a href="/portal/letters" class="flex items-center gap-1.5 text-[13px] font-bold text-navy no-underline">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M15 18l-6-6 6-6"/>
            </svg>
            All letters
        </a>
        <div class="flex gap-2">
            <a href="/portal/letters/<?= e($letter->uuid) ?>/print" target="_blank" rel="noopener"
               title="Print letter" aria-label="Print letter"
               class="flex h-10 w-10 items-center justify-center rounded-xl bg-navy text-white no-underline hover:bg-navy-dark">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-4a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="7" rx="1"/>
                </svg>
            </a>
        </div>
    </div>

    <div class="overflow-x-auto rounded-[20px] border border-line bg-canvas-2 p-4 sm:p-6">
        <div class="acu-sheet mx-auto bg-white shadow-[0_10px_40px_-12px_rgba(16,24,40,.28)]"
             style="width:210mm; min-height:297mm; padding:12mm 16mm; box-sizing:border-box;">
            <?= $html ?>
        </div>
    </div>
</div>

<style>
  @media (max-width: 900px) {
      .acu-sheet { width: 100% !important; min-height: auto !important; padding: 20px !important; }
  }
</style>
