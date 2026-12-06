<?php
$steps = [
    ['n' => 1, 'title' => 'Orientation programme', 'body' => 'The SIWES office opens the year with a programme briefing for all participating students.'],
    ['n' => 2, 'title' => 'Submission of student details', 'body' => 'Each departmental coordinator submits names, matric numbers and the SIWES/SWEP duration.'],
    ['n' => 3, 'title' => 'Logbook payment', 'body' => 'Pay into the ACU SIWES account, then take the receipt to the bursary for confirmation.'],
    ['n' => 4, 'title' => 'Issuance of documents', 'body' => 'Download your logbook, SCA form, ITF Form 8 and other documents from your portal.'],
    ['n' => 5, 'title' => 'Commencement of training', 'body' => 'Industrial training begins at your approved placement organisation.'],
    ['n' => 6, 'title' => 'Industrial visitation', 'body' => 'SIWES officers visit and monitor students throughout the attachment period.'],
    ['n' => 7, 'title' => 'Defence & assessment', 'body' => 'Present your SIWES experience before the panel to be scored and graded.'],
    ['n' => 8, 'title' => 'Collation of reports', 'body' => 'Submit your SIWES report and supporting records for review and archiving.'],
    ['n' => 9, 'title' => 'Completion', 'body' => 'The office collates final records and issues your certificate of completion.'],
];
?>
<section class="mx-auto max-w-[1080px] px-6 pb-12 pt-16 text-center">
    <span class="inline-block rounded-full bg-gold-soft px-3 py-1 text-[11.5px] font-extrabold uppercase tracking-[0.08em] text-gold-dark">
        Ajayi Crowther University · SIWES Office
    </span>
    <h1 class="mx-auto mt-5 max-w-[720px] text-[clamp(1.75rem,4.4vw,2.85rem)] font-extrabold leading-[1.12] tracking-tight">
        Run the annual SIWES programme<br><span class="text-navy">from orientation to completion.</span>
    </h1>
    <p class="mx-auto mb-8 mt-4 max-w-[62ch] text-[16px] leading-relaxed text-muted">
        Acuplace tracks every student through the nine official SIWES activities — submissions,
        logbook payments, bursary confirmation, document issuance, visitation, defence and final reports.
    </p>
    <div class="flex flex-wrap justify-center gap-2.5">
        <a href="/login" class="rounded-xl bg-navy px-5 py-3 text-[14.5px] font-extrabold text-white no-underline hover:bg-navy-dark">Student sign in</a>
        <a href="/manage/signin" class="rounded-xl px-5 py-3 text-[14.5px] font-bold text-muted no-underline hover:text-navy">Management portal</a>
    </div>
</section>

<section class="mx-auto max-w-[1080px] px-6 py-12">
    <div class="mb-7 max-w-[56ch]">
        <h2 class="text-[23px] font-extrabold">The nine yearly activities</h2>
        <p class="mt-1 text-[14px] text-muted">Every stage is logged, so the office always knows where each student stands.</p>
    </div>
    <div class="grid gap-4 [grid-template-columns:repeat(auto-fit,minmax(min(270px,100%),1fr))]">
        <?php foreach ($steps as $step): ?>
            <article class="rounded-[13px] border border-line bg-white p-[18px] transition hover:border-navy">
                <span class="mb-2.5 inline-grid h-[26px] w-[26px] place-items-center rounded-[7px] bg-navy-light text-[12.5px] font-extrabold text-navy"><?= $step['n'] ?></span>
                <h3 class="text-[15px] font-extrabold"><?= e($step['title']) ?></h3>
                <p class="mt-1 text-[13px] leading-relaxed text-muted"><?= e($step['body']) ?></p>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<section class="mx-auto max-w-[1080px] px-6 py-12">
    <div class="grid items-start gap-8 lg:grid-cols-2 max-[820px]:grid-cols-1">
        <div>
            <h2 class="text-[23px] font-extrabold">Built for three audiences</h2>
            <p class="mt-2 text-[14px] leading-relaxed text-muted">
                Students follow their own progress. The SIWES office, bursary and departmental
                coordinators work from a single console with role-based access.
            </p>
        </div>
        <div class="grid gap-3.5">
            <div class="rounded-[13px] border border-line bg-white p-[18px]">
                <h3 class="mb-2 text-[15px] font-extrabold text-navy">Students</h3>
                <ul class="grid gap-1.5 text-[13px] text-muted">
                    <li>Submit names, matric number and duration</li>
                    <li>Track payment and bursary confirmation</li>
                    <li>Keep a weekly logbook</li>
                    <li>See defence schedule and score</li>
                </ul>
            </div>
            <div class="rounded-[13px] border border-line bg-white p-[18px]">
                <h3 class="mb-2 text-[15px] font-extrabold text-navy">SIWES office</h3>
                <ul class="grid gap-1.5 text-[13px] text-muted">
                    <li>Approve clearances and payments</li>
                    <li>Publish logbooks, forms and guides to the portal</li>
                    <li>Record visits and defence scores</li>
                    <li>Collate reports and issue certificates</li>
                </ul>
            </div>
        </div>
    </div>
</section>
