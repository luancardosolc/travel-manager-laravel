<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Swagger UI Route
Route::get('/api/documentation', function () {
    $swaggerJson = file_get_contents(storage_path('api-docs/api-docs.json'));
    $swaggerData = json_decode($swaggerJson, true);

    return view('swagger-ui', ['swaggerData' => $swaggerData]);
});
