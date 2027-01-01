<?php

namespace App\Modules\ExamSettings\Http;

use App\Modules\ExamSettings\Application\Queries\EnvelopeListQuery;
use Inertia\Inertia;
use Inertia\Response;

/** The envelope form, filled and ready to print. */
class EnvelopeListController
{
    public function __invoke(EnvelopeListQuery $list): Response
    {
        return Inertia::render('modules/exam-settings/pages/envelopes', ['form' => $list->get()]);
    }
}
