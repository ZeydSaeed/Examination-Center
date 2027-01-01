<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The number entered for a subject within a branch. Every specialty of the
 * branch that studies the subject has the same one; another branch has its
 * own. No row: no number entered.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('study_branch_subject_numbers', function (Blueprint $table) {
            $table->foreignId('branch_id')->constrained('study_branches')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('study_subjects')->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->timestampsTz();

            $table->primary(['branch_id', 'subject_id']);
            $table->index('subject_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE study_branch_subject_numbers ADD CONSTRAINT study_branch_subject_numbers_number_check CHECK (number BETWEEN 0 AND 999999)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('study_branch_subject_numbers');
    }
};
