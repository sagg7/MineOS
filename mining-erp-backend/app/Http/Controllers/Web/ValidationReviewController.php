<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Operations\UpsertShiftValidationRequest;
use App\Modules\Operations\Models\Shift;
use App\Shared\Application\ReviewShiftValidation;
use Illuminate\Http\RedirectResponse;

final class ValidationReviewController extends Controller
{
    public function __construct(
        private readonly ReviewShiftValidation $reviewShiftValidation,
    ) {}

    public function __invoke(UpsertShiftValidationRequest $request, Shift $shift): RedirectResponse
    {
        $user = $request->user();

        abort_if(! $user || ! $user->hasPermission('shift.validation.review'), 403);

        $validation = $this->reviewShiftValidation->handle(
            shift: $shift,
            decision: $request->string('decision')->toString(),
            notes: $request->string('notes')->toString() ?: null,
            reviewer: $user,
        );

        return back()->with('status', "Validation updated to {$validation->decision} for shift {$shift->shift_code}.");
    }
}
