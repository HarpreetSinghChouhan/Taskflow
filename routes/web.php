<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Pm\ProjectController as PmProjectController;
use App\Http\Controllers\Pm\TaskController as PmTaskController;
use App\Http\Controllers\Pm\TeamLeaderController as PmTeamLeaderController;
use App\Http\Controllers\Tl\TaskController as TlTaskController;
use App\Http\Controllers\Employee\TaskController as EmployeeTaskController; 
use App\Http\Controllers\Employee\TeamController as EmployeeTeamController;
use App\Http\Controllers\Tl\TeamController as TlTeamController;
use App\Http\Controllers\Admin\HourAllotmentController as AdminHourAllotmentController;
use App\Http\Controllers\Pm\HourRequestController as PmHourRequestController;
use App\Http\Controllers\Admin\ConfirmationController as AdminConfirmationController;
use App\Http\Controllers\Admin\TaskController as AdminTaskController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Public Landing Page
Route::get('/', [HomeController::class, 'index'])->name('home');

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// 👑 Admin Portal (Only accessible by Admin)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', fn() => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');

    // Team & Role Management (PM, TL, Employee)
    Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
    Route::resource('users', UserController::class);
    Route::resource('projects', ProjectController::class);
    Route::get('/hour-requests', [AdminHourAllotmentController::class, 'index'])->name('hours.index');
    Route::patch('/hour-requests/{allotment}', [AdminHourAllotmentController::class, 'decide'])->name('hours.decide');
    Route::patch('/hour-requests/{allotment}/hours', [AdminHourAllotmentController::class, 'updateHours'])->name('hours.update');
    Route::get('/confirmations', [AdminConfirmationController::class, 'index'])->name('confirmations.index');
    Route::post('/confirmations/{task}', [AdminConfirmationController::class, 'confirm'])->name('confirmations.confirm');
    Route::get('/tasks/{task}', [AdminTaskController::class, 'show'])->name('tasks.show');  
    Route::get('/projects/{project}/tasks/create', [AdminTaskController::class, 'create'])->name('tasks.create');
    Route::post('/projects/{project}/tasks', [AdminTaskController::class, 'store'])->name('tasks.store');
    Route::get('/tasks/{task}/edit', [AdminTaskController::class, 'edit'])->name('tasks.edit');
    Route::put('/tasks/{task}', [AdminTaskController::class, 'update'])->name('tasks.update');
    Route::delete('/tasks/{task}', [AdminTaskController::class, 'destroy'])->name('tasks.destroy');
    Route::post('/tasks/{task}/hours', [AdminTaskController::class, 'addHours'])->name('tasks.hours');
});

// 📋 Project Manager Portal (Only accessible by Project Manager)
Route::middleware(['auth', 'role:project_manager'])->group(function () {
    Route::get('/pm', fn() => redirect()->route('pm.dashboard'));
    Route::get('/pm/dashboard', [DashboardController::class, 'pm'])->name('pm.dashboard');
    Route::get('/pm/projects', [PmProjectController::class, 'index'])->name('pm.projects.index');
    Route::get('/pm/projects/{project}/edit', [PmProjectController::class, 'edit'])->name('pm.projects.edit');
    Route::put('/pm/projects/{project}', [PmProjectController::class, 'update'])->name('pm.projects.update');
    Route::get('/pm/tasks', [PmTaskController::class, 'overview'])->name('pm.tasks.overview');
    Route::get('/pm/tasks/{task}', [PmTaskController::class, 'show'])->name('pm.tasks.show');
    Route::post('/pm/tasks/{task}/review', [PmTaskController::class, 'review'])->name('pm.tasks.review');
    Route::get('/pm/projects/{project}/board', [PmTaskController::class, 'board'])->name('pm.tasks.board');
    Route::patch('/pm/tasks/{task}/move', [PmTaskController::class, 'move'])->name('pm.tasks.move');
    Route::get('/pm/projects/{project}/tasks', [PmTaskController::class, 'index'])->name('pm.tasks.index');
    Route::get('/pm/projects/{project}/tasks/create', [PmTaskController::class, 'create'])->name('pm.tasks.create');
    Route::post('/pm/projects/{project}/tasks', [PmTaskController::class, 'store'])->name('pm.tasks.store');
    Route::get('/pm/tasks/{task}/edit', [PmTaskController::class, 'edit'])->name('pm.tasks.edit');
    Route::put('/pm/tasks/{task}', [PmTaskController::class, 'update'])->name('pm.tasks.update');
    Route::delete('/pm/tasks/{task}', [PmTaskController::class, 'destroy'])->name('pm.tasks.destroy');
    Route::get('/pm/team-leaders', [PmTeamLeaderController::class, 'index'])->name('pm.team-leaders.index');
    Route::post('/pm/tasks/{task}/hours', [PmHourRequestController::class, 'store'])->name('pm.tasks.hours.store');
});
  
