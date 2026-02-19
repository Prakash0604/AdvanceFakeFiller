<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SchemaController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ConnectionController;
use App\Http\Controllers\ApiController;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// Route::get('/', function () {
//     return view('welcome');
// });

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

Route::resource('/schemas', SchemaController::class);
Route::get('/schemas/{schema}/run',   [SchemaController::class, 'run'])->name('schemas.run');

Route::get('/connections', [ConnectionController::class, 'index'])->name('connections.index');
Route::post('/connections', [ConnectionController::class, 'store'])->name('connections.store');
Route::delete('/connections/{connection}', [ConnectionController::class, 'destroy'])->name('connections.destroy');

Route::get('/logs', [LogController::class, 'index'])->name('logs.index');
Route::post('/logs/clear', [LogController::class, 'clear'])->name('logs.clear');

Route::prefix('api')->group(function () {
    Route::post('/schemas/{schema}/run', [ApiController::class, 'runSchema']);
    Route::get('/connections/{connection}/tables', [ApiController::class, 'getTables'])->where('connection', '[0-9]+');
    Route::get('/connections/default/tables', [ApiController::class, 'getTables'])->defaults('connection', 'default');

    Route::get('/connections/{connection}/columns/{table}', [ApiController::class, 'getColumns'])->where('connection', '[0-9]+');
    Route::get('/connections/default/columns/{table}', [ApiController::class, 'getColumns'])->defaults('connection', 'default');

    Route::post('/connections/{connection}/test', [ApiController::class, 'testConnection'])->where('connection', '[0-9]+');
    Route::post('/connections/default/test', [ApiController::class, 'testDefaultConnection']);

    Route::post('/connections/test-inline', [ApiController::class, 'testInlineConnection']);
});
