<?php

use App\Http\Controllers\Api\AnnouncementController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ClassArmController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\ParentController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\PublicSchoolController;
use App\Http\Controllers\Api\PaystackWebhookController;
use App\Http\Controllers\Api\Platform\SchoolController as PlatformSchoolController;
use App\Http\Controllers\Api\Platform\StatsController as PlatformStatsController;
use App\Http\Controllers\Api\Platform\SubscriptionPlanController;
use App\Http\Controllers\Api\Platform\TemplateController as PlatformTemplateController;
use App\Http\Controllers\Api\PromotionController;
use App\Http\Controllers\Api\ResultController;
use App\Http\Controllers\Api\SessionTermController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\StaffController;
use App\Http\Controllers\Api\StudentController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\ClassSubjectController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\StudentSkillController;

/*
| Middleware layers:
|   throttle:login  – brute-force protection on auth
|   auth:sanctum    – valid bearer token
|   throttle:api    – per-user request budget
|   tenant          – pins current school so the global scope filters everything
|   role:...        – coarse role gate (policies handle ownership)
*/

// Public
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
// Same two endpoints handle both the "forgot password" flow and the invite-set-password flow —
// PasswordResetController::reset() doesn't care whether the token came from an invite or a
// forgot-password request, it just validates it and sets the password either way.
Route::post('/auth/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:login');
Route::post('/auth/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:login');
// Used by the tenant-scoped login/forgot-password/set-password pages to
// confirm a slug is real before rendering a form for it.
Route::get('/public/schools/{slug}', [PublicSchoolController::class, 'show'])->middleware('throttle:login');
Route::post('/webhooks/paystack', [PaystackWebhookController::class, 'handle'])->middleware('throttle:webhook');

