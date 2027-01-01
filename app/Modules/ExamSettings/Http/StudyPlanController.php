<?php

namespace App\Modules\ExamSettings\Http;

use App\Models\User;
use App\Modules\ExamSettings\Application\Actions\DeleteRecord;
use App\Modules\ExamSettings\Application\Actions\SaveRecord;
use App\Modules\ExamSettings\Contracts\StudyPlan;
use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Branches, their specialties and the subjects, on one page.
 */
class StudyPlanController
{
    public function __construct(
        private readonly SaveRecord $save,
        private readonly DeleteRecord $delete,
    ) {}

    public function index(StudyPlan $plan): Response
    {
        return Inertia::render('modules/exam-settings/pages/study-plan', $plan->all());
    }

    public function storeBranch(SaveStudyPlanRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->save->handle($user, new Branch, ['name' => $request->name()]);

        return $this->done(__('Added.'));
    }

    public function updateBranch(SaveStudyPlanRequest $request, Branch $branch, #[CurrentUser] User $user): RedirectResponse
    {
        $this->save->handle($user, $branch, ['name' => $request->name()]);

        return $this->done(__('Changes saved.'));
    }

    public function destroyBranch(Branch $branch, #[CurrentUser] User $user): RedirectResponse
    {
        $this->delete->handle($user, $branch);

        return $this->done(__('Deleted.'));
    }

    public function storeSpecialty(SaveStudyPlanRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->save->handle($user, new Specialty, [
            'name' => $request->name(),
            'branch_id' => $request->branchId(),
            'covers_branch' => $request->boolean('covers_branch'),
        ]);

        return $this->done(__('Added.'));
    }

    public function updateSpecialty(SaveStudyPlanRequest $request, Specialty $specialty, #[CurrentUser] User $user): RedirectResponse
    {
        $this->save->handle($user, $specialty, [
            'name' => $request->name(),
            'branch_id' => $request->branchId(),
            'covers_branch' => $request->boolean('covers_branch'),
        ]);

        return $this->done(__('Changes saved.'));
    }

    public function destroySpecialty(Specialty $specialty, #[CurrentUser] User $user): RedirectResponse
    {
        $this->delete->handle($user, $specialty);

        return $this->done(__('Deleted.'));
    }

    public function storeSubject(SaveStudyPlanRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $this->save->handle($user, new Subject, ['name' => $request->name(), 'is_common' => $request->boolean('is_common')], $request->specialtyIds());

        return $this->done(__('Added.'));
    }

    public function updateSubject(SaveStudyPlanRequest $request, Subject $subject, #[CurrentUser] User $user): RedirectResponse
    {
        $this->save->handle($user, $subject, ['name' => $request->name(), 'is_common' => $request->boolean('is_common')], $request->specialtyIds());

        return $this->done(__('Changes saved.'));
    }

    public function destroySubject(Subject $subject, #[CurrentUser] User $user): RedirectResponse
    {
        $this->delete->handle($user, $subject);

        return $this->done(__('Deleted.'));
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
