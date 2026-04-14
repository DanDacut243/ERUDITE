<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Authentication routes
Route::prefix('auth')->group(function () {
    Route::post('/login', [App\Http\Controllers\Auth\AuthController::class, 'login']);
    Route::post('/register', [App\Http\Controllers\Auth\AuthController::class, 'register']);
    Route::post('/logout', [App\Http\Controllers\Auth\AuthController::class, 'logout']);
    Route::post('/refresh', [App\Http\Controllers\Auth\AuthController::class, 'refresh']);
    Route::get('/me', [App\Http\Controllers\Auth\AuthController::class, 'me']);
    Route::put('/profile', [App\Http\Controllers\Auth\AuthController::class, 'updateProfile']);
    Route::post('/change-password', [App\Http\Controllers\Auth\AuthController::class, 'changePassword']);
    Route::post('/forgot-password', [App\Http\Controllers\Auth\AuthController::class, 'forgotPassword']);
    Route::post('/reset-password', [App\Http\Controllers\Auth\AuthController::class, 'resetPassword']);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    
    // Course routes
    Route::prefix('courses')->group(function () {
        Route::get('/', [App\Http\Controllers\CourseController::class, 'index']);
        Route::post('/', [App\Http\Controllers\CourseController::class, 'store']);
        Route::get('/slug/{slug}', [App\Http\Controllers\CourseController::class, 'getBySlug']);
        Route::post('/ai-generate', [App\Http\Controllers\CourseController::class, 'generateWithAI']);
        Route::get('/{id}', [App\Http\Controllers\CourseController::class, 'show']);
        Route::put('/{id}', [App\Http\Controllers\CourseController::class, 'update']);
        Route::delete('/{id}', [App\Http\Controllers\CourseController::class, 'destroy']);
        Route::post('/{id}/enroll', [App\Http\Controllers\CourseController::class, 'enroll']);
        Route::post('/{id}/ai-enhance', [App\Http\Controllers\CourseController::class, 'enhanceWithAI']);
        Route::get('/{id}/modules', [App\Http\Controllers\CourseController::class, 'getModules']);
        Route::get('/{id}/assessments', [App\Http\Controllers\CourseController::class, 'getAssessments']);
    });

    // Enrollment routes
    Route::prefix('enrollments')->group(function () {
        Route::get('/', [App\Http\Controllers\EnrollmentController::class, 'index']);
        Route::get('/{id}', [App\Http\Controllers\EnrollmentController::class, 'show']);
        Route::post('/{id}/progress', [App\Http\Controllers\EnrollmentController::class, 'updateProgress']);
    });

    // Category routes
    Route::get('/categories', [App\Http\Controllers\CategoryController::class, 'index']);
    Route::post('/categories', [App\Http\Controllers\CategoryController::class, 'store']);
    Route::get('/categories/{id}', [App\Http\Controllers\CategoryController::class, 'show']);
    Route::put('/categories/{id}', [App\Http\Controllers\CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [App\Http\Controllers\CategoryController::class, 'destroy']);

    // Assessment routes
    Route::prefix('assessments')->group(function () {
        Route::get('/', [App\Http\Controllers\AssessmentController::class, 'index']);
        Route::post('/', [App\Http\Controllers\AssessmentController::class, 'store']);
        Route::get('/{id}', [App\Http\Controllers\AssessmentController::class, 'show']);
        Route::put('/{id}', [App\Http\Controllers\AssessmentController::class, 'update']);
        Route::delete('/{id}', [App\Http\Controllers\AssessmentController::class, 'destroy']);
        Route::post('/{id}/submit', [App\Http\Controllers\AssessmentController::class, 'submit']);
    });

    // Analytics routes
    Route::prefix('analytics')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\AnalyticsController::class, 'dashboard']);
        Route::get('/learning-progress', [App\Http\Controllers\AnalyticsController::class, 'learningProgress']);
        Route::get('/course-stats', [App\Http\Controllers\AnalyticsController::class, 'courseStats']);
        Route::post('/track', [App\Http\Controllers\AnalyticsController::class, 'trackEvent']);
    });

    // AI Insights routes
    Route::prefix('ai-insights')->group(function () {
        Route::get('/', [App\Http\Controllers\AiInsightController::class, 'index']);
        Route::post('/{id}/action', [App\Http\Controllers\AiInsightController::class, 'markAsActioned']);
        Route::post('/generate', [App\Http\Controllers\AiInsightController::class, 'generateInsights']);
    });

    // Certificate routes
    Route::prefix('certificates')->group(function () {
        Route::get('/', [App\Http\Controllers\CertificateController::class, 'index']);
        Route::get('/{id}', [App\Http\Controllers\CertificateController::class, 'show']);
        Route::get('/{id}/download', [App\Http\Controllers\CertificateController::class, 'download']);
        Route::post('/{id}/verify', [App\Http\Controllers\CertificateController::class, 'verify']);
    });

    // Organization routes
    Route::prefix('organizations')->group(function () {
        Route::get('/', [App\Http\Controllers\OrganizationController::class, 'index']);
        Route::post('/', [App\Http\Controllers\OrganizationController::class, 'store']);
        Route::get('/{id}', [App\Http\Controllers\OrganizationController::class, 'show']);
        Route::put('/{id}', [App\Http\Controllers\OrganizationController::class, 'update']);
        Route::delete('/{id}', [App\Http\Controllers\OrganizationController::class, 'destroy']);
        Route::post('/{id}/members', [App\Http\Controllers\OrganizationController::class, 'addMember']);
        Route::delete('/{id}/members/{userId}', [App\Http\Controllers\OrganizationController::class, 'removeMember']);
    });

    // Admin routes
    Route::prefix('admin')->middleware('role:admin')->group(function () {
        Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index']);
        Route::get('/users/{id}', [App\Http\Controllers\Admin\UserController::class, 'show']);
        Route::put('/users/{id}', [App\Http\Controllers\Admin\UserController::class, 'update']);
        Route::delete('/users/{id}', [App\Http\Controllers\Admin\UserController::class, 'destroy']);
        Route::get('/stats', [App\Http\Controllers\Admin\StatsController::class, 'index']);
    });
});

// Public routes
Route::get('/test', [App\Http\Controllers\TestController::class, 'index']);
Route::get('/courses/public', [App\Http\Controllers\CourseController::class, 'publicCourses']);
Route::get('/categories/public', [App\Http\Controllers\CategoryController::class, 'publicCategories']);
Route::post('/certificates/verify', [App\Http\Controllers\CertificateController::class, 'verifyPublic']);
