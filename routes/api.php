<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\FamilyController;
use App\Http\Controllers\Api\IncomeController;
use App\Http\Controllers\Api\MealieRecipeController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\ShoppingListController;
use App\Http\Middleware\RequireFullToken;
use Illuminate\Support\Facades\Route;

// ── Public ────────────────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
});

Route::get('/health', fn() => response()->json(['status' => 'ok', 'version' => '1.0']));

// ── Mealie-compatible recipes ─────────────────────────────────────────────────
// For SparkyFitness and anything else that reads recipes from Mealie: add
// Oikolog there as a Mealie provider, with a token from Settings that may read
// recipes and nothing else. See MealieRecipeController.
Route::middleware(['auth:sanctum', 'throttle:120,1'])->group(function () {
    Route::get('/recipes', [MealieRecipeController::class, 'index']);
    Route::get('/recipes/{slug}', [MealieRecipeController::class, 'show']);
});
// Unauthenticated, as Mealie's media paths are; the uuid is the key.
Route::get('/media/recipes/{uuid}/images/{file}', [MealieRecipeController::class, 'image'])
    ->middleware('throttle:120,1')
    ->whereUuid('uuid');

// ── Authenticated ─────────────────────────────────────────────────────────────
// Full tokens and browser sessions only: a recipes key stops at the group above.
Route::middleware(['auth:sanctum,web', RequireFullToken::class])->group(function () {

    Route::prefix('auth')->group(function () {
        Route::get('/me',          [AuthController::class, 'me']);
        Route::put('/profile',     [AuthController::class, 'updateProfile']);
        Route::put('/password',    [AuthController::class, 'updatePassword'])->middleware('throttle:5,1');
        Route::post('/logout',     [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutAll']);
    });

    Route::prefix('bills')->group(function () {
        Route::get('/stats',           [BillController::class, 'stats']);
        Route::get('/series', [BillController::class, 'series']);
        Route::get('/',                [BillController::class, 'index']);
        Route::post('/',               [BillController::class, 'store']);
        Route::get('/{bill}',          [BillController::class, 'show']);
        Route::put('/{bill}',          [BillController::class, 'update']);
        Route::delete('/{bill}',       [BillController::class, 'destroy']);
        Route::post('/{bill}/pay',     [BillController::class, 'markPaid']);
        Route::get('/{bill}/payments', [BillController::class, 'payments']);
    });

    Route::get('/categories',          [CategoryController::class, 'index']);
    Route::post('/categories',         [CategoryController::class, 'store']);
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

    Route::prefix('income')->group(function () {
        Route::get('/stats', [IncomeController::class, 'stats']);
        Route::get('/', [IncomeController::class, 'index']);
        Route::post('/', [IncomeController::class, 'store']);
        Route::get('/{income}', [IncomeController::class, 'show']);
        Route::put('/{income}', [IncomeController::class, 'update']);
        Route::delete('/{income}', [IncomeController::class, 'destroy']);
        Route::post('/{income}/receive', [IncomeController::class, 'markReceived']);
    });

    Route::prefix('family')->group(function () {
        Route::get('/',                      [FamilyController::class, 'show']);
        Route::post('/',                     [FamilyController::class, 'create']);
        Route::post('/join',                 [FamilyController::class, 'join'])->middleware('throttle:family-join');
        Route::delete('/leave',              [FamilyController::class, 'leave']);
        Route::post('/regenerate-code',      [FamilyController::class, 'regenerateCode']);
        Route::delete('/members/{member}',   [FamilyController::class, 'removeMember']);
    });

    Route::prefix('shopping-lists')->group(function () {
        Route::get('/',                             [ShoppingListController::class, 'index']);
        Route::post('/',                            [ShoppingListController::class, 'store']);
        Route::get('/memory',                       [ShoppingListController::class, 'memory']);
        Route::get('/{list}',                       [ShoppingListController::class, 'show']);
        Route::post('/{list}/quick',                [ShoppingListController::class, 'quickAdd'])->middleware('throttle:120,1');
        Route::delete('/{list}/checked',            [ShoppingListController::class, 'clearChecked']);
        Route::put('/{list}/barcode-skips',         [ShoppingListController::class, 'skipBarcodes']);
        Route::put('/{list}/items/{item}/barcode',  [ShoppingListController::class, 'attachBarcode'])->middleware('throttle:60,1');
        Route::delete('/{list}/items/{item}/barcode', [ShoppingListController::class, 'detachBarcode']);
        Route::put('/{list}',                       [ShoppingListController::class, 'update']);
        Route::delete('/{list}',                    [ShoppingListController::class, 'destroy']);
        Route::post('/{list}/items',                [ShoppingListController::class, 'addItem']);
        Route::put('/{list}/items/{item}',          [ShoppingListController::class, 'updateItem']);
        Route::delete('/{list}/items/{item}',       [ShoppingListController::class, 'removeItem']);
        Route::patch('/{list}/items/{item}/toggle', [ShoppingListController::class, 'toggleItem']);
    });

    // Each lookup is a request to Open Food Facts on the user's behalf.
    Route::post('/shopping-lists/lookup-barcode', [ShoppingListController::class, 'lookupBarcode'])
        ->middleware('throttle:30,1');

    Route::prefix('products')->group(function () {
        Route::get('/categories', [ProductController::class, 'categories']);
        Route::get('/suggest', [ProductController::class, 'suggest']);
        Route::get('/', [ProductController::class, 'index']);
        Route::post('/', [ProductController::class, 'store']);
        Route::get('/{product}', [ProductController::class, 'show']);
        Route::put('/{product}', [ProductController::class, 'update']);
        Route::delete('/{product}', [ProductController::class, 'destroy']);
    });
});
