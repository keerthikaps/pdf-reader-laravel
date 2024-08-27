<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PdfController;

Route::post('/pdf', [PdfController::class, 'pdf_reader']);

Route::get('/test', function () {
    return 'Test route working';
});
