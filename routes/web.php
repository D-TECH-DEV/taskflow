<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TaskFlow Web Routes
|--------------------------------------------------------------------------
|
| Lightweight, session-backed task management for DevFest demonstration.
| All routes are strictly database-free and rely on Laravel session.
|
*/

Route::get('/', [TaskController::class, 'index'])->name('tasks.index');
Route::post('/tasks', [TaskController::class, 'store'])->name('tasks.store');
Route::patch('/tasks/{id}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
Route::delete('/tasks/{id}', [TaskController::class, 'destroy'])->name('tasks.destroy');
Route::post('/tasks/reset', [TaskController::class, 'reset'])->name('tasks.reset');
