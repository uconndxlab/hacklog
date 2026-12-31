<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\ApiTokenController;
use App\Http\Controllers\ColumnController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\InventoryEditorController;
use App\Http\Controllers\MajorOfficeController;
use App\Http\Controllers\PhaseController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFavoriteController;
use App\Http\Controllers\ProjectIntakeController;
use App\Http\Controllers\ProjectResourceController;
use App\Http\Controllers\ProjectStatusController;
use App\Http\Controllers\ProjectStrategicThemeController;
use App\Http\Controllers\ProjectTypeController;
use App\Http\Controllers\StrategicThemeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TaskAttachmentController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TeamDashboardController;
use App\Http\Controllers\TimeForecastController;
use App\Http\Controllers\TimelineController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\UsersController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
| Load the appropriate authentication routes based on the configured driver.
*/

$authDriver = config('hacklog_auth.driver', 'local');

if ($authDriver === 'entra') {
    require __DIR__.'/auth_entra.php';
} else {
    require __DIR__.'/auth_local.php';
}

// Public home
Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return redirect()->route('login');
});

// Protected application routes
Route::middleware('auth')->group(function () {

    // Personal Time Forecast
    Route::get('/my-time-forecast', [TimeForecastController::class, 'index'])
        ->name('time-forecast.index');

    Route::post('/my-time-forecast', [TimeForecastController::class, 'update'])
        ->name('time-forecast.update');

    Route::get('/search', SearchController::class)->name('search.global');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/preferences', [DashboardController::class, 'savePreference'])->name('dashboard.preferences');
    Route::get('/find-a-task', [TaskController::class, 'unassigned'])->name('tasks.unassigned');
    Route::post('/find-a-task/{task}/claim', [TaskController::class, 'claim'])->name('tasks.unassigned.claim');
    Route::get('/about', AboutController::class)->name('about');
    Route::get('/schedule', [ScheduleController::class, 'index'])->name('schedule.index');
    Route::get('/timeline', [TimelineController::class, 'index'])->name('timeline.index');
    Route::get('/team', [TeamDashboardController::class, 'index'])->name('team.dashboard');
    Route::get('/tokens', [ApiTokenController::class, 'index'])->name('tokens.index');
    Route::post('/tokens', [ApiTokenController::class, 'store'])->name('tokens.store');
    Route::delete('/tokens/{tokenId}', [ApiTokenController::class, 'destroy'])->name('tokens.destroy');

    // Admin-only: User management and task cleanup
    Route::middleware('admin')->group(function () {
        Route::resource('strategic-themes', StrategicThemeController::class)->only(['index', 'store', 'update']);
        Route::resource('users', UsersController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::get('users/{user}', [UserProfileController::class, 'show'])->name('users.show');
        Route::post('users/search', [UsersController::class, 'searchUsers'])->name('users.search');
        Route::post('users/lookup-netid', [UsersController::class, 'lookupNetid'])->name('users.lookup-netid');
        Route::get('admin/projects/{project}/phases/{phase}/tasks', [TaskController::class, 'adminIndex'])->name('admin.phases.tasks.index');
        Route::delete('admin/projects/{project}/phases/{phase}/tasks/bulk', [TaskController::class, 'bulkDelete'])->name('admin.phases.tasks.bulk-delete');
        Route::get('activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
        Route::get('projects-table', [ProjectController::class, 'tableView'])->name('projects.table');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/workload', [ReportController::class, 'workload'])->name('reports.workload');
        Route::get('reports/editor', [InventoryEditorController::class, 'index'])->name('reports.editor');
        Route::post('reports/inventory', [InventoryEditorController::class, 'store'])->name('reports.editor.store');
        Route::patch('reports/inventory/{project}', [InventoryEditorController::class, 'update'])->name('reports.editor.update');
    });

    Route::resource('tags', TagController::class)->except(['show']);
    Route::get('departments/nested-options', [DepartmentController::class, 'nestedOptions'])->name('departments.nested-options');
    Route::resource('departments', DepartmentController::class)->except(['show', 'create', 'edit']);
    Route::post('departments/{department}/nested', [DepartmentController::class, 'storeNested'])->name('departments.nested.store');
    Route::put('departments/{department}/nested/{nested}', [DepartmentController::class, 'updateNested'])->name('departments.nested.update');
    Route::delete('departments/{department}/nested/{nested}', [DepartmentController::class, 'destroyNested'])->name('departments.nested.destroy');
    Route::resource('major-offices', MajorOfficeController::class)->except(['show', 'create', 'edit']);
    Route::resource('project-statuses', ProjectStatusController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::resource('project-types', ProjectTypeController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('projects/kanban', [ProjectController::class, 'kanban'])->name('projects.kanban');
    Route::patch('projects/{project}/status', [ProjectController::class, 'moveProjectStatus'])->name('projects.status.move');
    Route::get('projects/{project}/strategic-theme', [ProjectStrategicThemeController::class, 'show'])->name('projects.strategic-theme.show');
    Route::patch('projects/{project}/strategic-theme', [ProjectStrategicThemeController::class, 'update'])->name('projects.strategic-theme.update');
    Route::resource('projects', ProjectController::class);
    Route::get('projects/{project}/merge', [ProjectController::class, 'merge'])->name('projects.merge');
    Route::get('projects/{project}/merge-targets/{target}/phases', [ProjectController::class, 'mergeTargetPhases'])->name('projects.merge-target-phases');
    Route::post('projects/{project}/merge', [ProjectController::class, 'mergeStore'])->name('projects.merge.store');
    Route::post('projects/{project}/favorite', [ProjectFavoriteController::class, 'toggle'])->name('projects.favorites.toggle');
    Route::get('projects/{project}/sharing', [ProjectController::class, 'sharing'])->name('projects.sharing');
    Route::post('projects/{project}/shares', [ProjectController::class, 'shareStore'])->name('projects.shares.store');
    Route::patch('projects/{project}/shares/{share}', [ProjectController::class, 'shareUpdate'])->name('projects.shares.update');
    Route::delete('projects/{project}/shares/{share}', [ProjectController::class, 'shareDestroy'])->name('projects.shares.destroy');
    Route::get('projects/{project}/board', [ProjectController::class, 'board'])->name('projects.board');
    Route::post('projects/{project}/board/create-default-columns', [ProjectController::class, 'createDefaultColumns'])->name('projects.board.create-default-columns');
    Route::get('projects/{project}/board/task-form', [ProjectController::class, 'taskForm'])->name('projects.board.task-form');
    Route::post('projects/{project}/board/tasks', [ProjectController::class, 'storeTask'])->name('projects.board.tasks.store');
    Route::get('projects/{project}/board/tasks/{task}/edit', [ProjectController::class, 'editTask'])->name('projects.board.tasks.edit');
    Route::get('projects/{project}/board/tasks/{task}', [ProjectController::class, 'showTask'])->name('projects.board.tasks.show');
    Route::put('projects/{project}/board/tasks/{task}', [ProjectController::class, 'updateTask'])->name('projects.board.tasks.update');
    Route::delete('projects/{project}/board/tasks/{task}', [ProjectController::class, 'deleteTask'])->name('projects.board.tasks.destroy');
    Route::post('projects/{project}/board/tasks/move', [ProjectController::class, 'moveTasks'])->name('projects.board.tasks.move-batch');
    Route::post('projects/{project}/board/tasks/status', [ProjectController::class, 'updateTasksStatus'])->name('projects.board.tasks.status-batch');
    Route::post('projects/{project}/board/tasks/assignees', [ProjectController::class, 'addTasksAssignees'])->name('projects.board.tasks.assignees-batch');
    Route::post('projects/{project}/board/tasks/{task}/assign-me', [ProjectController::class, 'assignTaskToMe'])->name('projects.board.tasks.assign-me');
    Route::post('projects/{project}/board/tasks/{task}/move', [ProjectController::class, 'moveTask'])->name('projects.board.tasks.move');
    Route::post('projects/{project}/board/tasks/{task}/comments', [ProjectController::class, 'storeComment'])->name('projects.board.tasks.comments.store');
    Route::delete('projects/{project}/board/tasks/{task}/comments/{comment}', [ProjectController::class, 'deleteComment'])->name('projects.board.tasks.comments.destroy');

    Route::get('projects/{project}/intake', [ProjectIntakeController::class, 'index'])->name('projects.intake.index');
    Route::post('projects/{project}/intake', [ProjectIntakeController::class, 'store'])->name('projects.intake.store');
    Route::get('projects/{project}/intake/{intake}', [ProjectIntakeController::class, 'show'])->name('projects.intake.show');
    Route::get('projects/{project}/intake/{intake}/status', [ProjectIntakeController::class, 'status'])->name('projects.intake.status');
    Route::post('projects/{project}/intake/{intake}/proposals/{proposal}/approve', [ProjectIntakeController::class, 'approveProposal'])->name('projects.intake.proposals.approve');
    Route::post('projects/{project}/intake/{intake}/proposals/bulk-approve', [ProjectIntakeController::class, 'bulkApproveProposals'])->name('projects.intake.proposals.bulk-approve');
    Route::post('projects/{project}/intake/{intake}/proposals/{proposal}/dismiss', [ProjectIntakeController::class, 'dismissProposal'])->name('projects.intake.proposals.dismiss');
    Route::post('projects/{project}/board/tasks/temp-trix-upload', [TaskAttachmentController::class, 'uploadForTrixTemporary'])->name('projects.board.tasks.attachments.trix-temp');
    Route::post('projects/{project}/board/tasks/{task}/attachments/trix', [TaskAttachmentController::class, 'uploadForTrix'])->name('projects.board.tasks.attachments.trix');
    Route::post('projects/{project}/board/tasks/{task}/attachments', [TaskAttachmentController::class, 'upload'])->name('projects.board.tasks.attachments.upload');
    Route::get('projects/{project}/board/tasks/{task}/attachments/{attachment}/download', [TaskAttachmentController::class, 'download'])->name('projects.board.tasks.attachments.download');
    Route::delete('projects/{project}/board/tasks/{task}/attachments/{attachment}', [TaskAttachmentController::class, 'destroy'])->name('projects.board.tasks.attachments.destroy');
    Route::post('projects/{project}/tasks', [ProjectController::class, 'storeProjectTask'])->name('projects.tasks.store');
    Route::get('projects/{project}/schedule', [ProjectController::class, 'schedule'])->name('projects.schedule');
    Route::get('projects/{project}/timeline', [ProjectController::class, 'timeline'])->name('projects.timeline');
    Route::resource('projects.phases', PhaseController::class);
    Route::resource('projects.phases.tasks', TaskController::class);
    Route::post('projects/{project}/phases/{phase}/tasks/{task}/move-up', [TaskController::class, 'moveUp'])
        ->name('projects.phases.tasks.move-up');
    Route::post('projects/{project}/phases/{phase}/tasks/{task}/move-down', [TaskController::class, 'moveDown'])
        ->name('projects.phases.tasks.move-down');
    Route::resource('projects.columns', ColumnController::class)->except(['show']);
    Route::resource('projects.resources', ProjectResourceController::class)->except(['show']);
    Route::post('projects/{project}/resources/temp-trix-upload', [ProjectResourceController::class, 'uploadForTrixTemporary'])->name('projects.resources.trix-temp');
    Route::post('projects/{project}/resources/{resource}/trix-upload', [ProjectResourceController::class, 'uploadForTrix'])->name('projects.resources.trix-upload');
    Route::post('projects/{project}/resources/{resource}/move-up', [ProjectResourceController::class, 'moveUp'])
        ->name('projects.resources.move-up');
    Route::post('projects/{project}/resources/{resource}/move-down', [ProjectResourceController::class, 'moveDown'])
        ->name('projects.resources.move-down');
});
