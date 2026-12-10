<?php

namespace App\Http\Controllers\Timetable;

use App\Actions\Timetable\CancelClassSession;
use App\Exceptions\SessionCancellationRefusedException;
use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Models\Studio;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ClassSessionCancellationController extends Controller
{
    public function store(Studio $studio, ClassSession $session, CancelClassSession $cancelClassSession): RedirectResponse
    {
        try {
            $refunds = $cancelClassSession->handle($session);
        } catch (SessionCancellationRefusedException $refused) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $refused->getMessage()]);

            return back();
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(
            '{0} Class cancelled. Nobody was booked.|{1} Class cancelled. We\'re refunding and emailing the :count person booked.|[2,*] Class cancelled. We\'re refunding and emailing the :count people booked.',
            $refunds,
        )]);

        return back();
    }
}
