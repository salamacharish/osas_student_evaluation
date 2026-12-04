<?php

use Illuminate\Support\Facades\Route;

// API Status Endpoint (Stateless, returns JSON)
Route::get('/system-status', function () {
    return response()->json([
        'status' => 'online',
        'system' => 'OSAS Student Evaluation System',
        'framework' => 'Laravel ' . app()->version(),
        'timestamp' => now()->toIso8601String(),
    ], 200); // 200 OK HTTP Status Code
});
