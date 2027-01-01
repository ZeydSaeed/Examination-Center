<?php

namespace App\Modules\ExamSettings\Domain;

/**
 * The simple lists of the exam settings: names a person adds, edits,
 * deletes and ticks. The value is part of the URL and of the stored row.
 */
enum SettingList: string
{
    case AcademicYears = 'academic-years';
    case ExamSessions = 'exam-sessions';
    case ExamCenters = 'exam-centers';
    case CenterNumbers = 'center-numbers';
    case Schools = 'schools';
}
