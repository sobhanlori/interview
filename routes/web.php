<?php

use App\Http\Controllers\BurstController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::post('/demo/webhooks/burst', [BurstController::class, 'burst']);
Route::post('/webhook', [WebhookController::class, 'webhook']);
