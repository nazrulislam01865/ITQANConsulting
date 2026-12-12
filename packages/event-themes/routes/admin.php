<?php

use Illuminate\Support\Facades\Route;
use Itqan\EventThemes\Http\Controllers\EventController;
use Itqan\EventThemes\Http\Controllers\MotionController;
use Itqan\EventThemes\Http\Controllers\PresetController;
use Itqan\EventThemes\Http\Controllers\SettingsController;

/*
| The module's admin screens. Loaded by the service provider under the prefix
| and middleware in config('event-themes.admin'); every name starts with
| "event-themes.".
*/

Route::get('/', [EventController::class, 'index'])->name('events.index');
Route::get('/events/create', [EventController::class, 'create'])->name('events.create');
Route::post('/events', [EventController::class, 'store'])->name('events.store');
Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
Route::put('/events/{event}', [EventController::class, 'update'])->name('events.update');
Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('events.destroy');
Route::post('/events/{event}/duplicate', [EventController::class, 'duplicate'])->name('events.duplicate');
Route::post('/events/{event}/switch', [EventController::class, 'toggle'])->name('events.toggle');
Route::post('/events/{event}/end', [EventController::class, 'moveEnd'])->name('events.end');
Route::get('/events/{event}/preview', [EventController::class, 'preview'])->name('events.preview');
Route::post('/preview/stop', [EventController::class, 'stopPreview'])->name('preview.stop');

Route::get('/presets', [PresetController::class, 'index'])->name('presets.index');
Route::post('/presets/load', [PresetController::class, 'load'])->name('presets.load');
Route::get('/presets/create', [PresetController::class, 'create'])->name('presets.create');
Route::post('/presets', [PresetController::class, 'store'])->name('presets.store');
Route::get('/presets/{preset}/edit', [PresetController::class, 'edit'])->name('presets.edit');
Route::put('/presets/{preset}', [PresetController::class, 'update'])->name('presets.update');
Route::post('/presets/{preset}/copy', [PresetController::class, 'copy'])->name('presets.copy');
Route::delete('/presets/{preset}', [PresetController::class, 'destroy'])->name('presets.destroy');

Route::get('/motion', [MotionController::class, 'show'])->name('motion');
Route::put('/motion', [MotionController::class, 'update'])->name('motion.update');

Route::get('/settings', [SettingsController::class, 'show'])->name('settings');
Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
