<?php

namespace App\Modules\ExamSettings\Http;

use App\Models\User;
use App\Modules\ExamSettings\Application\Actions\DeleteRecord;
use App\Modules\ExamSettings\Application\Actions\SaveRecord;
use App\Modules\ExamSettings\Models\Branch;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Branches, their specialties and the subjects, on one page. The plan is
 * small, so the page receives all of it and filters in the browser.
 */
class StudyPlanController
{
    public function __construct(
        private readonly SaveRecord $save,
        private readonly DeleteRecord $delete,
    ) {}

    public function index(): Response
    {
        return Inertia::render('modules/exam-settings/pages/study-plan', [
            'branches' => Branch::query()->orderBy('id')->get()
                ->map(fn (Branch $branch): array => ['uuid' => $branch->uuid, 'name' => $branch->name])
                ->all(),
            'specialties' => Specialty::query()->with('branch')->orderBy('branch_id')->orderBy('id')->get()
                ->map(fn (Specialty $specialty): array => [
                    'uuid' => $specialty->uuid,
                    'name' => $specialty->name,
                    'branch' => $specialty->branch?->uuid,
                    'covers_branch' => $specialty->covers_branch,
                ])
                ->all(),
            'subjects' => Subject::query()->with('specialties')->orderByDesc('is_common')->orderBy('id')->get()
                ->map(fn (Subject $subject): array => [
                    'uuid' => $subject->uuid,
                    'name' => $subject->name,
                    'specialties' => $subject->specialties->pluck('uuid')->all(),
                    'is_common' => $subject->is_common,
                ])
                ->all(),
        ]);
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
