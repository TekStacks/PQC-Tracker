<?php

use App\Http\Controllers\Api\FindingsController;
use App\Models\ScanToken;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\CheckToken;

Route::post('/findings', [FindingsController::class, 'store'])
    ->middleware(['auth:api', 'throttle:findings', CheckToken::using(ScanToken::SCOPE)])
    ->name('api.findings');
