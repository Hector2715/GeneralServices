<?php

use Illuminate\Support\Facades\Route;

// Acceso público
Route::livewire('/', 'diagnostic.wizard')->name('diagnostic.index');
Route::livewire('/catalogo', 'catalog.store')->name('catalog.index');
Route::livewire('/asesor-ia', 'advisor.chat')->name('advisor.index');
Route::livewire('/mi-cuenta', 'account.dashboard')->name('account.index');

// Acceso restringido por rol
Route::livewire('/zona-tecnicos', 'technician.board')
    ->middleware('role:technician,admin')
    ->name('technician.index');

Route::livewire('/admin/configuracion', 'admin.config-panel')
    ->middleware('role:admin')
    ->name('admin.index');