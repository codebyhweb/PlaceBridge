<?php
/** @var array $certificates @var \app\models\User $user */
?>
<div class="acu-fade">
    <div class="rounded-[20px] border border-line bg-white">
        <div class="border-b border-line-soft px-6 py-4">
            <div class="text-[15px] font-extrabold">Certificates <span class="font-semibold text-muted-2">(<?= count($certificates) ?>)</span></div>
            <p class="mt-0.5 text-[12px] text-muted">Your certificates of completion are issued by the SIWES office once you have finished.</p>
        </div>

        <?php if (!empty($certificates)): ?>
            <div class="divide-y divide-[#f1f3f8]">
                <?php foreach ($certificates as $c): ?>
                    <div class="flex flex-wrap items-center gap-3 px-6 py-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gold-soft text-gold-dark">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="9" r="5"/><path d="m9 14-2 7 5-2.5L17 21l-2-7"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-[13.5px] font-bold">Certificate of Completion — <?= e($c['session'] ?: 'SIWES') ?></div>
                            <div class="truncate font-mono text-[11.5px] text-muted-2">
                                <?= e($c['certificate_number']) ?> · verify <?= e($c['verify_code']) ?>
                            </div>
                        </div>
                        <a href="/portal/certificates/<?= e($c['uuid']) ?>/download"
                           class="rounded-lg bg-navy px-3.5 py-1.5 text-[12px] font-extrabold text-white no-underline hover:bg-navy-dark">↓ Download</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="px-6 py-16 text-center">
                <div class="text-[13.5px] font-bold text-ink-2">No certificate yet</div>
                <p class="mx-auto mt-1 max-w-[360px] text-[12.5px] text-muted">
                    Your certificate appears here after you complete SIWES and the office issues it.
                    You can verify a certificate at <code>/verify/certificate</code>.
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>
