<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A specialty may stand for its whole branch ("all specialties" in the
 * official timetable): its subjects are studied by every specialty of the
 * branch, including ones added later.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_specialties', function (Blueprint $table) {
            $table->boolean('covers_branch')->default(false);
        });

        DB::table('study_specialties')->where('name', 'الاختصاصات كافة')->update(['covers_branch' => true]);
    }

    public function down(): void
    {
        Schema::table('study_specialties', function (Blueprint $table) {
            $table->dropColumn('covers_branch');
        });
    }
};
