<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\IssueController;
use App\Http\Controllers\IssueLinkController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavedFilterController;
use App\Http\Controllers\SprintController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\WorklogController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->controller(AuthController::class)->group(function () {
    Route::get('login', 'loginForm')->name('login');
    Route::post('login', 'login')->middleware('throttle:login');
    Route::get('register', 'registerForm')->name('register');
    Route::post('register', 'register')->middleware('throttle:register');
    Route::get('forgot-password', 'forgotForm')->name('password.request');
    Route::post('forgot-password', 'sendResetLink')->middleware('throttle:password-email')->name('password.email');
    Route::get('reset-password/{token}', 'resetForm')->name('password.reset');
    Route::post('reset-password', 'resetPassword')->middleware('throttle:password-reset')->name('password.update');
    Route::get('two-factor-challenge', 'twoFactorForm')->name('two-factor.login');
    Route::post('two-factor-challenge', 'twoFactorLogin')->middleware('throttle:two-factor');
});

Route::middleware(['auth', 'throttle:app'])->group(function () {
    Route::controller(AuthController::class)->group(function () {
        Route::post('logout', 'logout')->name('logout');
        Route::get('email/verify', 'verifyNotice')->name('verification.notice');
        Route::get('email/verify/{id}/{hash}', 'verify')->middleware(['signed:relative', 'throttle:verify'])->name('verification.verify');
        Route::post('email/verification-notification', 'resendVerification')->middleware('throttle:verify-send')->name('verification.send');
    });
    Route::controller(ProfileController::class)->prefix('profile')->name('profile')->group(function () {
        Route::get('/', 'show');
        Route::put('/', 'update')->middleware('throttle:sensitive')->name('.update');
        Route::middleware('throttle:sensitive')->name('.')->group(function () {
            Route::post('two-factor', 'enableTwoFactor')->name('2fa.enable');
            Route::post('two-factor/confirm', 'confirmTwoFactor')->name('2fa.confirm');
            Route::post('two-factor/recovery-codes', 'recoveryCodes')->name('2fa.recovery');
            Route::delete('two-factor', 'disableTwoFactor')->name('2fa.disable');
            Route::delete('sessions', 'logoutOtherSessions')->name('sessions.destroy');
        });
    });
});

Route::middleware(['auth', 'verified', 'throttle:app', 'throttle:writes'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('teams/join', [TeamController::class, 'join'])->middleware('throttle:invites')->name('teams.join');
    Route::resource('teams', TeamController::class)->except(['create', 'edit']);
    Route::controller(TeamController::class)->prefix('teams/{team}')->name('teams.')->group(function () {
        Route::post('leave', 'leave')->name('leave');
        Route::post('code', 'regenerateCode')->name('code');
        Route::put('members/{user}', 'updateMember')->name('members.update');
        Route::delete('members/{user}', 'removeMember')->name('members.destroy');
    });

    Route::controller(InvitationController::class)->name('invitations.')->group(function () {
        Route::post('teams/{team}/invitations', 'store')->middleware('throttle:invites')->name('store');
        Route::post('invitations/{invitation}/accept', 'accept')->name('accept');
        Route::post('invitations/{invitation}/decline', 'decline')->name('decline');
        Route::delete('invitations/{invitation}', 'destroy')->name('destroy');
    });

    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::controller(ProjectController::class)->prefix('projects/{project}')->name('projects.')->group(function () {
        Route::get('/', 'board')->name('board');
        Route::get('backlog', 'backlog')->name('backlog');
        Route::get('issues', [IssueController::class, 'projectIndex'])->name('issues');
        Route::get('reports', [ReportController::class, 'show'])->name('reports');
        Route::get('settings', 'settings')->name('settings');
        Route::get('meta', 'meta')->name('meta');
        Route::put('/', 'update')->name('update');
        Route::delete('/', 'destroy')->name('destroy');
    });

    Route::controller(StatusController::class)->name('statuses.')->group(function () {
        Route::post('projects/{project}/statuses', 'store')->name('store');
        Route::put('statuses/{status}', 'update')->name('update');
        Route::delete('statuses/{status}', 'destroy')->name('destroy');
    });

    Route::controller(SprintController::class)->name('sprints.')->group(function () {
        Route::post('projects/{project}/sprints', 'store')->name('store');
        Route::put('sprints/{sprint}', 'update')->name('update');
        Route::post('sprints/{sprint}/start', 'start')->name('start');
        Route::post('sprints/{sprint}/complete', 'complete')->name('complete');
        Route::delete('sprints/{sprint}', 'destroy')->name('destroy');
    });

    Route::controller(IssueController::class)->name('issues.')->group(function () {
        Route::post('issues/move', 'move')->name('move');
        Route::post('issues/bulk', 'bulk')->name('bulk');
        Route::get('issues/export', 'export')->name('export');
        Route::get('issues/search', 'search')->name('search');
        Route::post('issues/{issue}/clone', 'clone')->name('clone');
        Route::post('issues/{issue}/watch', 'watch')->name('watch');
        Route::post('issues/{issue}/restore', 'restore')->withTrashed()->name('restore');
        Route::delete('issues/{issue}/force', 'forceDestroy')->withTrashed()->name('forceDestroy');
    });
    Route::resource('issues', IssueController::class)->except(['create', 'edit']);

    Route::post('issues/{issue}/links', [IssueLinkController::class, 'store'])->name('links.store');
    Route::delete('links/{link}', [IssueLinkController::class, 'destroy'])->name('links.destroy');
    Route::post('issues/{issue}/worklogs', [WorklogController::class, 'store'])->name('worklogs.store');
    Route::delete('worklogs/{worklog}', [WorklogController::class, 'destroy'])->name('worklogs.destroy');
    Route::post('filters', [SavedFilterController::class, 'store'])->name('filters.store');
    Route::delete('filters/{filter}', [SavedFilterController::class, 'destroy'])->name('filters.destroy');

    Route::controller(CommentController::class)->name('comments.')->group(function () {
        Route::post('issues/{issue}/comments', 'store')->name('store');
        Route::put('comments/{comment}', 'update')->name('update');
        Route::delete('comments/{comment}', 'destroy')->name('destroy');
    });

    Route::controller(AttachmentController::class)->name('attachments.')->group(function () {
        Route::post('issues/{issue}/attachments', 'store')->middleware('throttle:uploads')->name('store');
        Route::get('attachments/{attachment}', 'show')->name('show');
        Route::delete('attachments/{attachment}', 'destroy')->name('destroy');
    });

    Route::controller(NotificationController::class)->name('notifications.')->group(function () {
        Route::get('notifications', 'index')->name('index');
        Route::get('notifications/feed', 'feed')->name('feed');
        Route::post('notifications/read-all', 'readAll')->name('readAll');
        Route::get('notifications/{notification}', 'open')->name('open');
    });
});
