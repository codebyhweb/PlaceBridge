<form method="post" action="/manage/signin" novalidate>
    <?= csrf_field() ?>

    <?php if ($err = errors('email')): ?>
        <div class="mb-4 rounded-xl bg-dangc-bg px-4 py-3 text-[13px] font-semibold text-dangc"><?= e($err) ?></div>
    <?php endif; ?>

    <div class="mb-4">
        <label for="email" class="mb-1.5 block text-[13px] font-bold text-ink-2">Staff email</label>
        <input id="email" name="email" type="email" value="<?= e(old('email')) ?>" autocomplete="username" required autofocus
               class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
    </div>

    <div class="mb-5">
        <label for="password" class="mb-1.5 block text-[13px] font-bold text-ink-2">Password</label>
        <?= pw_field('password', [
            'autocomplete' => 'current-password',
            'required'     => true,
            'class'        => 'w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy',
        ]) ?>
        <?php if ($err = errors('password')): ?><div class="mt-1.5 text-[12.5px] font-semibold text-dangc"><?= e($err) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3 text-[14.5px] font-extrabold text-white hover:bg-navy-dark">
        Sign in to management
    </button>
</form>
<p class="mt-4 text-center text-[12.5px] text-muted">Access is restricted to SIWES Office and Bursary staff.</p>
