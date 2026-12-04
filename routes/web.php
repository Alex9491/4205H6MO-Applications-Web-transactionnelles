<?php

use App\Http\Controllers\AdministrationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompteController;
use App\Http\Controllers\InscriptionController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\RecetteController;
use App\Http\Controllers\RechercheMenuController;
use App\Http\Controllers\RechercheRecetteController;
use App\Http\Middleware\EnsureManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

Route::get('/', [RecetteController::class, 'index'])->name('home');
Route::get('/compte', [CompteController::class, 'show'])
    ->middleware('auth')->name('account.show');

Route::get('/recherche/recettes', RechercheRecetteController::class)
    ->name('recherche.recettes');

Route::get('/recherche/menus', RechercheMenuController::class)
    ->name('recherche.menus');

Route::resource('recettes', RecetteController::class)
    ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'auth');

Route::resource('menus', MenuController::class)
    ->middlewareFor(['create', 'store', 'edit', 'update', 'destroy'], 'auth');

Route::post('/menus/{menu}/recettes', [MenuController::class, 'attachRecette'])
    ->middleware('auth')
    ->name('menus.recettes.attach');

Route::delete('/menus/{menu}/recettes/{recette}', [MenuController::class, 'detachRecette'])
    ->middleware('auth')
    ->name('menus.recettes.detach');

Route::get('/inscription', [InscriptionController::class, 'create'])
    ->middleware('guest')->name('register');

Route::post('/inscription', [InscriptionController::class, 'store'])
    ->middleware('guest')->name('register.store');

Route::get('/connexion', [AuthController::class, 'create'])
    ->middleware('guest')->name('login');

Route::post('/connexion', [AuthController::class, 'login'])
    ->middleware(['guest', 'throttle:6,1'])->name('login.store');

Route::post('/deconnexion', [AuthController::class, 'logout'])
    ->middleware('auth')->name('logout');

Route::delete('/recettes/{recette}/image', [RecetteController::class, 'destroyImage'])
    ->middleware('auth')
    ->name('recettes.image.destroy');

Route::get('/recits', function () {
    return view('recits');
})->name('recits');

Route::post('/langue', function (Request $request) {
    $data = $request->validate([
        'locale' => ['required', Rule::in(['fr', 'en'])],
    ]);

    $request->session()->put('locale', $data['locale']);

    return back();
})->name('locale.update');

Route::middleware(['auth', EnsureManager::class])->group(function () {
    Route::get('/administration', [AdministrationController::class, 'index'])
        ->name('admin.index');

    Route::delete('/administration/utilisateurs/{utilisateur}', [AdministrationController::class, 'destroy'])
        ->name('admin.utilisateurs.destroy');
});

Route::view('/app/{path?}', 'spa')
    ->where('path', '.*')
    ->name('spa');
