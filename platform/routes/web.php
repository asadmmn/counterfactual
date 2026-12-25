<?php

use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

Route::get('/', [WorkspaceController::class, 'index'])->name('workspace');
Route::get('/projects/{project}/compare', [WorkspaceController::class, 'compare'])->name('projects.compare');
Route::post('/projects', [WorkspaceController::class, 'storeProject'])->name('projects.store');
Route::post('/projects/{project}/scenarios', [WorkspaceController::class, 'storeScenario'])->name('scenarios.store');
Route::post('/scenarios/{scenario}/branch', [WorkspaceController::class, 'branch'])->name('scenarios.branch');
Route::post('/scenarios/{scenario}/run', [WorkspaceController::class, 'run'])->name('scenarios.run');
