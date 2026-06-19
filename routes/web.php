<?php

use App\Http\Controllers\ScormController;
use App\Models\ScormPackage;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $packages = ScormPackage::all();
    return view('scorm_upload', compact('packages'));
});

Route::prefix('scorm')->group(function () {
    Route::post('/upload', [ScormController::class, 'upload'])->name('scorm.upload');
    Route::get('/player/{packageId}', [ScormController::class, 'player'])->name('scorm.player');
    Route::post('/progress/{packageId}', [ScormController::class, 'saveProgress'])->name('scorm.progress');
});
