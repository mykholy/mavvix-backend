<?php
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\LeadManagementController;
use Illuminate\Support\Facades\Route;
Route::get('/v1/health', function () {
    try { \Illuminate\Support\Facades\DB::select('SELECT 1'); return response()->json(['ok'=>true,'service'=>'mavvix-backend']); }
    catch (\Throwable) { return response()->json(['ok'=>false],503); }
});
Route::middleware('mavvix.ingest')->prefix('v1')->group(function () {
    Route::post('/leads',[LeadController::class,'store']);
});
Route::middleware('mavvix.manage')->prefix('v1')->group(function () {
    Route::get('/leads',[LeadManagementController::class,'index']);
    Route::get('/leads/{id}',[LeadManagementController::class,'show']);
    Route::patch('/leads/{id}/status',[LeadManagementController::class,'updateStatus']);
    Route::get('/dashboard/overview',[LeadManagementController::class,'overview']);
});
