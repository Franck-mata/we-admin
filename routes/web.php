<?php

use App\Http\Controllers\Api\CpApiController;
use App\Http\Controllers\Api\StudentApiController;
use App\Http\Controllers\Api\TeacherApiController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\FirstLoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Cp\ActivitySessionController;
use App\Http\Controllers\Cp\DashboardController as CpDashboardController;
use App\Http\Controllers\Cp\MaterialOrderController;
use App\Http\Controllers\Cp\TeamsAccountController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RouteHashController;
use App\Http\Controllers\Student\DashboardController as StudentDashboardController;
use App\Http\Controllers\Teacher\AuditoireController;
use App\Http\Controllers\Teacher\CpAccountController;
use App\Http\Controllers\Teacher\DashboardController as TeacherDashboardController;
use App\Http\Controllers\Teacher\ExportController;
use App\Http\Controllers\Teacher\SessionController;
use App\Http\Controllers\Teacher\SettingController;
use App\Http\Controllers\Teacher\StudentController;
use App\Http\Controllers\TeamsUserApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Web — WeAdmin (ISIPA Shaumba)
|--------------------------------------------------------------------------
|
| Spécification : PLAN_ISIPA_ATTENDANCE.md - Section 8
|
*/

// Redirection de la racine vers la connexion
Route::get('/', function () {
    return redirect()->route('login');
});

// Page hors ligne PWA (Section 11.1)
Route::view('/offline', 'offline')->name('offline');

// Routes publiques (visiteurs non connectés)
Route::middleware('guest')->group(function () {
    // Connexion
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Inscription étudiant
    Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Mot de passe oublié / Réinitialisation directe sans e-mail
    Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'directReset'])->name('password.direct_reset');
    Route::post('/forgot-password-email', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.store');
});

