<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:api')->get('/user', 'RouteFallbackController@apiUser');

Route::middleware(['auth:api', 'admin.role'])->group(function () {
    Route::post('/save-scraped-urls', 'Laptop\\IndexController@saveUrls');
    Route::get('/get-next-product', 'Laptop\\AjaxController@getNextProduct');
    Route::post('/save-product-links', 'Laptop\\AjaxController@saveProductLinks');
});