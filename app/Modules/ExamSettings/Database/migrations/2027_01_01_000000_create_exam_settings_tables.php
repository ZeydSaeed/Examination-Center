<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Exam settings: the simple lists (years, sessions, centres, centre
 * numbers, schools) and the study plan (branches, their specialties, and
 * the subjects specialties share).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exam_setting_items', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('list', 30);
            $table->string('name', 150);
            $table->boolean('is_selected')->default(false);
            $table->timestampsTz();

            $table->unique(['list', 'name']);
        });

        Schema::create('study_branches', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 150)->unique();
            $table->timestampsTz();
        });

        Schema::create('study_specialties', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('branch_id')->constrained('study_branches')->restrictOnDelete();
            $table->string('name', 150);
            $table->timestampsTz();

            $table->unique(['branch_id', 'name']);
        });

        Schema::create('study_subjects', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('name', 150)->unique();
            $table->timestampsTz();
        });

        Schema::create('study_specialty_subject', function (Blueprint $table) {
            $table->foreignId('specialty_id')->constrained('study_specialties')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('study_subjects')->cascadeOnDelete();

            $table->primary(['specialty_id', 'subject_id']);
            $table->index('subject_id');
        });

        if (DB::getDriverName() === 'pgsql') {
            foreach (['exam_setting_items', 'study_branches', 'study_specialties', 'study_subjects'] as $name) {
                DB::statement("ALTER TABLE {$name} ADD CONSTRAINT {$name}_name_check CHECK (length(btrim(name)) > 0)");
            }

            DB::statement("ALTER TABLE exam_setting_items ADD CONSTRAINT exam_setting_items_list_check CHECK (list IN ('academic-years', 'exam-sessions', 'exam-centers', 'center-numbers', 'schools'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('study_specialty_subject');
        Schema::dropIfExists('study_subjects');
        Schema::dropIfExists('study_specialties');
        Schema::dropIfExists('study_branches');
        Schema::dropIfExists('exam_setting_items');
    }
};
