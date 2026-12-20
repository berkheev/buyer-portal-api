<?php

use Illuminate\Support\Facades\Route;

// У сервиса нет веб-страниц: интерфейс покупателя — отдельное приложение.
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'api' => url('/api/v1'),
    'health' => url('/up'),
]));
