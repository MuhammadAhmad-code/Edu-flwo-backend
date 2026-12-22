<?php

use App\Modules\ActivationCodes\Http\Controllers\ActivationCodeController;
use App\Modules\Administration\Http\Controllers\AdminController;
use App\Modules\Administration\Http\Controllers\HealthController;
use App\Modules\AiAssistant\Http\Controllers\AiAssistantController;
use App\Modules\Auth\Http\Controllers\AuthController;
use App\Modules\Courses\Http\Controllers\AdminCourseController;
use App\Modules\Courses\Http\Controllers\CourseMarketplaceController;
use App\Modules\Courses\Http\Controllers\TeacherCourseController;
use App\Modules\Exams\Http\Controllers\ExamController;
use App\Modules\LessonsMedia\Http\Controllers\LessonController;
use App\Modules\Notifications\Http\Controllers\NotificationController;
use App\Modules\Payments\Http\Controllers\OrderController;
use App\Modules\Students\Http\Controllers\StudentDashboardController;
use App\Modules\SubjectsGrades\Http\Controllers\TaxonomyController;
use App\Modules\TeacherApplications\Http\Controllers\AdminTeacherApplicationController;
use App\Modules\TeacherApplications\Http\Controllers\TeacherApplicationController;
use App\Modules\Teachers\Http\Controllers\TeacherController;
use Illuminate\Support\Facades\Route;

// Public health & local/testing CSRF verification
Route::get('/health', [HealthController::class, 'index'])->name('api.v1.health');
if (app()->environment(['local', 'testing'])) {
    Route::post('/health/csrf-check', [HealthController::class, 'csrfCheck'])->name('api.v1.health.csrf');
}

// Auth endpoints
Route::prefix('auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth');
    Route::post('/mobile/token', [AuthController::class, 'mobileToken'])->middleware('throttle:auth');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::delete('/mobile/token', [AuthController::class, 'revokeMobileToken']);
        Route::get('/me', [AuthController::class, 'me']);
        Route::put('/profile', [AuthController::class, 'updateProfile']);
        Route::put('/password', [AuthController::class, 'updatePassword']);
    });
});

// Public Taxonomy & Marketplace
Route::get('/grades', [TaxonomyController::class, 'grades']);
Route::get('/subjects', [TaxonomyController::class, 'subjects']);
Route::get('/teachers', [TeacherController::class, 'index']);
Route::get('/teachers/{slug}', [TeacherController::class, 'show']);
Route::get('/courses', [CourseMarketplaceController::class, 'index']);
Route::get('/courses/{slug}', [CourseMarketplaceController::class, 'show']);
Route::get('/courses/{course}/reviews', [CourseMarketplaceController::class, 'reviews']);

// Public payment gateway webhook (signature-verified inside controller)
Route::post('/payments/webhooks/{driver}', [OrderController::class, 'webhook']);

// Authenticated Student / General User Routes
Route::middleware(['auth:sanctum', 'role'])->group(function (): void {
    // Teacher applications (applicant owner)
    Route::post('/teacher-applications', [TeacherApplicationController::class, 'store']);
    Route::get('/teacher-applications/my-status', [TeacherApplicationController::class, 'myStatus']);
    Route::get('/teacher-applications/{application}/cv', [TeacherApplicationController::class, 'downloadOwnCv']);

    // Student dashboard & marketplace interactions
    Route::prefix('student')->group(function (): void {
        Route::get('/dashboard', [StudentDashboardController::class, 'dashboard']);
        Route::get('/enrollments', [StudentDashboardController::class, 'enrollments']);
        Route::get('/favorites', [StudentDashboardController::class, 'favorites']);
        Route::post('/favorites/{course}', [CourseMarketplaceController::class, 'addFavorite']);
        Route::delete('/favorites/{course}', [CourseMarketplaceController::class, 'removeFavorite']);
        Route::post('/courses/{course}/reviews', [CourseMarketplaceController::class, 'storeReview']);
        Route::get('/exam-history', [ExamController::class, 'studentHistory']);
    });

    // Learning & Media
    Route::get('/courses/{course}/lessons/{lesson}', [LessonController::class, 'show']);
    Route::post('/lessons/{lesson}/playback-token', [LessonController::class, 'playbackToken']);
    Route::put('/lessons/{lesson}/progress', [LessonController::class, 'updateProgress']);
    Route::get('/lessons/{lesson}/attachments/{attachment}/url', [LessonController::class, 'downloadAttachment']);
    Route::post('/lessons/{lesson}/bookmarks', [LessonController::class, 'storeBookmark']);
    Route::delete('/bookmarks/{bookmark}', [LessonController::class, 'destroyBookmark']);

    // Exams
    Route::get('/courses/{course}/exams', [ExamController::class, 'courseExams']);
    Route::post('/exams/{exam}/attempts', [ExamController::class, 'startAttempt']);
    Route::put('/exam-attempts/{attempt}/answers', [ExamController::class, 'saveAnswers']);
    Route::post('/exam-attempts/{attempt}/submit', [ExamController::class, 'submit']);
    Route::get('/exam-attempts/{attempt}/result', [ExamController::class, 'result']);

    // Orders & Activation Codes
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::post('/activation-codes/redeem', [ActivationCodeController::class, 'redeem'])
        ->middleware('throttle:activation-codes');

    // AI Assistant
    Route::prefix('ai')->middleware('throttle:ai-assistant')->group(function (): void {
        Route::get('/quota', [AiAssistantController::class, 'quota']);
        Route::get('/conversations', [AiAssistantController::class, 'conversations']);
        Route::post('/conversations', [AiAssistantController::class, 'storeConversation']);
        Route::post('/conversations/{conversation}/messages', [AiAssistantController::class, 'sendMessage']);
    });

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
});

