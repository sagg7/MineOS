<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Models\PayrollAcknowledgement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PayrollAcknowledgementController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $acknowledgement = PayrollAcknowledgement::query()
            ->with(['line.run.period', 'line.shift', 'line.bonuses'])
            ->where('signature_token', $token)
            ->firstOrFail();

        if ($request->hasSession()) {
            app()->setLocale($request->session()->get('locale', config('app.locale', 'es')));
        }

        return view('payroll.acknowledgements.show', [
            'acknowledgement' => $acknowledgement,
        ]);
    }

    public function sign(Request $request, string $token): RedirectResponse
    {
        $acknowledgement = PayrollAcknowledgement::query()
            ->where('signature_token', $token)
            ->firstOrFail();

        if ($acknowledgement->status !== 'signed') {
            $acknowledgement->sign($request->ip(), $request->userAgent());
        }

        return redirect()
            ->route('payroll.acknowledgements.show', ['token' => $token])
            ->with('status', __('panel.payroll_acknowledgement_public.flash.signed'));
    }
}
