<?php
/** @var array $values */
$inputCls = 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-2.5 text-[13.5px] placeholder:text-muted-2 focus:border-navy focus:bg-white focus:outline-none';
$labelCls = 'mb-1.5 block text-[12.5px] font-bold text-ink-2';
$values = $values ?? [];
$sig = $values['signature_path'] ?? null;
$stamp = $values['stamp_path'] ?? null;
?>
<div class="acu-fade grid gap-5 lg:grid-cols-2">

    <!-- Text details -->
    <form method="post" action="/manage/letterhead" class="rounded-[20px] border border-line bg-white">
        <?= csrf_field() ?>
        <div class="border-b border-line-soft px-6 py-4">
            <div class="text-[15px] font-extrabold">Director & unit</div>
            <p class="mt-0.5 text-[12px] text-muted">Printed under the signature line on every letter</p>
        </div>
        <div class="grid gap-4 px-6 py-5">
            <div>
                <label class="<?= $labelCls ?>">Director's name</label>
                <input name="director_name" value="<?= e($values['director_name'] ?? '') ?>" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Professional credentials</label>
                <input name="director_credentials" value="<?= e($values['director_credentials'] ?? '') ?>" placeholder="MNSE, COREN REG." class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Unit name</label>
                <input name="unit_name" value="<?= e($values['unit_name'] ?? '') ?>" class="<?= $inputCls ?>">
            </div>
            <div>
                <label class="<?= $labelCls ?>">Vision of the SIWES unit</label>
                <textarea name="vision_statement" rows="3" class="<?= $inputCls ?>"><?= e($values['vision_statement'] ?? '') ?></textarea>
            </div>
            <div>
                <label class="<?= $labelCls ?>">Mission statement of the ACU SIWES unit</label>
                <textarea name="mission_statement" rows="3" class="<?= $inputCls ?>"><?= e($values['mission_statement'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="flex justify-end border-t border-line-soft px-6 py-4">
            <button type="submit" class="cursor-pointer rounded-xl bg-navy px-5 py-2.5 text-[13.5px] font-extrabold text-white hover:bg-navy-dark">Save details</button>
        </div>
    </form>

    <!-- Images -->
    <div class="rounded-[20px] border border-line bg-white">
        <div class="border-b border-line-soft px-6 py-4">
            <div class="text-[15px] font-extrabold">Signature & stamp</div>
            <p class="mt-0.5 text-[12px] text-muted">PNG with a transparent background looks best. Max 2 MB each.</p>
        </div>

        <div class="grid gap-5 px-6 py-5">
            <?php foreach ([
                ['kind' => 'signature', 'label' => "Director's signature", 'path' => $sig, 'height' => 'h-16'],
                ['kind' => 'stamp', 'label' => 'Official stamp', 'path' => $stamp, 'height' => 'h-24'],
            ] as $item): ?>
                <div class="rounded-xl border border-line-soft p-4">
                    <div class="mb-3 text-[12.5px] font-extrabold"><?= e($item['label']) ?></div>
                    <div class="mb-3 flex items-center justify-center rounded-lg bg-canvas-3 p-3">
                        <?php if (!empty($item['path'])): ?>
                            <img src="/<?= e(ltrim($item['path'], '/')) ?>" alt="<?= e($item['label']) ?>" class="max-w-full <?= e($item['height']) ?> object-contain">
                        <?php else: ?>
                            <div class="py-6 text-[12px] text-muted-2">No image uploaded</div>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="post" action="/manage/letterhead/image" enctype="multipart/form-data" class="flex flex-1 flex-wrap items-center gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="kind" value="<?= e($item['kind']) ?>">
                            <input type="file" name="image" accept=".png,.jpg,.jpeg" required
                                   class="min-w-0 flex-1 cursor-pointer rounded-lg border border-dashed border-line-2 bg-canvas-3 px-3 py-2 text-[11.5px] file:mr-2 file:cursor-pointer file:rounded file:border-0 file:bg-navy file:px-2.5 file:py-1 file:text-[11px] file:font-bold file:text-white">
                            <button type="submit" class="cursor-pointer rounded-lg bg-navy px-3 py-2 text-[12px] font-extrabold text-white hover:bg-navy-dark">Upload</button>
                        </form>
                        <?php if (!empty($item['path'])): ?>
                            <form method="post" action="/manage/letterhead/image/remove" class="m-0"
                                  onsubmit="return confirm('Remove this image?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="kind" value="<?= e($item['kind']) ?>">
                                <button type="submit" class="cursor-pointer rounded-lg border border-line px-3 py-2 text-[12px] font-bold text-[#b42318] hover:bg-[#fee4e2]">Remove</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="rounded-xl border border-line-soft bg-canvas-3 p-4 text-[12px] leading-relaxed text-muted">
                <b class="text-ink-2">How they appear:</b> the signature is printed above the name line, and the stamp is
                overlaid on the letterhead beside it. The attachment letter, the ITF Form 8 and the certificate all use
                these images.
            </div>
        </div>
    </div>
</div>
