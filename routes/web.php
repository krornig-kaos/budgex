<?php

use App\NativeComponents\Diagnostics\Index as DiagnosticsIndex;
use App\NativeComponents\Home;
use Illuminate\Support\Facades\Route;

Route::native('/', Home::class);
Route::native('/diagnostics', DiagnosticsIndex::class);
