<form method="post" action="/forgot-password" novalidate>
    <?= csrf_field() ?>

    <div class="mb-5">
        <label for="email" class="mb-1.5 block text-[13px] font-bold text-ink-2">Your email address</label>
        <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" required autofocus
               class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
        <?php if ($err = errors('email')): ?><div class="mt-1.5 text-[12.5px] font-semibold text-dangc"><?= e($err) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3 text-[14.5px] font-extrabold text-white hover:bg-navy-dark">
        Send reset link
    </button>
</form>
<p class="mt-4 text-center text-[13px] text-muted">Remembered it? <a href="/login" class="font-bold text-navy">Back to sign in</a></p>
