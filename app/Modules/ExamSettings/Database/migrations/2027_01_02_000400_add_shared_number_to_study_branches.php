<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The subjects several specialties share have one number in a branch, kept
 * once on the branch; study_branch_subject_numbers is left with the
 * subjects of a single specialty. The latest number entered for a common
 * subject becomes the branch's.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_branches', function (Blueprint $table) {
            $table->unsignedInteger('shared_number')->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE study_branches ADD CONSTRAINT study_branches_shared_number_check CHECK (shared_number BETWEEN 0 AND 999999)');
        }

        $common = DB::table('study_subjects')->where('is_common', true)->pluck('id');

        foreach (DB::table('study_branch_subject_numbers')->whereIn('subject_id', $common)->orderBy('updated_at')->get() as $row) {
            DB::table('study_branches')->where('id', $row->branch_id)->update(['shared_number' => $row->number]);
        }

        DB::table('study_branch_subject_numbers')->whereIn('subject_id', $common)->delete();
    }

    public function down(): void
    {
        Schema::table('study_branches', function (Blueprint $table) {
            $table->dropColumn('shared_number');
        });
    }
};