// Routes protégées par authentification
Route::middleware('auth')->group(function () {
    // Déconnexion
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Vérification d'e-mail
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->name('verification.send');

    // Première connexion CP / CPA (RM-18)
    Route::get('/first-login', [FirstLoginController::class, 'show'])->name('first-login');
    Route::post('/first-login', [FirstLoginController::class, 'update'])->name('first-login.update');

    // Changement de mot de passe obligatoire (titulaire ou réinitialisé)
    Route::get('/password/change', [ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [ChangePasswordController::class, 'update'])->name('password.change.update');

    // Profil utilisateur & Réglages du cours (Prof, CP, Étudiants)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // --------------------------------------------------------------------------
    // Espace Titulaire du cours (teacher)
    // --------------------------------------------------------------------------
    Route::middleware(['role:teacher', 'changed.password'])->prefix('teacher')->name('teacher.')->group(function () {
        Route::get('/dashboard', [TeacherDashboardController::class, 'index'])->name('dashboard');
        Route::get('/today', [TeacherDashboardController::class, 'today'])->name('today');
        Route::get('/absence-alerts', [TeacherDashboardController::class, 'absenceAlerts'])->name('absence-alerts.index');

        // Séances
        Route::get('/sessions', [SessionController::class, 'index'])->name('sessions.index');
        Route::post('/sessions', [SessionController::class, 'store'])->name('sessions.store');
        Route::patch('/sessions/{session}', [SessionController::class, 'update'])->name('sessions.update');
        Route::patch('/sessions/{session}/close', [SessionController::class, 'close'])->name('sessions.close');
        Route::patch('/sessions/{session}/cancel', [SessionController::class, 'cancel'])->name('sessions.cancel');
        Route::delete('/sessions/{session}', [SessionController::class, 'destroy'])->name('sessions.destroy');

        // Archive des séances
        Route::get('/archive', [TeacherDashboardController::class, 'archive'])->name('archive.index');
        Route::get('/archive/{session}', [TeacherDashboardController::class, 'archiveShow'])->name('archive.show');

        // Étudiants, Classement & Quarantaine doublons/fantômes (RM-14, RM-17)
        Route::get('/students', [TeacherDashboardController::class, 'students'])->name('students.index');
        Route::get('/students/quarantine', [StudentController::class, 'quarantineIndex'])->name('students.quarantine.index');
        Route::post('/students/quarantine/detect', [StudentController::class, 'detectQuarantine'])->name('students.quarantine.detect');
        Route::post('/students/quarantine/{quarantine}/restore', [StudentController::class, 'restoreQuarantine'])->name('students.quarantine.restore');
        Route::post('/students/quarantine/{quarantine}/merge', [StudentController::class, 'mergeQuarantine'])->name('students.quarantine.merge');
        Route::delete('/students/quarantine/{quarantine}', [StudentController::class, 'destroyQuarantine'])->name('students.quarantine.destroy');
        Route::patch('/students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::post('/students/{student}/quarantine', [StudentController::class, 'quarantine'])->name('students.quarantine');
        Route::delete('/students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');

        // Gestion des comptes CP/CPA et validation manuelle des e-mails (RM-18, RM-20)
        Route::get('/cp-accounts', [CpAccountController::class, 'index'])->name('cp-accounts.index');
        Route::post('/cp-accounts', [CpAccountController::class, 'store'])->name('cp-accounts.store');
        Route::patch('/cp-accounts/{user}', [CpAccountController::class, 'update'])->name('cp-accounts.update');
        Route::delete('/cp-accounts/{user}', [CpAccountController::class, 'destroy'])->name('cp-accounts.destroy');
        Route::patch('/cp-accounts/{user}/toggle', [CpAccountController::class, 'toggleActive'])->name('cp-accounts.toggle');
        Route::patch('/cp-accounts/{user}/reset-password', [CpAccountController::class, 'resetPassword'])->name('cp-accounts.reset-password');
        Route::patch('/students/{user}/verify-email', [CpAccountController::class, 'verifyStudentEmail'])->name('students.verify-email');

        // Gestion des auditoires et multi-promotions (Point 5)
        Route::get('/auditoires', [AuditoireController::class, 'index'])->name('auditoires.index');
        Route::post('/auditoires', [AuditoireController::class, 'store'])->name('auditoires.store');
        Route::patch('/auditoires/{auditoire}', [AuditoireController::class, 'update'])->name('auditoires.update');
        Route::delete('/auditoires/{auditoire}', [AuditoireController::class, 'destroy'])->name('auditoires.destroy');

        // Réglages du cours & géolocalisation
        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/purge-coordinates', [SettingController::class, 'purgeCoordinates'])->name('settings.purge-coordinates');

        // Exports PDF, Word & Excel (Section 4.4)
        Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
        Route::get('/exports/course/excel', [ExportController::class, 'courseSummaryExcel'])->name('exports.course.excel');
        Route::get('/exports/course/pdf', [ExportController::class, 'courseSummaryPdf'])->name('exports.course.pdf');
        Route::get('/exports/sessions/{session}/excel', [ExportController::class, 'sessionSheetExcel'])->name('exports.session.excel');
        Route::get('/exports/sessions/{session}/pdf', [ExportController::class, 'sessionSheetPdf'])->name('exports.session.pdf');
        Route::get('/exports/sessions/{session}/word', [ExportController::class, 'sessionSheetWord'])->name('exports.session.word');
    });

    // --------------------------------------------------------------------------
    // Espace Chef de Promotion et Adjoint (cp, cpa)
    // --------------------------------------------------------------------------
    Route::middleware(['role:cp,cpa', 'confirmed.profile', 'changed.password'])->prefix('cp')->name('cp.')->group(function () {
        Route::get('/dashboard', [CpDashboardController::class, 'index'])->name('dashboard');
        Route::get('/qr', [CpDashboardController::class, 'qr'])->name('qr');
        Route::get('/today', [CpDashboardController::class, 'today'])->name('today');
        Route::get('/archive', [CpDashboardController::class, 'archive'])->name('archive');

        // Module des séances d'activités & autres cours gérées par le CP / CPA
        Route::get('/activities', [ActivitySessionController::class, 'index'])->name('activities.index');
        Route::post('/activities', [ActivitySessionController::class, 'store'])->name('activities.store');
        Route::get('/activities/today', [ActivitySessionController::class, 'today'])->name('activities.today');
        Route::get('/activities/qr', [ActivitySessionController::class, 'qr'])->name('activities.qr');
        Route::patch('/activities/{session}', [ActivitySessionController::class, 'update'])->name('activities.update');
        Route::delete('/activities/{session}', [ActivitySessionController::class, 'destroy'])->name('activities.destroy');
        Route::patch('/activities/{session}/close', [ActivitySessionController::class, 'close'])->name('activities.close');
        Route::post('/activities/{session}/bulk-confirm', [ActivitySessionController::class, 'bulkConfirm'])->name('activities.bulk-confirm');
        Route::get('/activities/{session}/export-pdf', [ActivitySessionController::class, 'exportPdf'])->name('activities.export-pdf');
        Route::get('/activities/{session}/export-word', [ActivitySessionController::class, 'exportWord'])->name('activities.export-word');
        Route::get('/activities/{session}', [ActivitySessionController::class, 'show'])->name('activities.show');

        // Module de gestion des supports de cours et commandes (CP / CPA)
        Route::get('/materials', [MaterialOrderController::class, 'index'])->name('materials.index');
        Route::post('/materials/courses', [MaterialOrderController::class, 'storeCourse'])->name('materials.courses.store');
        Route::patch('/materials/courses/{course}', [MaterialOrderController::class, 'updateCourse'])->name('materials.courses.update');
        Route::patch('/materials/courses/{course}/toggle-orders', [MaterialOrderController::class, 'toggleCourseOrders'])->name('materials.courses.toggle-orders');
        Route::post('/materials/courses/toggle-all-orders', [MaterialOrderController::class, 'toggleAllCoursesOrders'])->name('materials.courses.toggle-all-orders');
        Route::delete('/materials/courses/{course}', [MaterialOrderController::class, 'destroyCourse'])->name('materials.courses.destroy');
        Route::post('/materials/orders/manual', [MaterialOrderController::class, 'storeManualSale'])->name('materials.orders.manual');
        Route::post('/materials/orders/{order}/validate', [MaterialOrderController::class, 'validateOrder'])->name('materials.orders.validate');
        Route::post('/materials/orders/{order}/deliver', [MaterialOrderController::class, 'deliverOrder'])->name('materials.orders.deliver');
        Route::post('/materials/items/{item}/deliver', [MaterialOrderController::class, 'deliverItem'])->name('materials.items.deliver');
        Route::post('/materials/orders/{order}/cancel', [MaterialOrderController::class, 'cancelOrder'])->name('materials.orders.cancel');
        Route::get('/materials/courses/{course}/report', [MaterialOrderController::class, 'courseReport'])->name('materials.courses.report');
        Route::get('/materials/courses/{course}/export-word', [MaterialOrderController::class, 'exportWord'])->name('materials.courses.export-word');
        Route::delete('/materials/courses/{course}/items/{item}', [MaterialOrderController::class, 'removeStudent'])->name('materials.courses.remove-student');

        // Module de gestion des identifiants Microsoft Teams (CP / CPA)
        Route::get('/teams', [TeamsAccountController::class, 'index'])->name('teams.index');
        Route::post('/teams/import', [TeamsAccountController::class, 'import'])->name('teams.import');
        Route::post('/teams/sync', [TeamsAccountController::class, 'sync'])->name('teams.sync');
        Route::post('/teams/{account}/link', [TeamsAccountController::class, 'linkUser'])->name('teams.link');
    });

    // Action commune pour masquer la carte Teams du tableau de bord (étudiant, CP, CPA)
    Route::post('/teams/acknowledge', [TeamsUserApiController::class, 'acknowledge'])->name('teams.acknowledge');

    // --------------------------------------------------------------------------
    // Espace Étudiant (student)
    // --------------------------------------------------------------------------
    Route::middleware(['role:student', 'verified', 'changed.password'])->prefix('student')->name('student.')->group(function () {
        Route::get('/dashboard', [StudentDashboardController::class, 'index'])->name('dashboard');
        Route::get('/scan', [StudentDashboardController::class, 'scan'])->name('scan');
        Route::get('/history', [StudentDashboardController::class, 'history'])->name('history');

        // Module de commande de supports de cours (Étudiant)
        Route::get('/materials', [App\Http\Controllers\Student\MaterialOrderController::class, 'index'])->name('materials.index');
        Route::post('/materials/orders', [App\Http\Controllers\Student\MaterialOrderController::class, 'store'])->name('materials.orders.store');
    });

    // --------------------------------------------------------------------------
    // API JSON (session + CSRF) - Section 8
    // --------------------------------------------------------------------------
    Route::prefix('api')->name('api.')->group(function () {
        // CP & CPA
        Route::middleware(['role:cp,cpa', 'confirmed.profile', 'changed.password'])->group(function () {
            Route::match(['get', 'post'], '/cp/qr-token', [CpApiController::class, 'getQrToken'])
                ->middleware('throttle:120,1')
                ->name('cp.qr-token');
            Route::get('/cp/today', [CpApiController::class, 'todayAttendances'])->name('cp.today');
            Route::post('/cp/attendances/manual', [CpApiController::class, 'storeManualAttendance'])->name('cp.attendances.manual');
            Route::get('/cp/students/search', [CpApiController::class, 'searchStudents'])->name('cp.students.search');
            Route::get('/cp/users/search', [CpApiController::class, 'searchUsers'])->name('cp.users.search');
        });

        // Étudiant
        Route::middleware(['role:student', 'verified', 'changed.password'])->group(function () {
            Route::post('/student/scan', [StudentApiController::class, 'scan'])
                ->middleware('throttle:10,1') // Limitation à 10 scans par minute (Section 9)
                ->name('student.scan');
            Route::get('/student/stats', [StudentApiController::class, 'stats'])->name('student.stats');
            Route::post('/student/sessions/{session}/absence-alert', [StudentApiController::class, 'alertAbsence'])
                ->middleware('throttle:5,1')
                ->name('student.absence-alert.store');
        });

        // Titulaire
        Route::middleware(['role:teacher', 'changed.password'])->group(function () {
            Route::get('/teacher/today', [TeacherApiController::class, 'todayAttendances'])->name('teacher.today');
            Route::patch('/teacher/attendances/{attendance}', [TeacherApiController::class, 'updateAttendanceStatus'])->name('teacher.attendances.update');
            Route::post('/teacher/attendances/bulk', [TeacherApiController::class, 'bulkConfirm'])->name('teacher.attendances.bulk');
            Route::post('/teacher/attendances/manual', [TeacherApiController::class, 'manualAttendance'])->name('teacher.attendances.manual');
            Route::get('/teacher/sessions/{session}/absents', [TeacherApiController::class, 'sessionAbsents'])->name('teacher.sessions.absents');
            Route::put('/teacher/sessions/{session}/students/{student}/justification', [TeacherApiController::class, 'justifyAbsence'])->name('teacher.sessions.justification.update');
            Route::delete('/teacher/sessions/{session}/students/{student}/justification', [TeacherApiController::class, 'removeJustification'])->name('teacher.sessions.justification.delete');
            Route::patch('/teacher/sessions/{session}/students/{student}/absence-alert', [TeacherApiController::class, 'reviewAbsenceAlert'])->name('teacher.sessions.absence-alert.update');
            Route::get('/teacher/students/search', [TeacherApiController::class, 'searchStudents'])->name('teacher.students.search');
        });
    });
});

// --------------------------------------------------------------------------
// Résolution publique d'adresses hachées / obfusquées
// --------------------------------------------------------------------------
Route::get('/r/{hash}', [RouteHashController::class, 'resolve'])->name('route.hash');
