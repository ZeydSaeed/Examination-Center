<?php

namespace App\Modules\ExamSettings\Contracts;

/**
 * The study plan as the rest of the application may read it (ADR-0004):
 * branches, their specialties, and the subjects with who studies them
 * and their numbers: one on the branch for the subjects shared in it, and for
 * the others one by specialty.
 */
interface StudyPlan
{
    /**
     * @return array{
     *     branches: list<array{uuid: string, name: string, shared_number: int|null}>,
     *     specialties: list<array{uuid: string, name: string, branch: string|null, covers_branch: bool}>,
     *     subjects: list<array{uuid: string, name: string, specialties: list<string>, is_common: bool, shared_in: list<string>, numbers: array<string, int>}>,
     * }
     */
    public function all(): array;
}
