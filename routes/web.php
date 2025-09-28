<?php

use App\Http\Controllers\ReceitaController;
use App\Http\Controllers\ReporteController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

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

Route::get('/', function () {
    return view('index');
})->name('index');








// Ruta para obtener receita líquida via API
Route::post('/receita-liquida', [ReceitaController::class, 'showReceitaLiquida']);

Route::get('/con_desempenho', [ReporteController::class, 'index'])->name('con_desempenho');
Route::post('/api/reportes/generar', [ReporteController::class, 'generarReporteApi'])->name('api.reportes.generar');

Route::post('/api/reportes/grafico', [ReporteController::class, 'generarGraficoApi'])->name('api.reportes.grafico');

Route::post('/api/reportes/pizza', [ReporteController::class, 'generarPizzaApi']);
