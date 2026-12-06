<?php

namespace app\services;

use app\models\ActivityLog;
use app\models\CertificateRegistry;
use app\models\Placement;
use app\models\User;

/**
 * Certificates of completion of SIWES. Issued by the office once the student
 * has finished; printable/downloadable by the student; verifiable publicly by
 * code.
 */
class CertificateService
{
    /**
     * Issue (or return the existing) completion certificate for a student in a
     * session. Idempotent so the office can click twice without duplicates.
     */
    public static function issue(User $student, ?Placement $placement, string $session, int $adminId, string $type = 'SIWES_COMPLETION'): CertificateRegistry
    {
        $existing = CertificateRegistry::existing($student->id, $session, $type);
        if ($existing) {
            return $existing;
        }

        $cert = new CertificateRegistry();
        $cert->certificate_number = CertificateRegistry::nextNumber();
        $cert->verify_code = self::uniqueVerifyCode();
        $cert->user_id = $student->id;
        $cert->placement_id = $placement?->id;
        $cert->certificate_type = $type;
        $cert->programme = (string) ($student->programme_name ?: ($student->department()?->name ?? ''));
        $cert->session = $session;
        $cert->organisation_name = $placement?->company_name;
        $cert->start_date = $placement?->start_date;
        $cert->end_date = $placement?->end_date;
        $cert->issued_by = $adminId > 0 ? $adminId : null;
        $cert->issued_at = date('Y-m-d H:i:s');
        $cert->save();

        ActivityLog::log(
            'certificate.issued',
            'Certificate ' . $cert->certificate_number . ' issued for ' . $student->fullName(),
            'certificate',
            (int) $cert->id
        );
        return $cert;
    }

    public static function revoke(int $id, string $reason, int $adminId): bool
    {
        $cert = CertificateRegistry::find($id);
        if (!$cert) {
            return false;
        }
        $cert->revoked_at = date('Y-m-d H:i:s');
        $cert->revoke_reason = $reason;
        $cert->save();
        ActivityLog::log('certificate.revoked', 'Certificate ' . $cert->certificate_number . ' revoked: ' . $reason, 'certificate', (int) $cert->id);
        return true;
    }

    public static function html(CertificateRegistry $cert, User $student): string
    {
        $crest = \app\support\Pdf::dataUri('assets/img/icon-512.png');
        $name = htmlspecialchars(strtoupper($student->fullName()), ENT_QUOTES, 'UTF-8');
        $programme = htmlspecialchars((string) ($cert->programme ?? '—'), ENT_QUOTES, 'UTF-8');
        $org = htmlspecialchars((string) ($cert->organisation_name ?? '—'), ENT_QUOTES, 'UTF-8');
        $session = htmlspecialchars((string) ($cert->session ?? '—'), ENT_QUOTES, 'UTF-8');
        $number = htmlspecialchars($cert->certificate_number, ENT_QUOTES, 'UTF-8');
        $code = htmlspecialchars($cert->verify_code, ENT_QUOTES, 'UTF-8');
        $period = ($cert->start_date ? date('j M Y', strtotime((string) $cert->start_date)) : '—')
            . ' to ' . ($cert->end_date ? date('j M Y', strtotime((string) $cert->end_date)) : '—');
        $sig = '';
        $sigPath = Letterhead::signaturePath();
        if ($sigPath !== null) {
            $sig = '<img src="' . \app\support\Pdf::dataUri($sigPath) . '" style="height:42px;">';
        }

        return \app\support\Pdf::document(
            '<div class="center" style="border:6px double #1b2a6b;padding:26px 22px;">
                ' . ($crest !== '' ? '<img src="' . $crest . '" style="width:78px;height:78px;">' : '') . '
                <div class="h1" style="color:#1b2a6b;">AJAYI CROWTHER UNIVERSITY, OYO</div>
                <div class="muted" style="letter-spacing:1px;">STUDENTS INDUSTRIAL WORK EXPERIENCE SCHEME UNIT</div>
                <div style="height:16px;"></div>
                <div class="h1" style="font-size:24px;letter-spacing:2px;">CERTIFICATE OF COMPLETION</div>
                <div class="muted">This is to certify that</div>
                <div style="font-size:22px;font-weight:bold;margin:10px 0;">' . $name . '</div>
                <div class="muted">Matric No. ' . htmlspecialchars($student->matricNumber(), ENT_QUOTES, 'UTF-8') . '</div>
                <div style="margin:12px 0;">has satisfactorily completed the <b>' . $programme . '</b> training programme at</div>
                <div style="font-size:15px;font-weight:bold;">' . $org . '</div>
                <div class="muted">for the ' . $session . ' academic session (' . $period . ').</div>
                <div style="height:24px;"></div>
                <table><tr>
                    <td style="width:50%;text-align:left;">' . $sig . '<div class="rule" style="width:180px;"></div><b>' . htmlspecialchars(Letterhead::get('director_name'), ENT_QUOTES, 'UTF-8') . '</b><div class="muted">Director, SIWES</div></td>
                    <td style="width:50%;text-align:right;" class="muted">Certificate No.<br><b>' . $number . '</b><br>Verify code: <b>' . $code . '</b></td>
                </tr></table>
            </div>',
            ['title' => 'Certificate ' . $cert->certificate_number]
        );
    }

    public static function download(CertificateRegistry $cert, User $student): void
    {
        \app\support\Pdf::stream(self::html($cert, $student), 'SIWES-Certificate-' . preg_replace('/[^A-Za-z0-9]+/', '-', $cert->certificate_number) . '.pdf', 'attachment');
    }

    private static function uniqueVerifyCode(): string
    {
        for ($i = 0; $i < 8; $i++) {
            $code = CertificateRegistry::verifyCode();
            if (!CertificateRegistry::findByCode($code)) {
                return $code;
            }
        }
        return CertificateRegistry::verifyCode(12);
    }
}
