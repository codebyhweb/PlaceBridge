<?php

/** @var \core\Router $router */

use app\controllers\AuthController;
use app\controllers\HomeController;
use app\controllers\ManageController;
use app\controllers\PortalController;
use core\middlewares\CsrfMiddleware;

// Global CSRF protection for every state-changing request.
$router->use(new CsrfMiddleware(['/forgot-password']));

// ------------------------------------------------------------ public
$router->get('/', [HomeController::class, 'index']);

// ------------------------------------------------------------- auth
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'showForgot']);
$router->post('/forgot-password', [AuthController::class, 'forgot']);

// ------------------------------------------------------ student app
$router->get('/portal', [PortalController::class, 'dashboard']);
$router->get('/portal/dashboard', [PortalController::class, 'dashboard']);
$router->get('/portal/biodata', [PortalController::class, 'biodata']);
$router->post('/portal/biodata', [PortalController::class, 'saveBiodata']);

// First-login enrolment: session + programme type.
$router->get('/portal/enrol', [PortalController::class, 'enrol']);
$router->post('/portal/enrol', [PortalController::class, 'saveEnrol']);

// Student profile + passport photograph.
$router->get('/portal/profile', [PortalController::class, 'profile']);
$router->get('/portal/passport', [PortalController::class, 'passportImage']);
$router->post('/portal/profile/passport', [PortalController::class, 'uploadPassport']);
$router->post('/portal/profile/passport/remove', [PortalController::class, 'removePassport']);

$router->get('/portal/letters', [PortalController::class, 'letters']);
$router->post('/portal/letters', [PortalController::class, 'saveLetter']);
$router->get('/portal/letters/{uuid}', [PortalController::class, 'viewLetter']);
$router->get('/portal/letters/{uuid}/print', [PortalController::class, 'printLetter']);
$router->post('/portal/letters/{uuid}/delete', [PortalController::class, 'deleteLetter']);

$router->get('/portal/acceptance', [PortalController::class, 'acceptance']);
$router->post('/portal/acceptance', [PortalController::class, 'uploadAcceptance']);
$router->get('/portal/acceptance/{id}/file', [PortalController::class, 'viewAcceptance']);
$router->get('/portal/acceptance/{id}/download', [PortalController::class, 'downloadAcceptance']);
$router->post('/portal/acceptance/{id}/delete', [PortalController::class, 'deleteAcceptance']);

// Other programmes / placement + masters lists are published from the admin
// Programme directory screen; students no longer get their own list page.

$router->get('/portal/certificates', [PortalController::class, 'certificates']);
$router->get('/portal/certificates/{uuid}/download', [PortalController::class, 'certificateDownload']);

$router->get('/portal/clearance', [PortalController::class, 'clearance']);
$router->post('/portal/clearance', [PortalController::class, 'submitClearance']);
// Payment: page, online checkout (Paystack) + callback, and receipt download.
$router->get('/portal/payment', [PortalController::class, 'payment']);
$router->post('/portal/payment/online', [PortalController::class, 'payOnline']);
$router->get('/portal/payment/callback', [PortalController::class, 'payOnlineCallback']);
$router->get('/portal/payment/receipt/{id}', [PortalController::class, 'receipt']);
$router->get('/portal/documents', [PortalController::class, 'documents']);
$router->get('/portal/documents/{uuid}/download', [PortalController::class, 'downloadDocument']);
$router->get('/portal/placement', [PortalController::class, 'placement']);
$router->post('/portal/placement', [PortalController::class, 'savePlacement']);
$router->get('/portal/monitoring', [PortalController::class, 'monitoring']);
$router->get('/portal/monitoring/new', [PortalController::class, 'newLog']);
$router->get('/portal/monitoring/log/{id}', [PortalController::class, 'viewLog']);
$router->get('/portal/monitoring/log/{id}/edit', [PortalController::class, 'editLog']);
$router->post('/portal/monitoring/log/{id}', [PortalController::class, 'updateLog']);
$router->post('/portal/monitoring', [PortalController::class, 'saveLog']);
$router->get('/portal/monitoring/log/{id}/attachment', [PortalController::class, 'viewLogAttachment']);
$router->get('/portal/defence', [PortalController::class, 'defence']);
$router->get('/portal/report', [PortalController::class, 'report']);
$router->post('/portal/report', [PortalController::class, 'submitReport']);
$router->get('/portal/attendance', [PortalController::class, 'attendance']);
$router->get('/portal/announcements', [PortalController::class, 'announcements']);
$router->get('/portal/support', [PortalController::class, 'support']);
$router->post('/portal/support', [PortalController::class, 'submitSupport']);
$router->get('/portal/support/attachment/{messageId}', [PortalController::class, 'supportAttachment']);
$router->get('/portal/support/{uuid}', [PortalController::class, 'supportTicket']);
$router->post('/portal/support/{uuid}/reply', [PortalController::class, 'replySupport']);
$router->post('/portal/logout', [AuthController::class, 'logout']);

