<?php

use Illuminate\Support\Facades\Route;
use Kami\Cocktail\Http\Controllers\ServerController;
use Kami\Cocktail\Http\Controllers\MetricsController;
use Kami\Cocktail\Http\Middleware\CheckMetricsAccess;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', fn () => app()->isLocale('zh_CN')
    ? 'Bar Assistant 服务已启动。请查看<a href="./reference">本地 API 文档</a>，按接口要求填写令牌、酒吧编号和请求参数。'
    : 'Bar Assistant is running. Open the <a href="./reference?lang=en">local API reference</a> for authentication, bar selection and request parameters.');

Route::get('/docs', fn () => view('scalar'));
Route::get('/reference', [ServerController::class, 'documentation']);

Route::get('/metrics', [MetricsController::class, 'index'])->name('metrics')->middleware(CheckMetricsAccess::class);
