<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateCompanySettingsRequest;
use App\Http\Requests\Settings\UploadCompanyLogoRequest;
use App\Models\PaymentMethod;
use App\Services\References\ReferenceFormats;
use App\Services\Settings\CompanySettingsService;
use App\Support\CompanyDisplayOptions;
use App\Support\Money;
use App\Support\MoneyDisplay;
use App\Support\UgandaPhone;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Settings › Company & financial set-up (design: CompanySettings).
 */
class CompanySettingsController extends Controller
{
    public function __construct(private CompanySettingsService $settings, private ReferenceFormats $references) {}

    public function edit(Request $request): Response
    {
        Gate::authorize('settings.manage');

        $company = $request->user()->company;
        $fiscalYear = $company->fiscalYear();

        return Inertia::render('company/Settings', [
            'company' => [
                'name' => $company->name,
                'legal_name' => $company->legal_name,
                'tin' => $company->tin,
                'phone' => UgandaPhone::format($company->phone),
                'email' => $company->email,
                'address' => $company->address,
                'has_logo' => $company->logo_path !== null,
                'logo_url' => $company->logo_path === null ? null : route('company-settings.logo', ['v' => md5($company->logo_path)]),
                'currency' => $company->currency,
                'show_decimals' => $company->show_decimals,
                'negative_in_brackets' => $company->negative_in_brackets,
                'fiscal_year_start_month' => $company->fiscal_year_start_month,
                'date_format' => $company->date_format,
                'timezone' => $company->timezone,
            ],
            'fiscalYear' => sprintf('%s · %s – %s', $fiscalYear['label'], $fiscalYear['start']->format('d M'), $fiscalYear['end']->format('d M Y')),
            'options' => [
                'dateFormats' => collect(CompanyDisplayOptions::DATE_FORMATS)->map(fn (string $example, string $format): array => ['value' => $format, 'label' => $example])->values(),
                'fiscalYearStarts' => collect(CompanyDisplayOptions::FISCAL_YEAR_STARTS)->map(fn (string $label, int $month): array => ['value' => $month, 'label' => $label])->values(),
                'timezones' => collect(DateTimeZone::listIdentifiers())->map(fn (string $zone): array => ['value' => $zone, 'label' => str_replace('_', ' ', $zone)])->values(),
            ],
            // How the two money choices read, worked out here so Vue never formats money.
            'examples' => [
                'whole' => [
                    'without' => $this->example('3450000', new MoneyDisplay(decimals: false)),
                    'with' => $this->example('3450000', new MoneyDisplay(decimals: true)),
                ],
                'negative' => [
                    'brackets' => $this->example('-40500000', new MoneyDisplay(brackets: true)),
                    'minus' => $this->example('-40500000', new MoneyDisplay(brackets: false)),
                ],
            ],
            'paymentMethods' => PaymentMethod::query()->ordered()->get()->map(fn (PaymentMethod $method): array => [
                'id' => $method->id,
                'name' => $method->name,
                'reference_label' => $method->reference_label,
                'is_active' => $method->is_active,
            ])->values(),
            'references' => $this->references->forCompany($company->id),
        ]);
    }

    public function update(UpdateCompanySettingsRequest $request): RedirectResponse
    {
        $this->settings->update($request->user()->company, $request->settings());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Company settings saved.']);

        return back();
    }

    public function storeLogo(UploadCompanyLogoRequest $request): RedirectResponse
    {
        $this->settings->storeLogo($request->user()->company, $request->file('logo'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logo uploaded.']);

        return back();
    }

    public function destroyLogo(Request $request): RedirectResponse
    {
        Gate::authorize('settings.manage');
        $this->settings->removeLogo($request->user()->company);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Logo removed.']);

        return back();
    }

    /**
     * The company's logo, from the private disk, for the company's own users.
     */
    public function logo(Request $request): StreamedResponse
    {
        Gate::authorize('settings.manage');

        $path = $request->user()->company->logo_path;
        abort_if($path === null || ! Storage::disk(CompanySettingsService::LOGO_DISK)->exists($path), 404);

        return Storage::disk(CompanySettingsService::LOGO_DISK)->response($path);
    }

    private function example(string $amount, MoneyDisplay $display): string
    {
        $previous = MoneyDisplay::current();
        app()->instance(MoneyDisplay::class, $display);
        $formatted = Money::of($amount)->format();
        app()->instance(MoneyDisplay::class, $previous);

        return $formatted;
    }
}
