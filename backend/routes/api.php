<?php

use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    $user = $request->user();

    return ApiResponse::success([
        'id' => $user->id,
        'name' => $user->name,
        'email' => $user->email,
    ]);
})->middleware('auth:sanctum');
