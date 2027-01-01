<?php

namespace App\Modules\ExamSettings;

use App\Modules\ExamSettings\Application\Queries\StudyPlanQuery;
use App\Modules\ExamSettings\Contracts\StudyPlan;
use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\ListItem;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

/**
 * The ExamSettings module: the lists and the study plan the examination
 * centre works with. Removing it is removing this provider and its folder.
 */
class ExamSettingsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // The module's public read API (Contracts).
        $this->app->bind(StudyPlan::class, StudyPlanQuery::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/Database/migrations');
        $this->loadRoutesFrom(__DIR__.'/Http/routes.php');

        // Stable names in audit records, instead of class names.
        Relation::morphMap([
            'exam_setting_item' => ListItem::class,
            'study_branch' => Branch::class,
            'study_specialty' => Specialty::class,
            'study_subject' => Subject::class,
        ]);
    }
}
