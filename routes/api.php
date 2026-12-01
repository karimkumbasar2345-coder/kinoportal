<?php

// сегодня такой хороший день, что я хочу поделиться с вами своими мыслями о том, как важно быть внимательным к деталям в программировании. Когда мы пишем код, мы должны помнить о том, что каждая строка имеет значение и может повлиять на работу всей системы. Поэтому я всегда стараюсь проверять свой код на наличие ошибок и оптимизировать его для лучшей производительности!
// как ваши дела ?
// все хорошо, спасибо! Я рад, что вы делитесь своими мыслями о программировании. Внимание к деталям действительно важно, особенно когда речь идет о сложных системах. Проверка кода на ошибки и оптимизация его для лучшей производительности — это ключевые аспекты разработки качественного программного обеспечения. Если у вас есть конкретные вопросы или темы, которые вы хотели бы обсудить, я с удовольствием помогу!

use App\Http\Controllers\AuthController;
use App\Http\Controllers\GenreController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::apiResource('reviews', ReviewController::class)
    ->only(['index', 'show']);

Route::apiResource('genres', GenreController::class)
    ->only(['index', 'show']);

Route::apiResource('users', UserController::class)
    ->only(['index', 'show']);

Route::post('register', [AuthController::class, 'register'])
    ->middleware('throttle:10,1');

Route::post('login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('reviews', [ReviewController::class, 'store']);
    Route::patch('reviews/{review}', [ReviewController::class, 'update']);
    Route::delete('reviews/{review}', [ReviewController::class, 'destroy']);

    Route::post('genres', [GenreController::class, 'store']);
    Route::patch('genres/{genre}', [GenreController::class, 'update']);
    Route::delete('genres/{genre}', [GenreController::class, 'destroy']);
});
