<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SavePaymentMethodRequest;
use App\Models\PaymentMethod;
use App\Services\Settings\CompanySettingsService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Payment methods on Company & financial set-up, added and changed in a
 * dialog (two fields), switched off rather than deleted.
 */
class PaymentMethodController extends Controller
{
    public function __construct(private CompanySettingsService $settings) {}

    public function store(SavePaymentMethodRequest $request): RedirectResponse
    {
        $method = $this->settings->addPaymentMethod($request->paymentMethod());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$method->name} added."]);

        return back();
    }

    public function update(SavePaymentMethodRequest $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->settings->updatePaymentMethod($paymentMethod, $request->paymentMethod());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$paymentMethod->name} saved."]);

        return back();
    }
}
