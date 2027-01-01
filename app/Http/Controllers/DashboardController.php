<?php

namespace App\Http\Controllers;

use App\Access\Permission;
use App\Models\User;
use App\Modules\ExamSettings\Contracts\StudyPlan;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The dashboard: the number of each subject, for those who manage the exam
 * settings; for anyone else the page is empty.
 */
class DashboardController extends Controller
{
    public function __invoke(#[CurrentUser] User $user, StudyPlan $plan): Response
    {
        return Inertia::render('dashboard', [
            'studyPlan' => $user->can(Permission::ExamSettingsManage->value) ? $plan->all() : null,
        ]);
    }
}
