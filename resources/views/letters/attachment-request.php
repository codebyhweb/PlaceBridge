<?php
/**
 * The attachment-request letter body.
 *
 * Expects:
 *   $letter   array|object  one attachment_letters row
 *   $student  \app\models\User
 *   $forPdf   bool          true when rendering for dompdf
 */

$L = is_object($letter) ? (array) $letter : $letter;

$studentName = strtoupper(trim(($student->last_name ?? '') . ', ' . ($student->first_name ?? '') . ' ' . ($student->middle_name ?? '')));
$matric      = (string) ($student->matricNumber());
$dept        = $student->department()?->name ?? '—';

$letterDate = !empty($L['letter_date']) ? strtotime((string) $L['letter_date']) : time();
$daySuffix  = function (int $d): string {
    if ($d >= 11 && $d <= 13) {
        return 'th';
    }
    return ['th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th'][$d % 10] ?? 'th';
};
$dateLine = date('j', $letterDate) . $daySuffix((int) date('j', $letterDate)) . ' ' . date('F, Y', $letterDate);

$months   = max(1, (int) ($L['duration_months'] ?? 3));
$monthsInWords = ['zero', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve'];
$monthWord = $monthsInWords[$months] ?? (string) $months;

$organisation = $L['organisation_name'] ?? '';
$address      = trim((string) ($L['organisation_address'] ?? ''));
$city         = trim((string) ($L['organisation_city'] ?? ''));
$attention    = trim((string) ($L['attention'] ?? ''));

$root   = \core\Application::$ROOT_DIR ?? dirname(__DIR__, 2);
$crest  = $root . '/assets/img/icon-512.png';

// Letterhead configuration (Director, signature, stamp, vision) from Settings.
$letterhead = \app\services\Letterhead::all();
$lhDirectorName  = (string) ($letterhead['director_name'] ?? 'ENGR. ADEYEMI, Festus Oluwasogo');
$lhDirectorCreds = (string) ($letterhead['director_credentials'] ?? 'MNSE, COREN REG.');
$lhVision        = (string) ($letterhead['vision_statement'] ?? '');

/** Convert a stored relative image path into a data URI for dompdf/print. */
$lhImage = static function (?string $rel) use ($root): string {
    if ($rel === null || $rel === '') {
        return '';
    }
    $abs = $root . '/' . ltrim($rel, '/');
    if (!is_file($abs)) {
        return '';
    }
    $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
    $mime = $ext === 'png' ? 'image/png' : ($ext === 'svg' ? 'image/svg+xml' : 'image/jpeg');
    return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($abs));
};
$lhSignature = $lhImage($letterhead['signature_path'] ?? null);
$lhStamp     = $lhImage($letterhead['stamp_path'] ?? null);

// $scale grows every type size, line-height and tracking together so the letter
// can be fitted to the full A4 page. Set by LetterRenderer::body().
$s = isset($scale) ? max(0.5, min(3.0, (float) $scale)) : 1.0;

