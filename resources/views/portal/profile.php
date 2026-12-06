<?php
/**
 * Student profile: identity details and passport photograph.
 *
 * @var object $user
 * @var string $programme
 */
$passport = $user->passportPath();
// The profile card below already shows the photo, so the small header avatar
// would be a duplicate.
$hidePageAvatar = true;
$matric = $user->matricNumber();
$fullName = $user->fullName();
$dept = $user->department();
$initials = $user->initials();

$labelCls = 'mb-1 block text-[11.5px] font-bold uppercase tracking-[0.05em] text-muted-2';
$valueCls = 'text-[13.5px] font-semibold text-ink';
$rowCls = 'border-b border-line-soft py-3 last:border-0';
?>
<div class="acu-fade grid gap-5 xl:[grid-template-columns:repeat(12,minmax(0,1fr))]">

    <?php /* ------------------------------------------------- passport card */ ?>
    <div class="h-fit rounded-[20px] border border-line bg-white p-6 text-center xl:col-span-4">
        <div class="relative mx-auto h-[96px] w-[96px]">
            <?php if ($passport): ?>
                <img src="/portal/passport?v=<?= e(substr(md5($passport), 0, 8)) ?>" alt="Passport photograph"
                     class="h-full w-full rounded-full border-4 border-white object-cover shadow-[0_8px_24px_-10px_rgba(16,24,40,.4)] ring-1 ring-line">
            <?php else: ?>
                <div class="flex h-full w-full items-center justify-center rounded-full bg-navy-light text-[26px] font-extrabold text-navy ring-1 ring-line">
                    <?= e($initials) ?>
                </div>
            <?php endif; ?>
        </div>

        <h2 class="mt-4 truncate text-[16px] font-extrabold"><?= e($fullName) ?></h2>
        <p class="mt-0.5 font-mono text-[12px] text-muted-2"><?= e($matric ?: 'No matric number') ?></p>
        <div class="mt-1">
            <span class="inline-block rounded-full bg-navy-light px-2.5 py-0.5 text-[10.5px] font-extrabold uppercase tracking-wide text-navy">
                <?= e($programme) ?>
            </span>
        </div>

        <form id="acuPassportForm" method="post" action="/portal/profile/passport" enctype="multipart/form-data" class="hidden">
            <?= csrf_field() ?>
            <input type="file" name="passport" id="acuPassportInput" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
        </form>

        <div class="mt-5">
            <button type="button" id="acuPassportBtn" onclick="document.getElementById('acuPassportInput').click()"
                    class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-navy px-4 py-2.5 text-[12.5px] font-extrabold text-white hover:bg-navy-dark">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 8h3l1.5-2h7L17 8h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/>
                    <circle cx="12" cy="13.5" r="3.2"/>
                </svg>
                <?= $passport ? 'Change photo' : 'Upload photo' ?>
            </button>
        </div>

        <p id="acuPassportError" class="mt-2 hidden rounded-lg bg-[#fee4e2] px-2.5 py-1.5 text-[11.5px] font-semibold text-[#b42318]"></p>
        <p id="acuPassportStatus" class="mt-2 hidden rounded-lg bg-okc-bg px-2.5 py-1.5 text-[11.5px] font-semibold text-okc-text"></p>
        <p class="mt-2 text-[11px] leading-relaxed text-muted-2">
            JPG or PNG, up to 2 MB. A clear head-and-shoulders photo works best — it appears in the portal header.
        </p>
    </div>

    <?php /* ----------------------------------------------------- details */ ?>
    <div class="grid gap-5 xl:col-span-8">
        <div class="rounded-[20px] border border-line bg-white">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line-soft px-6 py-4">
                <div>
                    <div class="text-[14px] font-extrabold">Personal details</div>
                    <p class="mt-0.5 text-[12px] text-muted">Contact the SIWES office to correct anything here.</p>
                </div>
                <a href="/portal/biodata"
                   class="rounded-xl border border-line px-3.5 py-2 text-[12px] font-extrabold text-ink-2 no-underline hover:border-navy hover:text-navy">
                    Edit details
                </a>
            </div>
            <div class="grid gap-x-8 px-6 py-2 sm:grid-cols-2">
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Full name</div>
                    <div class="<?= $valueCls ?>"><?= e($fullName) ?></div>
                </div>
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Matric number</div>
                    <div class="<?= $valueCls ?> font-mono"><?= e($matric ?: '—') ?></div>
                </div>
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Email</div>
                    <div class="<?= $valueCls ?> break-all"><?= e($user->email ?? '—') ?></div>
                </div>
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Phone</div>
                    <div class="<?= $valueCls ?>"><?= e($user->phone ?? '—') ?></div>
                </div>
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Department</div>
                    <div class="<?= $valueCls ?>"><?= e($dept?->name ?? '—') ?></div>
                </div>
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Faculty</div>
                    <div class="<?= $valueCls ?>"><?= e($user->faculty ?: ($dept?->faculty ?: '—')) ?></div>
                </div>
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Level</div>
                    <div class="<?= $valueCls ?>"><?= e($user->level ?: '—') ?></div>
                </div>
                <div class="<?= $rowCls ?>">
                    <div class="<?= $labelCls ?>">Programme</div>
                    <div class="<?= $valueCls ?>"><?= e($programme) ?></div>
                </div>
            </div>
        </div>

        <div class="rounded-[20px] border border-line bg-white p-6">
            <div class="flex items-start gap-3">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-navy-light text-[13px] font-extrabold text-navy">i</span>
                <div class="min-w-0">
                    <div class="text-[13.5px] font-extrabold">Where your photograph appears</div>
                    <p class="mt-1 text-[12px] leading-relaxed text-muted">
                        Your passport shows in the header menu on every portal page, on your identity card and on
                        letters the office issues for you. Until you upload one, your initials are shown instead.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var MAX_BYTES = 2 * 1024 * 1024;
    var ALLOWED   = ['image/jpeg', 'image/png'];

    var input  = document.getElementById('acuPassportInput');
    var form   = document.getElementById('acuPassportForm');
    var btn    = document.getElementById('acuPassportBtn');
    var errBox = document.getElementById('acuPassportError');
    var okBox  = document.getElementById('acuPassportStatus');
    if (!input || !form || !btn) return;

    function showError(msg) {
        okBox.classList.add('hidden');
        errBox.textContent = msg;
        errBox.classList.remove('hidden');
    }

    function showStatus(msg) {
        errBox.classList.add('hidden');
        okBox.innerHTML = msg;
        okBox.classList.remove('hidden');
    }

    input.addEventListener('change', function () {
        errBox.classList.add('hidden');
        okBox.classList.add('hidden');

        var file = input.files && input.files[0];
        if (!file) return;

        /* Front-side checks — the server repeats every one of them. */
        if (ALLOWED.indexOf(file.type) === -1) {
            showError('That file is not a JPG or PNG image. Choose a photo instead.');
            input.value = '';
            return;
        }
        if (file.size > MAX_BYTES) {
            showError('That image is ' + (file.size / 1048576).toFixed(1) + ' MB. Use one under 2 MB.');
            input.value = '';
            return;
        }
        if (file.size === 0) {
            showError('That file is empty. Choose another photo.');
            input.value = '';
            return;
        }

        btn.disabled = true;
        btn.classList.add('opacity-60');
        showStatus('Uploading…');
        form.submit();
    });
})();
</script>
