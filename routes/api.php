<?php

use App\Http\Controllers\FeedbackApiController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/feedback', [FeedbackApiController::class, 'index']);
    Route::patch('/feedback/{feedback}', [FeedbackApiController::class, 'aendern']);
});
