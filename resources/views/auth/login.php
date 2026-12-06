<form method="post" action="/login" novalidate>
    <?= csrf_field() ?>

    <?php if ($err = errors('identity')): ?>
        <div class="mb-4 rounded-xl bg-dangc-bg px-4 py-3 text-[13px] font-semibold text-dangc"><?= e($err) ?></div>
    <?php endif; ?>

    <div class="mb-5">
        <label for="identity" class="mb-1.5 block text-[13px] font-bold text-ink-2">Email or matriculation number</label>
        <input id="identity" name="identity" type="text" value="<?= e(old('identity')) ?>" autocomplete="username" required autofocus
               class="w-full rounded-xl border border-line-2 bg-canvas-3 px-3.5 py-3 text-[14.5px] focus:border-navy">
        <?php if ($err = errors('email')): ?><div class="mt-1.5 text-[12.5px] font-semibold text-dangc"><?= e($err) ?></div><?php endif; ?>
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

    <div class="mb-6 mt-1 flex flex-wrap items-center justify-between gap-x-4 gap-y-2 text-[13px]">
        <label class="flex cursor-pointer items-center gap-2 font-semibold text-muted">
            <input name="remember" type="checkbox" value="1" class="h-4 w-4 accent-navy">
            Keep me signed in
        </label>
        <a href="/forgot-password" class="font-bold text-navy">Forgot password?</a>
    </div>

    <button type="submit" class="w-full cursor-pointer rounded-xl bg-navy px-5 py-3.5 text-[14.5px] font-extrabold text-white hover:bg-navy-dark">
        Sign in to student portal
    </button>
</form>
