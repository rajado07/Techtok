<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActionController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\CommentCategoryController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\DeviceGroupController;
use App\Http\Controllers\EngagementCommentController;
use App\Http\Controllers\EngagementViewController;
use App\Http\Controllers\HelperController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\LiveCommentController;
use App\Http\Controllers\LiveViewController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

//USER
Route::get('/users/index/read', [UserController::class, 'index'])
    ->middleware('auth');

Route::post('/users/index/store', [UserController::class, 'store'])
    ->middleware('auth');

Route::get('/users/index/edit/{id}', [UserController::class, 'edit'])
    ->middleware('auth');

Route::post('/users/index/update', [UserController::class, 'update'])
    ->middleware('auth');

//ROLES
Route::get('/roles/read', [RoleController::class, 'index'])
    ->middleware('auth');

Route::post('/roles/store', [RoleController::class, 'store'])
    ->middleware('auth');

Route::get('/roles/edit/{id}', [RoleController::class, 'edit'])
    ->middleware('auth');

Route::post('/roles/update', [RoleController::class, 'update'])
    ->middleware('auth');

//PERMISSION
Route::get('/permissions/read', [PermissionController::class, 'index'])
    ->middleware('auth');

Route::post('/permissions/store', [PermissionController::class, 'store'])
    ->middleware('auth');

Route::get('/permissions/edit/{id}', [PermissionController::class, 'edit'])
    ->middleware('auth');

Route::post('/permissions/update', [PermissionController::class, 'update'])
    ->middleware('auth');

//USER
Route::get('/register', [RegisteredUserController::class, 'create'])
    ->middleware('guest')
    ->name('register');

Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('guest');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware('guest');

Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])
    ->middleware('guest')
    ->name('password.request');

Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('guest')
    ->name('password.email');

Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])
    ->middleware('guest')
    ->name('password.reset');

Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('guest')
    ->name('password.update');

Route::get('/verify-email', [EmailVerificationPromptController::class, '__invoke'])
    ->middleware('auth')
    ->name('verification.notice');

