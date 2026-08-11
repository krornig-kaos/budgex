<?php

use App\NativeComponents\Diagnostics\Index as DiagnosticsIndex;
use App\NativeComponents\Home;
use App\NativeComponents\Prototype\Viability;
use Illuminate\Support\Facades\Route;

Route::native('/', Viability::class);
Route::native('/diagnostics', DiagnosticsIndex::class);
Route::native('/prototype', Viability::class);
