<?php

use Illuminate\Support\Facades\Route;

// Serve the React SPA – catch-all so client-side navigation works
Route::get('/{any?}', fn () => view('app'))->where('any', '.*');