// Authenticated
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    /* ---------- Platform (Super Admin) — NOT tenant-scoped ---------- */
    Route::prefix('platform')->middleware('role:super_admin')->group(function () {
        Route::get('/overview', [PlatformStatsController::class, 'overview']);

        Route::get('/schools', [PlatformSchoolController::class, 'index']);
        Route::post('/schools', [PlatformSchoolController::class, 'store']);
        Route::get('/schools/{school}', [PlatformSchoolController::class, 'show']);
        Route::patch('/schools/{school}/plan', [PlatformSchoolController::class, 'updatePlan']);
        Route::post('/schools/{school}/suspend', [PlatformSchoolController::class, 'suspend']);
        Route::delete('/schools/{school}', [PlatformSchoolController::class, 'destroy']);

        Route::get('/subscription-plans', [SubscriptionPlanController::class, 'index']);
        Route::post('/subscription-plans', [SubscriptionPlanController::class, 'store']);
        Route::patch('/subscription-plans/{subscriptionPlan}', [SubscriptionPlanController::class, 'update']);
        Route::delete('/subscription-plans/{subscriptionPlan}', [SubscriptionPlanController::class, 'destroy']);

        Route::get('/templates', [PlatformTemplateController::class, 'index']);
        Route::post('/templates', [PlatformTemplateController::class, 'store']);
        Route::patch('/templates/{template:key}', [PlatformTemplateController::class, 'update']);
        Route::delete('/templates/{template:key}', [PlatformTemplateController::class, 'destroy']);
    });

    /* ---------- Tenant-scoped (school_admin / teacher / parent) ---------- */
    Route::middleware('tenant')->group(function () {
        // Students
        Route::get('/students', [StudentController::class, 'index']);
        Route::post('/students', [StudentController::class, 'store']);
        Route::get('/students/{student}', [StudentController::class, 'show']);
        Route::patch('/students/{student}', [StudentController::class, 'update']);
        Route::delete('/students/{student}', [StudentController::class, 'destroy']);


        // Skills and remarks
        Route::get('/students/{student}/skills', [StudentSkillController::class, 'show']);
        Route::post('/students/{student}/skills', [StudentSkillController::class, 'saveSkills']);
        Route::post('/students/{student}/remarks', [StudentSkillController::class, 'saveRemarks']);

        // Form teacher class overview
        Route::get('/form-class', [StudentSkillController::class, 'formClassOverview']);

        // Classes & arms
        Route::get('/classes', [ClassArmController::class, 'index']);
        Route::post('/classes', [ClassArmController::class, 'store']);
        Route::patch('/classes/{class}', [ClassArmController::class, 'update']);
        Route::delete('/classes/{class}', [ClassArmController::class, 'destroy']);

        // Subjects
        Route::get('/subjects', [SubjectController::class, 'index']);
        Route::post('/subjects', [SubjectController::class, 'store']);
        Route::delete('/subjects/{subject}', [SubjectController::class, 'destroy']);

        // Promotions
        Route::get('/promotions/{class}', [PromotionController::class, 'preview']);
        Route::post('/promotions/{class}/run', [PromotionController::class, 'run']);

        // Results
        Route::middleware('module:results')->group(function () {
            Route::get('/results', [ResultController::class, 'index']);
            Route::post('/results', [ResultController::class, 'bulkUpsert']);
            Route::post('/results/submit', [ResultController::class, 'submit']);
            Route::get('/results/pending', [ResultController::class, 'pending']);
            Route::post('/results/approve', [ResultController::class, 'approve']);
            Route::get('/students/{student}/report-card', [ResultController::class, 'reportCard']);
            Route::get('/results/class-cards', [ResultController::class, 'classReport']);
        });

        // Fees
        Route::middleware('module:fees')->group(function () {
            Route::get('/invoices', [InvoiceController::class, 'index']);
            Route::get('/invoices/summary', [InvoiceController::class, 'summary']);
            Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
            Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'recordPayment']); // admin manual
            Route::post('/invoices/{invoice}/pay', [PaymentController::class, 'initialize']);          // parent online
            Route::get('/students/{student}/invoices', [InvoiceController::class, 'forStudent']);
        });

        // Attendance
        Route::middleware('module:attendance')->group(function () {
            Route::post('/attendance', [AttendanceController::class, 'mark']);
            Route::get('/attendance/summary', [AttendanceController::class, 'summary']);
            Route::get('/students/{student}/attendance', [AttendanceController::class, 'studentHistory']);
        });

        // Communication
        Route::middleware('module:communication')->group(function () {
            Route::get('/announcements', [AnnouncementController::class, 'index']);
            Route::post('/announcements', [AnnouncementController::class, 'store']);
        });

        // Staff
        Route::get('/staff', [StaffController::class, 'index']);
        Route::post('/staff', [StaffController::class, 'store']);
        Route::get('/staff/teaching', [StaffController::class, 'teachingAssignments']);
        Route::post('/staff/teaching', [StaffController::class, 'assignTeaching']);
        Route::delete('/staff/teaching/{assignment}', [StaffController::class, 'removeTeaching']);
        Route::patch('/staff/{staff}', [StaffController::class, 'update']);

        // Academic sessions & terms
        Route::get('/sessions', [SessionTermController::class, 'index']);
        Route::post('/sessions', [SessionTermController::class, 'storeSession']);
        Route::post('/sessions/{session}/terms', [SessionTermController::class, 'storeTerm']);
        Route::post('/terms/current', [SessionTermController::class, 'setCurrentTerm']);
        Route::patch('/terms/{term}/open', [SessionTermController::class, 'openTerm']);
        Route::patch('/terms/{term}/close', [SessionTermController::class, 'closeTerm']);

        // Settings
        Route::patch('/settings/school', [SettingsController::class, 'updateSchool']);
        Route::get('/settings/grade-scale', [SettingsController::class, 'gradeScale']);
        Route::put('/settings/grade-scale', [SettingsController::class, 'updateGradeScale']);
        Route::get('/settings/templates', [SettingsController::class, 'templates']);
        Route::post('/settings/template', [SettingsController::class, 'setDefaultTemplate']);

        // Dashboards
        Route::get('/dashboard/admin', [DashboardController::class, 'admin']);
        Route::get('/dashboard/teacher', [DashboardController::class, 'teacher']);

        // Parent portal
        Route::middleware('module:parent_portal')->group(function () {
            Route::get('/children', [ParentController::class, 'children']);
        });

        // Class subjects
        Route::get('/classes/{class}/subjects', [ClassSubjectController::class, 'index']);
        Route::post('/classes/{class}/subjects', [ClassSubjectController::class, 'store']);
        Route::delete('/classes/{class}/subjects/{subject}', [ClassSubjectController::class, 'destroy']);
    });
});