<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'name' => 'Lumen Store API',
    'status' => 'ok',
    'health' => url('/api/health-check'),
]));
