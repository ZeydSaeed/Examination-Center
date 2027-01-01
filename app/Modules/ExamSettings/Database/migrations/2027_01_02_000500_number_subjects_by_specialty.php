<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A subject that is not shared has a number for each specialty that studies
 * it, not one for the branch. Numbers entered before go to the specialties
 * of the branch linked to the subject.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_specialty_subject_numbers', function (Blueprint $table) {
            $table->foreignId('specialty_id')->constrained('study_specialties')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('study_subjects')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->timestampsTz();

            $table->primary(['specialty_id', 'subject_id']);
            $table->index('subject_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE study_specialty_subject_numbers ADD CONSTRAINT study_specialty_subject_numbers_number_check CHECK (number BETWEEN 0 AND 999999)');
        }

        DB::table('study_specialty_subject_numbers')->insertUsing(
            ['specialty_id', 'subject_id', 'number', 'created_at', 'updated_at'],
            DB::table('study_branch_subject_numbers as n')
                ->join('study_specialties as s', 's.branch_id', '=', 'n.branch_id')
                ->join('study_specialty_subject as l', fn ($join) => $join->on('l.specialty_id', '=', 's.id')->on('l.subject_id', '=', 'n.subject_id'))
                ->select('s.id', 'n.subject_id', 'n.number', 'n.created_at', 'n.updated_at'),
        );

        Schema::drop('study_branch_subject_numbers');
    }

    public function down(): void
    {
        Schema::create('study_branch_subject_numbers', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained('study_branches')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('study_subjects')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->timestampsTz();

            $table->primary(['branch_id', 'subject_id']);
            $table->index('subject_id');
        });

        Schema::dropIfExists('study_specialty_subject_numbers');
    }
};
