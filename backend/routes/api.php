<?php

use App\Http\Controllers\Admin\ActivityLogController as AdminActivityLogController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\DocumentRequestController as AdminDocumentRequestController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\NegotiationController as AdminNegotiationController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\ProjectDocumentController as AdminProjectDocumentController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentRequestController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\MyPageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectDocumentController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::get('/projects', [ProjectController::class, 'index']);
Route::get('/projects/{project}', [ProjectController::class, 'show']);
Route::get('/projects/{project}/documents', [ProjectDocumentController::class, 'indexByProject']);
Route::get('/industries', [MasterDataController::class, 'industries']);
Route::get('/areas', [MasterDataController::class, 'areas']);
Route::post('/inquiries', [InquiryController::class, 'store']);
Route::post('/document-requests', [DocumentRequestController::class, 'store']);
Route::get('/documents/{document}/download', [ProjectDocumentController::class, 'download'])
    ->middleware('auth:sanctum');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::get('/favorites', [FavoriteController::class, 'index']);
    Route::post('/favorites', [FavoriteController::class, 'store']);
    Route::delete('/favorites/{favorite}', [FavoriteController::class, 'destroy']);
    Route::get('/favorites/project/{project}', [FavoriteController::class, 'showByProject']);
    Route::delete('/favorites/project/{project}', [FavoriteController::class, 'destroyByProject']);
    Route::get('/mypage', [MyPageController::class, 'show']);
    Route::get('/mypage/inquiries', [MyPageController::class, 'inquiries']);
    Route::get('/mypage/document-requests', [DocumentRequestController::class, 'mine']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead']);
});

Route::middleware(['auth:sanctum', 'can:staff'])->prefix('admin')->group(function () {
    Route::apiResource('companies', AdminCompanyController::class)->except(['show']);
    Route::apiResource('projects', AdminProjectController::class);
    Route::get('inquiries/export', [AdminInquiryController::class, 'export']);
    Route::get('inquiries', [AdminInquiryController::class, 'index']);
    Route::get('inquiries/{inquiry}', [AdminInquiryController::class, 'show']);
    Route::patch('inquiries/{inquiry}/status', [AdminInquiryController::class, 'updateStatus']);
    Route::apiResource('negotiations', AdminNegotiationController::class);
    Route::get('users/staff', [AdminUserController::class, 'staff']);
    Route::get('roles', [AdminUserController::class, 'roles']);
    Route::get('users', [AdminUserController::class, 'index']);
    Route::get('users/{user}', [AdminUserController::class, 'show']);
    Route::patch('users/{user}', [AdminUserController::class, 'update']);

    Route::get('projects/{project}/documents', [AdminProjectDocumentController::class, 'index']);
    Route::post('projects/{project}/documents', [AdminProjectDocumentController::class, 'store']);
    Route::delete('projects/{project}/documents/{document}', [AdminProjectDocumentController::class, 'destroy']);
    Route::get('projects/{project}/documents/{document}/download', [AdminProjectDocumentController::class, 'download']);

    Route::get('document-requests', [AdminDocumentRequestController::class, 'index']);
    Route::get('document-requests/{documentRequest}', [AdminDocumentRequestController::class, 'show']);
    Route::patch('document-requests/{documentRequest}/status', [AdminDocumentRequestController::class, 'updateStatus']);

    Route::get('activity-logs/export', [AdminActivityLogController::class, 'export']);
    Route::get('activity-logs', [AdminActivityLogController::class, 'index']);
});
