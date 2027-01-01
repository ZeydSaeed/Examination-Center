<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Common subjects belong to every branch and specialty, including ones
 * added later. English becomes one subject per branch that examines its
 * own; the industrial and computer branches keep the general one. On an
 * empty database only the column is added (StudyPlanSeeder has the plan).
 */
return new class extends Migration
{
    private const ENGLISH = 'اللغة الإنكليزية';

    /** Branch => the English subject its specialties study. */
    private const BY_BRANCH = [
        'الفرع الزراعي' => 'اللغة الإنكليزية - زراعي',
        'فرع الفنون التطبيقية' => 'اللغة الإنكليزية - فنون',
        'فرع السياحة والفندقة' => 'اللغة الإنكليزية - سياحة',
        'الفرع التجاري' => 'اللغة الإنكليزية والمراسلات التجارية',
        'فرع الحاسوب وتقنية المعلومات' => self::ENGLISH,
    ];

    public function up(): void
    {
        Schema::table('study_subjects', function (Blueprint $table) {
            $table->boolean('is_common')->default(false);
        });

        DB::table('study_subjects')->whereIn('name', ['التربية الإسلامية', 'اللغة العربية'])->update(['is_common' => true]);

        $general = DB::table('study_subjects')->where('name', self::ENGLISH)->value('id');

        if ($general === null) {
            return;
        }

        foreach (self::BY_BRANCH as $branch => $name) {
            $specialties = DB::table('study_specialties')
                ->whereIn('branch_id', DB::table('study_branches')->where('name', $branch)->select('id'))
                ->pluck('id');

            $subject = DB::table('study_subjects')->where('name', $name)->value('id')
                ?? DB::table('study_subjects')->insertGetId([
                    'uuid' => (string) Str::uuid7(),
                    'name' => $name,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            if ($subject !== $general) {
                DB::table('study_specialty_subject')->where('subject_id', $general)->whereIn('specialty_id', $specialties)->delete();
            }

            DB::table('study_specialty_subject')->insertOrIgnore(
                $specialties->map(fn (mixed $id): array => ['specialty_id' => $id, 'subject_id' => $subject])->all(),
            );
        }
    }

    public function down(): void
    {
        // The split of English is data people may have edited since: kept.
        Schema::table('study_subjects', function (Blueprint $table) {
            $table->dropColumn('is_common');
        });
    }
};
