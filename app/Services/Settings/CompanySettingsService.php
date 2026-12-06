<?php

namespace App\Services\Settings;

use App\Models\Company;
use App\Models\PaymentMethod;
use App\Support\AuditTrail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Company & financial set-up (design: CompanySettings): the company profile
 * and logo, how money and dates show, the fiscal year, and payment methods.
 *
 * Changes to the company and its payment methods are written to the audit
 * trail field by field by the models (Auditable). The logo's file never is,
 * so replacing or removing it is recorded here by name.
 */
class CompanySettingsService
{
    /**
     * The disk logos live on: private, served through a controller.
     */
    public const LOGO_DISK = 'local';

    /**
     * @param  array<string, mixed>  $settings
     */
    public function update(Company $company, array $settings): Company
    {
        $company->update($settings);

        return $company;
    }

    public function storeLogo(Company $company, UploadedFile $file): void
    {
        $old = $company->logo_path;
        $path = $file->storeAs("companies/{$company->id}", 'logo-'.now()->format('YmdHis').'.'.$file->extension(), self::LOGO_DISK);

        DB::transaction(function () use ($company, $path, $old): void {
            $company->update(['logo_path' => $path]);
            AuditTrail::record('settings.manage', $old === null ? 'Uploaded the company logo.' : 'Replaced the company logo.', $company);
        });

        if ($old !== null) {
            Storage::disk(self::LOGO_DISK)->delete($old);
        }
    }

    public function removeLogo(Company $company): void
    {
        $old = $company->logo_path;

        if ($old === null) {
            return;
        }

        DB::transaction(function () use ($company): void {
            $company->update(['logo_path' => null]);
            AuditTrail::record('settings.manage', 'Removed the company logo.', $company);
        });

        Storage::disk(self::LOGO_DISK)->delete($old);
    }

    /**
     * @param  array{name: string, reference_label: string}  $attributes
     */
    public function addPaymentMethod(array $attributes): PaymentMethod
    {
        return PaymentMethod::query()->create([
            ...$attributes,
            'sort_order' => (int) PaymentMethod::query()->max('sort_order') + 1,
        ]);
    }

    /**
     * @param  array{name: string, reference_label: string, is_active?: bool}  $attributes
     */
    public function updatePaymentMethod(PaymentMethod $method, array $attributes): PaymentMethod
    {
        $method->update($attributes);

        return $method;
    }
}