// Teacher Dashboard Routes (approved teachers only)
Route::prefix('teacher')
    ->middleware(['auth:sanctum', 'role:teacher'])
    ->group(function (): void {
        Route::get('/dashboard', [TeacherController::class, 'dashboard']);
        Route::get('/students', [TeacherController::class, 'students']);
        Route::get('/earnings', [TeacherController::class, 'earnings']);
        Route::put('/profile', [TeacherController::class, 'updateProfile']);

        Route::get('/courses', [TeacherCourseController::class, 'index']);
        Route::post('/courses', [TeacherCourseController::class, 'store']);
        Route::get('/courses/{course}', [TeacherCourseController::class, 'show']);
        Route::put('/courses/{course}', [TeacherCourseController::class, 'update']);
        Route::post('/courses/{course}/submit-review', [TeacherCourseController::class, 'submitForReview']);
        Route::post('/courses/{course}/sections', [TeacherCourseController::class, 'storeSection']);

        Route::post('/sections/{section}/lessons', [LessonController::class, 'store']);
        Route::post('/lessons/{lesson}/attachments', [LessonController::class, 'uploadAttachment']);

        Route::get('/question-bank', [ExamController::class, 'teacherQuestionBank']);
        Route::post('/question-bank', [ExamController::class, 'storeQuestionBank']);
        Route::post('/exams', [ExamController::class, 'storeExam']);
    });

// Admin Dashboard Routes
Route::prefix('admin')
    ->middleware(['auth:sanctum', 'role:admin'])
    ->group(function (): void {
        Route::get('/analytics/overview', [AdminController::class, 'analyticsOverview']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::patch('/users/{user}/status', [AdminController::class, 'updateUserStatus']);

        Route::get('/teacher-applications', [AdminTeacherApplicationController::class, 'index']);
        Route::get('/teacher-applications/{application}', [AdminTeacherApplicationController::class, 'show']);
        Route::get('/teacher-applications/{application}/cv', [AdminTeacherApplicationController::class, 'downloadCv']);
        Route::post('/teacher-applications/{application}/approve', [AdminTeacherApplicationController::class, 'approve']);
        Route::post('/teacher-applications/{application}/reject', [AdminTeacherApplicationController::class, 'reject']);

        Route::get('/courses', [AdminCourseController::class, 'index']);
        Route::post('/courses/{course}/approve', [AdminCourseController::class, 'approve']);
        Route::post('/courses/{course}/reject', [AdminCourseController::class, 'reject']);

        Route::post('/subjects', [AdminController::class, 'storeSubject']);
        Route::patch('/grades/{grade}/toggle', [AdminController::class, 'toggleGrade']);

        Route::get('/payments', [AdminController::class, 'payments']);
        Route::get('/commissions', [AdminController::class, 'commissions']);

        Route::get('/activation-codes', [ActivationCodeController::class, 'adminIndex']);
        Route::post('/activation-codes', [ActivationCodeController::class, 'adminGenerate']);
        Route::patch('/activation-codes/{activationCode}/toggle', [ActivationCodeController::class, 'adminToggle']);

        Route::get('/settings', [AdminController::class, 'settings']);
        Route::put('/settings', [AdminController::class, 'updateSettings']);
        Route::get('/audit-logs', [AdminController::class, 'auditLogs']);
    });