// 👥 Team Leader Portal (Only accessible by Team Leader)
Route::middleware(['auth', 'role:team_leader'])->group(function () {
    Route::get('/tl', fn() => redirect()->route('tl.dashboard'));
    Route::get('/tl/dashboard', [DashboardController::class, 'tl'])->name('tl.dashboard');
    Route::get('/tl/tasks', [TlTaskController::class, 'index'])->name('tl.tasks.index');
    Route::get('/tl/tasks/{task}', [TlTaskController::class, 'show'])->name('tl.tasks.show');
    Route::patch('/tl/tasks/{task}/employee', [TlTaskController::class, 'assignEmployee'])->name('tl.tasks.assign');
    Route::post('/tl/tasks/{task}/review', [TlTaskController::class, 'review'])->name('tl.tasks.review');
    Route::get('/tl/tasks/{task}/detail', [TlTaskController::class, 'detail'])->name('tl.tasks.detail');
    Route::patch('/tl/tasks/{task}/logs/{log}', [TlTaskController::class, 'updateLog'])->name('tl.tasks.logs.update');
    Route::get('/tl/team', [TlTeamController::class, 'index'])->name('tl.team.index');
    
});

// 👤 Developer Portal (Only accessible by Employee)
Route::middleware(['auth', 'role:employee'])->group(function () {
    Route::get('/employee', fn() => redirect()->route('employee.dashboard'));
    Route::get('/employee/dashboard', [DashboardController::class, 'employee'])->name('employee.dashboard');
    Route::get('/employee/tasks', [EmployeeTaskController::class, 'index'])->name('employee.tasks.index');
    Route::get('/employee/tasks/{task}', [EmployeeTaskController::class, 'show'])->name('employee.tasks.show');
    Route::patch('/employee/tasks/{task}/status', [EmployeeTaskController::class, 'updateStatus'])->name('employee.tasks.status');
    Route::post('/employee/tasks/{task}/logs', [EmployeeTaskController::class, 'storeLog'])->name('employee.tasks.logs.store');
    Route::get('/employee/team', [EmployeeTeamController::class, 'team'])->name('employee.team');
    Route::get('/employee/projects', [EmployeeTeamController::class, 'projects'])->name('employee.projects');
    Route::post('/employee/tasks/{task}/review', [EmployeeTaskController::class, 'submitReview'])->name('employee.tasks.review');
    Route::post('/employee/tasks/{task}/reason', [EmployeeTaskController::class, 'replyReason'])->name('employee.tasks.reason');
    Route::get('/employee/tasks/{task}/report', [EmployeeTaskController::class, 'report'])->name('employee.tasks.report');
});
// Notifications (every logged-in user)
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/{notification}/open', [NotificationController::class, 'open'])->name('open');
    Route::patch('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
    Route::patch('/{notification}/unread', [NotificationController::class, 'markUnread'])->name('unread');
    Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
});

// Profile (every logged-in user)
Route::middleware('auth')->prefix('profile')->name('profile.')->group(function () {
    Route::get('/', [ProfileController::class, 'edit'])->name('edit');
    Route::patch('/', [ProfileController::class, 'update'])->name('update');
    Route::put('/password', [ProfileController::class, 'password'])->name('password');
});
// Messages (employee, team leader and project manager)
Route::middleware([
    'auth',
    'role:admin,project_manager,team_leader,employee'
])->prefix('messages')->name('messages.')->group(function () {

    Route::get('/', [MessageController::class, 'index'])
        ->name('index');

    Route::patch('/item/{message}', [MessageController::class, 'update'])
        ->name('update');

    Route::delete('/item/{message}', [MessageController::class, 'destroy'])
        ->name('destroy');

    Route::patch('/item/{message}/unread', [MessageController::class, 'markUnread'])
        ->name('unread');

    Route::get('/{user}', [MessageController::class, 'show'])
        ->name('show');

    Route::post('/{user}', [MessageController::class, 'store'])
        ->name('store');

    Route::post('/{user}/read', [MessageController::class, 'markRead'])
        ->name('read');

});

Route::get('/account/verify/{user}', [AuthController::class, 'verify'])
    ->middleware('signed')
    ->name('account.verify');