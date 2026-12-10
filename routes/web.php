<?php

use App\Http\Controllers\ComentarioController;
use App\Http\Controllers\HistoricoController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PontoColetaController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('dashboard', [PostController::class, 'dashboard'])->name('dashboard');
Route::post('/auth/guest-destination', function (Request $request) {
    $validated = $request->validate([
        'destination' => ['required', 'in:login,register'],
    ]);

    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route($validated['destination']);
})->middleware('auth')->name('auth.guest-destination');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/notificacoes', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notificacoes/marcar-todas-como-lidas', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
    Route::post('/notificacoes/{notification}/marcar-como-lida', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
    Route::get('pontos-de-coleta', [PontoColetaController::class, 'index'])->name('collection-points.index');
    Route::post('/posts/{post}/comentarios', [ComentarioController::class, 'store'])->name('comentarios.store');
    Route::patch('/comentarios/{comentario}', [ComentarioController::class, 'update'])->name('comentarios.update');
    Route::delete('/comentarios/{comentario}', [ComentarioController::class, 'destroy'])->name('comentarios.destroy');
    Route::post('/comentarios/{comentario}/curtir', [ComentarioController::class, 'toggleLike'])->name('comentarios.curtir');
    Route::post('/posts/{post}/curtir', [PostController::class, 'toggleLike'])->name('posts.curtir');
    Route::post('/posts/{post}/salvar', [PostController::class, 'toggleSave'])->name('posts.salvar');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::view('/jogo', 'pages.jogo.index')->name('jogo');
    Route::prefix('posts')->name('posts.')->group(function () {
        Route::get('/salvos', [PostController::class, 'saved'])->name('saved');
        Route::delete('/{post}', [PostController::class, 'destroy'])->name('destroy');
        Route::get('/', [PostController::class, 'index'])->name('index');
        Route::get('/create', [PostController::class, 'create'])->name('create');
        Route::post('/', [PostController::class, 'store'])->name('store');
        Route::get('/{post}/edit', [PostController::class, 'edit'])->name('edit');
        Route::put('/{post}', [PostController::class, 'update'])->name('update');
        Route::post('/{post}/coletar', [PostController::class, 'coletar'])->name('coletar');

    });
});

require __DIR__.'/settings.php';

Route::middleware('auth')->prefix('historico')->name('historico.')->group(function () {
    Route::get('/doacoes', [HistoricoController::class, 'doacoes'])->name('doacoes');
    Route::get('/coletas', [HistoricoController::class, 'coletas'])->name('coletas');
});
