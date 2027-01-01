<?php

namespace App\Modules\ExamSettings\Http;

use App\Models\User;
use App\Modules\ExamSettings\Application\Actions\SetSubjectNumber;
use App\Modules\ExamSettings\Models\Specialty;
use App\Modules\ExamSettings\Models\Subject;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The number of a subject for a specialty, saved from its cell on the
 * dashboard. A subject the specialty does not study is a 404.
 */
class SubjectNumberController
{
    public function __invoke(Request $request, Specialty $specialty, Subject $subject, SetSubjectNumber $set, #[CurrentUser] User $user): JsonResponse
    {
        abort_unless($subject->isStudiedBy($specialty), 404);

        $request->validate(
            ['number' => ['present', 'nullable', 'integer', 'min:0', 'max:999999']],
            attributes: ['number' => __('Number')],
        );
        $number = $request->filled('number') ? $request->integer('number') : null;

        $set->handle($user, $specialty, $subject, $number);

        return response()->json(['number' => $number]);
    }
}