/** Format a scaled point size, e.g. pt(10.6). */
$pt = static fn (float $v): string => rtrim(rtrim(number_format($v * $s, 2, '.', ''), '0'), '.') . 'pt';
?>
<style>
  /* NOTE: dompdf emits a separate text run per character when letter-spacing is
     large, which looks like broken fonts. Tracking is kept small and scaled. */
  /* width/overflow keep every rule and table row inside the printable box; dompdf
     otherwise lets a full-width child bleed past the sheet's right padding. */
  .acu-letter { font-family: 'Times New Roman', Times, serif; font-size: <?= $pt(10.6) ?>; line-height: 1.4; color: #111; width: 100%; overflow: hidden; }
  .acu-letter .top-titles { text-align: center; }
  .acu-letter .uni-name { font-size: <?= $pt(20) ?>; font-weight: 700; color: #1b2a6b; line-height: 1.05; letter-spacing: <?= round(0.3 * $s, 2) ?>px; }
  .acu-letter .unit-name { font-size: <?= $pt(11) ?>; font-weight: 700; color: #b3282f; margin-top: 0; letter-spacing: <?= round(0.6 * $s, 2) ?>px; }
  .acu-letter .crest-row { text-align: center; margin-top: 2px; }
  .acu-letter .crest-row .crest { width: 96px; max-width: 100%; height: auto; display: block; margin: 0 auto; }
  /* Header columns: dompdf ignores display:flex (downgrades it to block), which
     stacked the columns and let the body text overflow the page margin. A real
     table is the layout model dompdf renders reliably. */
  .acu-letter .lh-top { display: table; width: 100%; table-layout: fixed; margin-top: 0; }
  .acu-letter .lh-top > div { display: table-cell; vertical-align: top; }
  .acu-letter .lh-left { width: 27%; font-size: <?= $pt(9.2) ?>; line-height: 1.45; color: #111; }
  .acu-letter .lh-left .name { font-weight: 700; font-size: <?= $pt(9.8) ?>; letter-spacing: <?= round(0.3 * $s, 2) ?>px; }
  .acu-letter .lh-left .creds { color: #7a1420; font-size: <?= $pt(8.2) ?>; font-style: italic; letter-spacing: <?= round(0.3 * $s, 2) ?>px; }
  .acu-letter .lh-mid { width: 32%; text-align: center; padding: 0 4px; }
  .acu-letter .lh-mid .crest { display: block; margin: 0 auto; }
  .acu-letter .lh-right { width: 30%; text-align: right; font-size: <?= $pt(9.2) ?>; line-height: 1.45; }
  .acu-letter .vision-title { font-size: <?= $pt(8) ?>; font-weight: 700; margin-top: <?= round(14 * $s) ?>px; letter-spacing: <?= round(0.6 * $s, 2) ?>px; }
  .acu-letter .vision-text { font-size: <?= $pt(7.6) ?>; font-style: italic; line-height: 1.3; color: #333; margin-top: 1px; }
  .acu-letter .rule-thick { border-top: 2px solid #111; margin-top: 4px; width: 100%; }
  .acu-letter .rule-thin { border-top: 1px solid #111; margin-top: 2px; width: 100%; }
  .acu-letter .ref-row { display: table; width: 100%; table-layout: fixed; margin-top: 7px; font-size: <?= $pt(10.4) ?>; }
  .acu-letter .ref-row > div { display: table-cell; }
  .acu-letter .ref-row > div:last-child { text-align: right; }
  .acu-letter .addressee { margin-top: 12px; font-size: <?= $pt(10.4) ?>; line-height: 1.45; }
  .acu-letter .addressee .to-name { font-weight: 700; }
  .acu-letter .quote-note { margin-top: 12px; font-style: italic; font-size: <?= $pt(10) ?>; }
  .acu-letter .salutation { margin-top: 10px; }
  .acu-letter .subject { margin-top: 8px; font-weight: 700; text-transform: uppercase; letter-spacing: <?= round(0.3 * $s, 2) ?>px; }
  .acu-letter .fieldrow { display: table; width: 100%; table-layout: fixed; margin-top: 5px; font-size: <?= $pt(10.6) ?>; }
  .acu-letter .fieldrow > div { display: table-cell; }
  .acu-letter .fieldrow .k { width: <?= round(105 * $s) ?>px; font-weight: 700; }
  .acu-letter .fieldrow .v { font-weight: 700; }
  .acu-letter p.body { margin: 6px 0 0; text-align: justify; line-height: 1.5; }
  .acu-letter .thanks { margin-top: 5px; }
  .acu-letter .sign-block { margin-top: 4px; }
  .acu-letter .sign-space { height: <?= round(38 * $s) ?>px; }
  .acu-letter .sign-line { width: <?= round(300 * $s) ?>px; border-bottom: 1px solid #111; height: <?= round(12 * $s) ?>px; }
  .acu-letter .sign-name { margin-top: 5px; font-weight: 700; font-size: <?= $pt(10.6) ?>; }
  .acu-letter .sign-creds { font-size: <?= $pt(8.4) ?>; letter-spacing: <?= round(0.3 * $s, 2) ?>px; }
  .acu-letter .stamp { color: #1c2f7a; font-size: <?= $pt(8) ?>; font-style: italic; margin-top: 4px; }
  .acu-letter .sign-image { display: block; height: <?= round(46 * $s) ?>px; width: auto; max-width: <?= round(230 * $s) ?>px; object-fit: contain; margin: 0 0 -2px <?= round(8 * $s) ?>px; }
  .acu-letter .stamp-wrap { position: relative; margin-top: 4px; }
  .acu-letter .stamp-image { position: absolute; left: <?= round(70 * $s) ?>px; top: <?= round(-30 * $s) ?>px; height: <?= round(86 * $s) ?>px; width: auto; opacity: 0.85; }
</style>

<div class="acu-letter">

    <div class="top-titles">
        <div class="uni-name">AJAYI CROWTHER UNIVERSITY, OYO</div>
        <div class="unit-name">STUDENTS INDUSTRIAL WORKS EXPERIENCE SCHEME UNIT</div>
    </div>

    <?php if (is_file($crest)): ?>
        <div class="crest-row">
            <img class="crest" src="data:image/png;base64,<?= base64_encode((string) file_get_contents($crest)) ?>" alt="">
        </div>
    <?php endif; ?>

    <div class="lh-top">
        <div class="lh-left">
            <div class="name"><?= e($lhDirectorName) ?></div>
            <div class="creds"><?= e($lhDirectorCreds) ?></div>
        </div>

        <div class="lh-mid">
            <div class="vision-title">VISION</div>
            <div class="vision-text">
                <?= e($lhVision) ?>
            </div>
        </div>

        <div class="lh-right">
            <div>P. M. B. 1066, Oyo</div>
            <div>Oyo State, Nigeria.</div>
            <div>Tel: 234-8132449690</div>
            <div>Email: fo.adeyemi@acu.edu.ng</div>
            <div style="margin-top:3px;">Website: www.acu.edu.ng</div>
            <div>Facebook: facebook.com/acu.oyo</div>
            <div>Twitter: @acuoyo</div>
        </div>
    </div>

    <div class="rule-thick"></div>
    <div class="rule-thin"></div>

    <div class="ref-row">
        <div><b>Ref:</b> <?= e($L['reference'] ?? '') ?></div>
        <div><?= e($dateLine) ?></div>
    </div>

    <?php /* The organisation being written to heads the letter. */ ?>
    <?php if ($organisation !== ''): ?>
        <?php
        // The student chooses who the letter is directed to. Only when they left
        // it blank do we fall back to the organisation's generic salutation —
        // never to a hard-coded officer such as "Human Resources Manager".
        $attnLine = trim($attention);
        if ($attnLine !== '' && !preg_match('/^(the|mr|mrs|ms|dr|engr|prof|alhaji|chief|hon)\b/i', $attnLine)) {
            $attnLine = 'The ' . $attnLine;
        }
        ?>
        <div class="addressee">
            <?php if ($attnLine !== ''): ?>
                <span class="to-name"><?= e($attnLine) ?>,</span>
                <br>
            <?php endif; ?>
            <span class="to-name"><?= e($organisation) ?></span>
            <?php if ($address !== ''): ?><br><?= nl2br(e($address)) ?><?php endif; ?>
            <?php if ($city !== ''): ?><br><?= e($city) ?><?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="quote-note">
        <u>When replying, please quote our reference: <b><?= e($L['reference'] ?? '') ?></b></u>
    </div>

    <div class="salutation"><b>Sir/Madam,</b></div>

    <div class="subject">REQUEST FOR INDUSTRIAL ATTACHMENT (IT) PLACEMENT</div>

    <div class="fieldrow">
        <div class="k">NAME:</div>
        <div class="v"><?= e($studentName) ?></div>
    </div>
    <div class="fieldrow">
        <div class="k">MATRIC NO:</div>
        <div class="v"><?= e($matric) ?> &nbsp;&nbsp;&nbsp; <?= e(strtoupper($dept)) ?></div>
    </div>

    <?php if (!empty($L['body_override'])): ?>
        <?= $L['body_override'] ?>
    <?php else: ?>
        <p class="body">
            I write to enlist the involvement of your renowned organization/industry
            <?= $organisation !== '' ? '( <b>' . e($organisation) . '</b> ) ' : '' ?>
            in the educational process of preparing our students for the world of work after graduation.
        </p>

        <p class="body">
            Ajayi Crowther University, Oyo established by the church of Nigeria (Anglican Communion) was
            granted license to operate as a private university on 7<sup>th</sup> January, 2005. The vision of the
            university is to be a top-class institution in scholarship and generation of knowledge that
            drives the society.
        </p>

        <p class="body">
            Our students are expected to participate in the Students' Industrial Work Experience Scheme
            (SIWES) as stipulated by the National Universities Commission (N.U.C.) as part of the
            requirement for the award of Bachelor's Degree in their programme.
        </p>

        <p class="body">
            The scheme (SIWES) which is expected to last for <?= e($monthWord) ?> (<?= $months ?>) month<?= $months === 1 ? '' : 's' ?>
            meant to expose students to work methods and enrich their experience in acceptable methods of handling real work situation that may not be
            available in classrooms. While in training, the students shall be supervised jointly by the staff of
            your organization/industry, the Industrial Training Fund (ITF) and the staff of Ajayi Crowther
            University, Oyo.
        </p>
    <?php endif; ?>

    <p class="thanks">Thank you.</p>

    <div style="margin-top:10px;">Yours sincerely,</div>

    <div class="sign-block">
        <div class="sign-space"></div>
        <?php if ($lhSignature !== ''): ?>
            <img class="sign-image" src="<?= $lhSignature ?>" alt="Signature">
        <?php endif; ?>
        <div class="sign-line"></div>
        <div class="sign-name"><?= e($lhDirectorName) ?></div>
        <div class="sign-creds">(<b><?= e($lhDirectorCreds) ?></b>)</div>
        <div class="stamp-wrap">
            <div class="stamp">SIWES Unit &mdash; Ajayi Crowther University, Oyo</div>
            <?php if ($lhStamp !== ''): ?>
                <img class="stamp-image" src="<?= $lhStamp ?>" alt="Official stamp">
            <?php endif; ?>
        </div>
    </div>
</div>
