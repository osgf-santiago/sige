<?php

use Illuminate\Support\Facades\Route;
use App\Models\Documentos;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/documentos/{id}/descargar', function (int $id) {
        $documento = Documentos::findOrFail($id);
        
        abort_if(blank($documento->ruta_adjuntos), 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($documento->ruta_adjuntos), 404);

        return $disk->download($documento->ruta_adjuntos);
    })->name('documentos.descargar');
});