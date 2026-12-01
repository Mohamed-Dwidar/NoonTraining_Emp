<?php

use Illuminate\Support\Facades\Route;
use Modules\DeductionModule\App\Http\Controllers\Admin\DeductionAdminController;
use Modules\DeductionModule\App\Http\Controllers\Employee\DeductionEmployeeController;

Route::prefix('admin/deduction')->name('admin.deductions.')->middleware(['auth:admin'])->group(function () {
    Route::get('/',                  [DeductionAdminController::class, 'index'])->name('index');
    Route::get('/create',            [DeductionAdminController::class, 'create'])->name('create');
    Route::post('/',                 [DeductionAdminController::class, 'store'])->name('store');
    Route::get('/violation-amount',  [DeductionAdminController::class, 'violationAmount'])->name('violation-amount');
    Route::get('/{id}/edit',         [DeductionAdminController::class, 'edit'])->name('edit');
    Route::get('/{id}',              [DeductionAdminController::class, 'show'])->name('show');
    Route::post('/{id}/decision',    [DeductionAdminController::class, 'decide'])->name('decide');
    Route::post('/{id}',             [DeductionAdminController::class, 'update'])->name('update');
    Route::delete('/{id}',           [DeductionAdminController::class, 'destroy'])->name('destroy');
});

Route::prefix('employee/deduction')->name('employee.deductions.')->middleware(['auth:employee'])->group(function () {
    Route::get('/',            [DeductionEmployeeController::class, 'index'])->name('index');
    Route::get('/{id}',        [DeductionEmployeeController::class, 'show'])->name('show');
    Route::post('/{id}/note',  [DeductionEmployeeController::class, 'saveNote'])->name('note');
});
