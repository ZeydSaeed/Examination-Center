<?php

use App\Modules\ExamSettings\Http\EnvelopeListController;
use App\Modules\ExamSettings\Http\ListItemController;
use App\Modules\ExamSettings\Http\StudyPlanController;
use App\Modules\ExamSettings\Http\SubjectNumberController;
use Illuminate\Support\Facades\Route;

/*
| Routes of the ExamSettings module, loaded by its provider. URLs carry
| UUIDs, never ids; an unknown list name is a 404 (SettingList).
*/

Route::middleware(['web', 'auth', 'verified', 'can:exam_settings.manage'])
    ->prefix('exam-settings')
    ->name('exam-settings.')
    ->group(function () {
        Route::get('study-plan', [StudyPlanController::class, 'index'])->name('study-plan');
        Route::get('envelopes', EnvelopeListController::class)->name('envelopes');

        foreach (['branches' => 'Branch', 'specialties' => 'Specialty', 'subjects' => 'Subject'] as $path => $record) {
            $parameter = strtolower($record);

            Route::post($path, [StudyPlanController::class, "store{$record}"])->name("{$path}.store");
            Route::put("{$path}/{{$parameter}}", [StudyPlanController::class, "update{$record}"])
                ->whereUuid($parameter)
                ->name("{$path}.update");
            Route::delete("{$path}/{{$parameter}}", [StudyPlanController::class, "destroy{$record}"])
                ->whereUuid($parameter)
                ->name("{$path}.destroy");
        }

        Route::put('specialties/{specialty}/subjects/{subject}/number', SubjectNumberController::class)
            ->whereUuid(['specialty', 'subject'])
            ->name('numbers.update');

        Route::get('lists/{list}', [ListItemController::class, 'index'])->name('lists.index');
        Route::post('lists/{list}', [ListItemController::class, 'store'])->name('lists.store');
        Route::put('lists/{list}/{item}', [ListItemController::class, 'update'])->whereUuid('item')->name('lists.update');
        Route::put('lists/{list}/{item}/selection', [ListItemController::class, 'select'])->whereUuid('item')->name('lists.select');
        Route::delete('lists/{list}/{item}', [ListItemController::class, 'destroy'])->whereUuid('item')->name('lists.destroy');
    });
