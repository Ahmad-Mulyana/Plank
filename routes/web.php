<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\ColumnController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskImageController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskAttachmentController;

// Landing page = halaman login.
// User yang sudah login otomatis diteruskan ke Boards oleh middleware guest.
Route::get('/', function () {
    return redirect()->route('login');
});

// Dashboard menjadi alias/redirect ke halaman Boards
Route::get('/dashboard', function () {
    return redirect()->route('boards.index');
})->middleware('auth')->name('dashboard');

Route::middleware('auth')->group(function () {

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    // Board (index = daftar card, show = halaman board by id)
    Route::resource('boards', BoardController::class)
        ->except(['create', 'edit']);

    // Kolom board (hanya pemilik): tambah, ganti nama, hapus
    Route::resource('boards.columns', ColumnController::class)
        ->shallow()
        ->only(['store', 'update', 'destroy']);

    // Task: halaman create (per board), edit/update/destroy (shallow), pindah kolom
    Route::resource('boards.tasks', TaskController::class)
        ->shallow()
        ->only(['create', 'store', 'edit', 'update', 'destroy']);

    Route::patch('/tasks/{task}/move', [TaskController::class, 'move'])
        ->name('tasks.move');

    Route::post('/tasks/{task}/attachments', [TaskAttachmentController::class, 'store'])
        ->name('tasks.attachments.store');

    Route::patch('/tasks/{task}/attachments/{image}', [TaskAttachmentController::class, 'update'])
        ->scopeBindings()->name('tasks.attachments.update');

    Route::delete('/tasks/{task}/attachments/{image}', [TaskAttachmentController::class, 'destroy'])
        ->scopeBindings()->name('tasks.attachments.destroy');
        
    // Label board (hanya pemilik)
    Route::resource('boards.labels', LabelController::class)
        ->shallow()
        ->only(['store', 'update', 'destroy']);

    // Anggota Tim (daftar board) + anggota per board
    Route::get('/members', [MemberController::class, 'index'])
        ->name('members.index');

    Route::get('/boards/{board}/members', [MemberController::class, 'show'])
        ->name('members.show');

    Route::post('/boards/{board}/members', [MemberController::class, 'store'])
        ->name('members.store');

    Route::delete('/boards/{board}/members/{user}', [MemberController::class, 'destroy'])
        ->name('members.destroy');

    Route::resource('tasks.images', TaskImageController::class)
    ->scoped()
    ->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::get('/tasks/{task}/images/{image}/content', [TaskImageController::class, 'content'])
    ->scopeBindings()
    ->name('tasks.images.content');
});

require __DIR__.'/auth.php';