Route::get('/verify-email/{id}/{hash}', [VerifyEmailController::class, '__invoke'])
    ->middleware(['auth', 'signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('verification.send');

Route::get('/confirm-password', [ConfirmablePasswordController::class, 'show'])
    ->middleware('auth')
    ->name('password.confirm');

Route::post('/confirm-password', [ConfirmablePasswordController::class, 'store'])
    ->middleware('auth');

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// uploads
Route::get('/uploads/task/read', [UploadController::class, 'getUploads'])
    ->middleware(['auth', 'permission:access uploads']);

Route::get('/uploads/exception/read', [UploadController::class, 'getUploadsException'])
    ->middleware('auth');

Route::get('/uploads/complete/read', [UploadController::class, 'getUploadsComplete'])
    ->middleware('auth');

Route::get('/uploads/task/status', [UploadController::class, 'getUploadsStatus'])
    ->middleware('auth');

Route::post('/uploads/task/store', [UploadController::class, 'store'])
    ->middleware('auth');

Route::delete('/uploads/task/destroy/{id}', [UploadController::class, 'destroy'])
    ->middleware('auth');

Route::get('/uploads/task/edit/{id}', [UploadController::class, 'edit'])
    ->middleware('auth');

Route::post('/uploads/task/update', [UploadController::class, 'update'])
    ->middleware('auth');

Route::post('/uploads/task/update/status', [UploadController::class, 'updateStatus'])
    ->middleware('auth');

Route::post('/uploads/exception/runall', [UploadController::class, 'runAll'])
    ->middleware('auth');

Route::post('/uploads/exception/runall', [UploadController::class, 'runAll'])
    ->middleware('auth');

Route::post('/upload/exception-details', [UploadController::class, 'getExceptionDetails'])
    ->middleware('auth');

Route::get('/upload/success-history', [UploadController::class, 'getUploadSuccessHistory'])
    ->middleware('auth');

// Accounts
Route::get('/accounts/list/read', [AccountController::class, 'getAccounts'])
    ->middleware('auth');

Route::post('/accounts/list/store', [AccountController::class, 'store'])
    ->middleware('auth');

Route::delete('/accounts/list/destroy/{id}', [AccountController::class, 'destroy'])
    ->middleware('auth');

Route::get('/accounts/list/edit/{id}', [AccountController::class, 'edit'])
    ->middleware('auth');

Route::post('/accounts/list/update', [AccountController::class, 'update'])
    ->middleware('auth');

// Actions
Route::get('/actions/cron/read', [ActionController::class, 'getActions'])
    ->middleware('auth');

Route::post('/actions/cron/store', [ActionController::class, 'store'])
    ->middleware('auth');

Route::delete('/actions/cron/destroy/{id}', [ActionController::class, 'destroy'])
    ->middleware('auth');

Route::get('/actions/cron/edit/{id}', [ActionController::class, 'edit'])
    ->middleware('auth');

Route::post('/actions/cron/update', [ActionController::class, 'update'])
    ->middleware('auth');

Route::post('/actions/cron/update/status', [ActionController::class, 'updateStatus'])
    ->middleware('auth');

// Brands
Route::get('/brands/brand/read', [BrandController::class, 'getBrands'])
    ->middleware('auth');

Route::post('/brands/brand/store', [BrandController::class, 'store'])
    ->middleware('auth');

Route::delete('/brands/brand/destroy/{id}', [BrandController::class, 'destroy'])
    ->middleware('auth');

Route::get('/brands/brand/edit/{id}', [BrandController::class, 'edit'])
    ->middleware('auth');

Route::post('/brands/brand/update', [BrandController::class, 'update'])
    ->middleware('auth');

// Channels
Route::get('/channels/channel/read', [ChannelController::class, 'getChannels'])
    ->middleware('auth');

Route::post('/channels/channel/store', [ChannelController::class, 'store'])
    ->middleware('auth');

Route::delete('/channels/channel/destroy/{id}', [ChannelController::class, 'destroy'])
    ->middleware('auth');

Route::get('/channels/channel/edit/{id}', [ChannelController::class, 'edit'])
    ->middleware('auth');

Route::post('/channels/channel/update', [ChannelController::class, 'update'])
    ->middleware('auth');

// Comments
Route::get('/comments/comment-list/read', [CommentController::class, 'getComments'])
    ->middleware('auth');

Route::post('/comments/comment-list/store', [CommentController::class, 'store'])
    ->middleware('auth');

Route::delete('/comments/comment-list/destroy/{id}', [CommentController::class, 'destroy'])
    ->middleware('auth');

Route::get('/comments/comment-list/edit/{id}', [CommentController::class, 'edit'])
    ->middleware('auth');

Route::post('/comments/comment-list/update', [CommentController::class, 'update'])
    ->middleware('auth');

// Comments-Categories
Route::get('/comments/comment-categories/read', [CommentCategoryController::class, 'getCommentCategories'])
    ->middleware('auth');

Route::get('/comments/comment-categories/filter', [CommentCategoryController::class, 'getCommentCategoriesByFilters'])
    ->middleware('auth');

Route::post('/comments/comment-categories/store', [CommentCategoryController::class, 'store'])
    ->middleware('auth');

Route::delete('/comments/comment-categories/destroy/{id}', [CommentCategoryController::class, 'destroy'])
    ->middleware('auth');

Route::get('/comments/comment-categories/edit/{id}', [CommentCategoryController::class, 'edit'])
    ->middleware('auth');

Route::post('/comments/comment-categories/update', [CommentCategoryController::class, 'update'])
    ->middleware('auth');

// Import
Route::post('/import/data', [ImportController::class, 'import'])
    ->middleware('auth');

// Device
Route::get('/devices/device/read', [DeviceController::class, 'getDevices'])
    ->middleware('auth');

Route::get('/devices/device/status', [DeviceController::class, 'getDevicesStatus'])
    ->middleware('auth');

Route::post('/devices/device/store', [DeviceController::class, 'store'])
    ->middleware('auth');

Route::delete('/devices/device/destroy/{id}', [DeviceController::class, 'destroy'])
    ->middleware('auth');

Route::get('/devices/device/edit/{id}', [DeviceController::class, 'edit'])
    ->middleware('auth');

Route::post('/devices/device/update', [DeviceController::class, 'update'])
    ->middleware('auth');

Route::post('/devices/device/update-status', [DeviceController::class, 'updateStatus'])
    ->middleware('auth');

Route::post('/devices/device/update-device-group', [DeviceController::class, 'updateDeviceGroup'])
    ->middleware('auth');

// DeviceGroup
Route::get('/devices/group/read', [DeviceGroupController::class, 'getGroups'])
    ->middleware('auth');

Route::get('/devices/group/filter', [DeviceGroupController::class, 'getGroupsByFilter'])
    ->middleware('auth');

Route::post('/devices/group/store', [DeviceGroupController::class, 'store'])
    ->middleware('auth');

Route::delete('/devices/group/destroy/{id}', [DeviceGroupController::class, 'destroy'])
    ->middleware('auth');

Route::get('/devices/group/edit/{id}', [DeviceGroupController::class, 'edit'])
    ->middleware('auth');

Route::post('/devices/group/update', [DeviceGroupController::class, 'update'])
    ->middleware('auth');

// EngagementViews
Route::get('/engagements/views/read', [EngagementViewController::class, 'getEngagementViews'])
    ->middleware('auth');

Route::post('/engagements/views/store', [EngagementViewController::class, 'store'])
    ->middleware('auth');

Route::delete('/engagements/views/destroy/{id}', [EngagementViewController::class, 'destroy'])
    ->middleware('auth');

Route::get('/engagements/views/edit/{id}', [EngagementViewController::class, 'edit'])
    ->middleware('auth');

Route::post('/engagements/views/update', [EngagementViewController::class, 'update'])
    ->middleware('auth');

Route::post('/engagements/views/update/status', [EngagementViewController::class, 'updateStatus'])
    ->middleware('auth');

// EngagementComments
Route::get('/engagements/comments/read', [EngagementCommentController::class, 'getEngagementComments'])
    ->middleware('auth');

Route::post('/engagements/comments/store', [EngagementCommentController::class, 'store'])
    ->middleware('auth');

Route::delete('/engagements/comments/destroy/{id}', [EngagementCommentController::class, 'destroy'])
    ->middleware('auth');

Route::get('/engagements/comments/edit/{id}', [EngagementCommentController::class, 'edit'])
    ->middleware('auth');

Route::post('/engagements/comments/update', [EngagementCommentController::class, 'update'])
    ->middleware('auth');

Route::post('/engagements/comments/update/status', [EngagementCommentController::class, 'updateStatus'])
    ->middleware('auth');

// LiveComments
Route::get('/live/comments/read', [LiveCommentController::class, 'getLiveComments'])
    ->middleware('auth');

Route::post('/live/comments/store', [LiveCommentController::class, 'store'])
    ->middleware('auth');

Route::delete('/live/comments/destroy/{id}', [LiveCommentController::class, 'destroy'])
    ->middleware('auth');

Route::get('/live/comments/edit/{id}', [LiveCommentController::class, 'edit'])
    ->middleware('auth');

Route::post('/live/comments/update', [LiveCommentController::class, 'update'])
    ->middleware('auth');

Route::post('/live/comments/update/status', [LiveCommentController::class, 'updateStatus'])
    ->middleware('auth');

// LiveViews
Route::get('/live/views/read', [LiveViewController::class, 'getLiveViews'])
    ->middleware('auth');

Route::post('/live/views/store', [LiveViewController::class, 'store'])
    ->middleware('auth');

Route::delete('/live/views/destroy/{id}', [LiveViewController::class, 'destroy'])
    ->middleware('auth');

Route::get('/live/views/edit/{id}', [LiveViewController::class, 'edit'])
    ->middleware('auth');

Route::post('/live/views/update', [LiveViewController::class, 'update'])
    ->middleware('auth');

Route::post('/live/views/update/status', [LiveViewController::class, 'updateStatus'])
    ->middleware('auth');

// Log
Route::get('/logs/list/{logFileName}', [LogController::class, 'showLogs'])
    ->middleware('auth');

Route::get('/logs/list', [LogController::class, 'getLogList'])
    ->middleware('auth');

// Helper
Route::get('/helper/check-task-status/{model}/{id}', [HelperController::class, 'checkTaskStatus']);