// ------------------------------------------------- management auth
$router->get('/manage/signin', [AuthController::class, 'showManageSignin']);
$router->post('/manage/signin', [AuthController::class, 'manageSignin']);
$router->post('/manage/logout', [AuthController::class, 'manageLogout']);

// -------------------------------------------------- management app
$router->get('/manage', [ManageController::class, 'dashboard']);
$router->get('/manage/dashboard', [ManageController::class, 'dashboard']);

$router->get('/manage/clearances', [ManageController::class, 'clearances']);
$router->post('/manage/clearances/{id}/decision', [ManageController::class, 'decideClearance']);

$router->get('/manage/payments', [ManageController::class, 'payments']);
$router->post('/manage/payments', [ManageController::class, 'recordPayment']);
$router->post('/manage/payments/{id}/confirm', [ManageController::class, 'confirmPayment']);

$router->get('/manage/documents', [ManageController::class, 'documents']);
$router->post('/manage/documents', [ManageController::class, 'storeDocument']);
$router->post('/manage/documents/{uuid}/update', [ManageController::class, 'updateDocument']);
$router->post('/manage/documents/{uuid}/delete', [ManageController::class, 'deleteDocument']);
$router->get('/manage/documents/{uuid}/file', [ManageController::class, 'viewDocument']);

$router->get('/manage/placements', [ManageController::class, 'placements']);
$router->get('/manage/placements/export', [ManageController::class, 'exportPlacements']);
$router->post('/manage/placements/{id}', [ManageController::class, 'updatePlacement']);

$router->get('/manage/masters-list', [ManageController::class, 'mastersList']);
$router->get('/manage/masters-list/export', [ManageController::class, 'exportMastersList']);

$router->get('/manage/visits', [ManageController::class, 'visits']);
$router->post('/manage/visits', [ManageController::class, 'saveVisit']);

// Logbook — separate screen from visits. Students write entries; the office reviews them.
$router->get('/manage/logbook', [ManageController::class, 'logbook']);
$router->get('/manage/logbook/{id}/scan', [ManageController::class, 'logbookScan']);
$router->post('/manage/logbook/{id}', [ManageController::class, 'reviewLogbook']);
$router->post('/manage/visits/logbook/{id}', [ManageController::class, 'reviewLogbook']);

$router->get('/manage/defence', [ManageController::class, 'defence']);
$router->post('/manage/defence', [ManageController::class, 'scheduleDefence']);
$router->post('/manage/defence/{id}/score', [ManageController::class, 'scoreDefence']);

$router->get('/manage/reports', [ManageController::class, 'reports']);
$router->post('/manage/reports/{id}', [ManageController::class, 'reviewReport']);

$router->get('/manage/students', [ManageController::class, 'students']);
$router->post('/manage/students', [ManageController::class, 'saveStudent']);
$router->post('/manage/students/{id}/update', [ManageController::class, 'updateStudent']);
$router->get('/manage/students/import/template', [ManageController::class, 'studentImportTemplate']);
$router->post('/manage/students/import', [ManageController::class, 'importStudents']);
$router->post('/manage/students/import/batch', [ManageController::class, 'importStudentsBatch']);
$router->post('/manage/students/import/reset', [ManageController::class, 'importStudentsReset']);
$router->get('/manage/support', [ManageController::class, 'support']);
$router->get('/manage/support/attachment/{messageId}', [ManageController::class, 'supportAttachment']);
$router->get('/manage/support/{uuid}', [ManageController::class, 'supportTicket']);
$router->post('/manage/support/{uuid}', [ManageController::class, 'resolveSupport']);
$router->post('/manage/support/{uuid}/reply', [ManageController::class, 'replySupport']);

$router->get('/manage/departments', [ManageController::class, 'departments']);
$router->post('/manage/departments', [ManageController::class, 'saveDepartment']);
$router->post('/manage/departments/{id}/coordinator', [ManageController::class, 'assignDepartmentCoordinator']);
$router->post('/manage/departments/{id}/toggle', [ManageController::class, 'toggleDepartment']);

$router->get('/manage/faculties', [ManageController::class, 'faculties']);
$router->post('/manage/faculties', [ManageController::class, 'saveFaculty']);
$router->post('/manage/faculties/{id}/toggle', [ManageController::class, 'toggleFaculty']);

