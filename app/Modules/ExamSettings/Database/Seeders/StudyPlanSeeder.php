<?php

namespace App\Modules\ExamSettings\Database\Seeders;

use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Branches, specialties and subjects as printed in the general vocational
 * examinations timetable, first session, 2025-2026, with English split by
 * branch as the examination centre asked. Safe to run again: it
 * adds what is missing and changes nothing else.
 *
 *   php artisan db:seed --class="App\Modules\ExamSettings\Database\Seeders\StudyPlanSeeder"
 */
class StudyPlanSeeder extends Seeder
{
    private const EVERYONE = ['التربية الإسلامية', 'اللغة العربية'];

    /** Branch => [subjects of all its specialties, specialty => its own subjects]. */
    private const PLAN = [
        'الفرع الصناعي' => [
            ['اللغة الإنكليزية', 'الرياضيات', 'الطبيعيات'],
            ['الاختصاصات كافة' => ['الرسم الصناعي', 'العلوم الصناعية', 'التدريب العملي (تحريري)']],
        ],
        'فرع الحاسوب وتقنية المعلومات' => [
            ['اللغة الإنكليزية', 'الرياضيات', 'الطبيعيات'],
            [
                'تجميع وصيانة الحاسوب' => ['المعالجات الدقيقة', 'صيانة الحاسوب (تحريري)', 'مختبر وشبكات الانترنت (تحريري)'],
                'شبكات الحاسوب' => ['المعالجات الدقيقة', 'تطبيقات الاتصالات (تحريري)', 'شبكات الحاسوب (تحريري)'],
                'أجهزة الهاتف والحاسوب المحمولة' => ['الشبكات المتحسسة اللاسلكية', 'تكنولوجيا المحمول والأجهزة اللوحية (تحريري)', 'صيانة الأجهزة الخلوية (تحريري)'],
                'الإدارة الإلكترونية' => ['التجارة الإلكترونية', 'إدارة المشاريع (تحريري)', 'تصميم المواقع الإلكترونية (تحريري)'],
            ],
        ],
        'الفرع الزراعي' => [
            ['اللغة الإنكليزية - زراعي', 'الرياضيات'],
            ['عام' => ['تربية الدواجن', 'وقاية المزروعات', 'إنتاج الفاكهة', 'صناعة الألبان']],
        ],
        'فرع الفنون التطبيقية' => [
            ['اللغة الإنكليزية - فنون', 'الرياضيات'],
            [
                'التربية الأسرية' => ['فن التفصيل والخياطة', 'التغذية', 'تربية الطفل والعلاقات الأسرية', 'فن الأناقة والأزياء'],
                'فن الديكور' => ['تقنيات الديكور', 'إخراج وإظهار', 'صناعة الأثاث', 'مكملات الديكور'],
            ],
        ],
        'فرع السياحة والفندقة' => [
            ['اللغة الإنكليزية - سياحة', 'المحاسبة الفندقية'],
            [
                'الإدارة السياحية' => ['إدارة السفر والحجز الإلكتروني', 'الإرشاد السياحي', 'التخطيط السياحي', 'السياحة المستدامة'],
                'الإسكان الفندقي' => ['إدارة السفر والحجز الإلكتروني', 'الإرشاد السياحي', 'المهارات العملية - التدبير الفندقي (تحريري)', 'المهارات العملية - المكتب الأمامي (تحريري)'],
                'الضيافة وإنتاج الأطعمة' => ['التغذية', 'فن الضيافة وإنتاج الأطعمة', 'المهارات العملية - فن الضيافة (تحريري)', 'المهارات العملية - إنتاج الأطعمة (تحريري)'],
            ],
        ],
        'الفرع التجاري' => [
            ['اللغة الإنكليزية والمراسلات التجارية', 'المحاسبة الإدارية'],
            [
                'الإدارة' => ['الإدارة المالية', 'إدارة الموارد البشرية', 'إدارة الإنتاج والعمليات', 'الاقتصاد الكلي'],
                'المحاسبة' => ['محاسبة الشركات', 'محاسبة التكاليف', 'محاسبة المنشآت المالية', 'الاقتصاد الكلي'],
            ],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::PLAN as $branchName => [$shared, $specialties]) {
                $branch = Branch::query()->where('name', $branchName)->first()
                    ?? Branch::query()->forceCreate(['name' => $branchName]);

                foreach ($specialties as $specialtyName => $own) {
                    $specialty = Specialty::query()->where('branch_id', $branch->id)->where('name', $specialtyName)->first()
                        ?? Specialty::query()->forceCreate([
                            'branch_id' => $branch->id,
                            'name' => $specialtyName,
                            'covers_branch' => $specialtyName === 'الاختصاصات كافة',
                        ]);

                    foreach ([...self::EVERYONE, ...$shared, ...$own] as $subjectName) {
                        $subject = Subject::query()->where('name', $subjectName)->first()
                            ?? Subject::query()->forceCreate(['name' => $subjectName, 'is_common' => in_array($subjectName, self::EVERYONE, true)]);
                        $specialty->subjects()->syncWithoutDetaching([$subject->id]);
                    }
                }
            }
        });
    }
}