$router->get('/manage/announcements', [ManageController::class, 'announcements']);
$router->post('/manage/announcements', [ManageController::class, 'saveAnnouncement']);
$router->post('/manage/announcements/{id}/delete', [ManageController::class, 'deleteAnnouncement']);

$router->get('/manage/sessions', [ManageController::class, 'sessions']);
$router->post('/manage/sessions', [ManageController::class, 'saveSession']);
$router->post('/manage/sessions/{id}/current', [ManageController::class, 'setCurrentSession']);

$router->get('/manage/programs', [ManageController::class, 'programs']);
$router->post('/manage/programs', [ManageController::class, 'saveProgram']);
$router->post('/manage/programs/{id}/toggle', [ManageController::class, 'toggleProgram']);

$router->get('/manage/settings', [ManageController::class, 'settings']);
$router->post('/manage/settings', [ManageController::class, 'saveSettings']);

// Letterhead: Director identity, signature + stamp images, mission/vision.
$router->get('/manage/letterhead', [ManageController::class, 'letterhead']);
$router->post('/manage/letterhead', [ManageController::class, 'saveLetterhead']);
$router->post('/manage/letterhead/image', [ManageController::class, 'uploadLetterheadImage']);
$router->post('/manage/letterhead/image/remove', [ManageController::class, 'removeLetterheadImage']);

// Payments: gateway settings, acceptance review and receipts.
$router->get('/manage/payment-settings', [ManageController::class, 'paymentSettings']);
$router->post('/manage/payment-settings', [ManageController::class, 'savePaymentSettings']);
$router->get('/manage/acceptance', [ManageController::class, 'acceptanceLetters']);
$router->post('/manage/acceptance/settings', [ManageController::class, 'saveAcceptanceSettings']);
$router->post('/manage/acceptance/rename-files', [ManageController::class, 'renameAcceptanceFiles']);
$router->get('/manage/acceptance/{id}/file', [ManageController::class, 'acceptanceFile']);
$router->get('/manage/acceptance/{id}/download', [ManageController::class, 'acceptanceDownload']);
$router->post('/manage/acceptance/{id}/replace', [ManageController::class, 'replaceAcceptance']);
$router->post('/manage/acceptance/{id}/review', [ManageController::class, 'reviewAcceptance']);
$router->get('/manage/receipts', [ManageController::class, 'receipts']);
$router->post('/manage/receipts/issue', [ManageController::class, 'issueReceipt']);
$router->get('/manage/receipts/{id}', [ManageController::class, 'downloadReceipt']);

// Certificates.
$router->get('/manage/certificates', [ManageController::class, 'certificates']);
$router->post('/manage/certificates/issue', [ManageController::class, 'issueCertificate']);
$router->get('/manage/certificates/{id}/download', [ManageController::class, 'downloadCertificate']);
$router->post('/manage/certificates/{id}/revoke', [ManageController::class, 'revokeCertificate']);

// Industry partners (letter recipient list).
$router->get('/manage/industry-partners', [ManageController::class, 'industryPartners']);
$router->post('/manage/industry-partners', [ManageController::class, 'saveIndustryPartner']);
$router->post('/manage/industry-partners/{id}/delete', [ManageController::class, 'deleteIndustryPartner']);

// Per-programme settings (fees, duration, approval rules) — static first.
$router->get('/manage/programmes', [ManageController::class, 'programmes']);
$router->get('/manage/programme-settings', [ManageController::class, 'programmeSettings']);
$router->post('/manage/programme-settings', [ManageController::class, 'saveProgrammeSettings']);
$router->post('/manage/programme-settings/kind', [ManageController::class, 'saveProgrammeKind']);
$router->post('/manage/programme-settings/{id}/toggle', [ManageController::class, 'toggleProgrammeKind']);
$router->get('/manage/programmes/{id}', [ManageController::class, 'showProgramme']);

$router->get('/manage/letters', [ManageController::class, 'letters']);
$router->get('/manage/letters/{uuid}/edit', [ManageController::class, 'editLetter']);
$router->post('/manage/letters/{uuid}/update', [ManageController::class, 'updateLetter']);
$router->get('/manage/letters/{uuid}/print', [ManageController::class, 'printLetter']);
$router->post('/manage/letters/{uuid}/delete', [ManageController::class, 'deleteLetter']);

$router->get('/manage/admins', [ManageController::class, 'admins']);
$router->post('/manage/admins', [ManageController::class, 'saveAdmin']);
$router->post('/manage/admins/{id}/update', [ManageController::class, 'updateAdmin']);
