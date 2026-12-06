<?php

use App\Models\AuditLog;
use App\Models\PaymentMethod;
use App\Models\Scopes\CompanyContext;
use App\Models\User;
use App\Services\Onboarding\CompanyProvisioningService;
use App\Services\References\ReferenceGenerator;
use App\Services\Settings\CompanySettingsService;
use App\Support\Money;
use App\Support\MoneyDisplay;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->company = app(CompanyProvisioningService::class)->create(['name' => 'Nile Crest Builders']);
    $this->admin = User::factory()->withAbilities(['settings.manage'])->create(['company_id' => $this->company->id]);
});

/**
 * @return array<string, mixed>
 */
function companySettings(array $overrides = []): array
{
    return [
        'name' => 'Nile Crest Builders',
        'legal_name' => 'Nile Crest Builders Limited',
        'tin' => '1000234567',
        'phone' => '0414 000 000',
        'email' => 'info@nilecrest.example.com',
        'address' => 'Plot 12, Kira Road, Kampala',
        'show_decimals' => '0',
        'negative_in_brackets' => '1',
        'fiscal_year_start_month' => 7,
        'date_format' => 'd M Y',
        'timezone' => 'Africa/Kampala',
        ...$overrides,
    ];
}

test('the page shows the company, its payment methods and its reference numbers', function () {
    DB::transaction(fn () => app(ReferenceGenerator::class)->next('PRJ', companyId: $this->company->id));

    $this->actingAs($this->admin)
        ->get(route('company-settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('company/Settings')
            ->where('company.name', 'Nile Crest Builders')
            ->where('company.currency', 'UGX')
            ->where('company.date_format', 'd M Y')
            ->has('paymentMethods', 5)
            ->where('paymentMethods.0.name', 'MTN Mobile Money')
            ->where('paymentMethods.0.reference_label', 'Transaction ID')
            ->where('references.0.record', 'Project')
            ->where('references.0.next', 'PRJ-0002')
            ->where('references.4.next', 'FR-'.now()->year.'-0001')
            ->where('references.4.module', 'Requests')
            ->where('examples.whole.with', '3,450,000.00')
            ->where('examples.negative.minus', '-40,500,000'));
});

test('the profile and how money and dates show can be changed, and each change is audited', function () {
    $this->actingAs($this->admin)
        ->put(route('company-settings.update'), companySettings([
            'show_decimals' => '1',
            'negative_in_brackets' => '0',
            'date_format' => 'Y-m-d',
            'fiscal_year_start_month' => 1,
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect($this->company->refresh())
        ->legal_name->toBe('Nile Crest Builders Limited')
        ->phone->toBe('+256414000000')
        ->show_decimals->toBeTrue()
        ->negative_in_brackets->toBeFalse()
        ->date_format->toBe('Y-m-d')
        ->fiscal_year_start_month->toBe(1);

    $entry = CompanyContext::runFor($this->company->id, fn () => AuditLog::query()->where('module', 'Company Settings')->where('subject_type', $this->company->getMorphClass())->latest('id')->first());

    expect($entry->old_values)->toMatchArray(['date_format' => 'd M Y', 'fiscal_year_start_month' => 7])
        ->and($entry->new_values)->toMatchArray(['date_format' => 'Y-m-d', 'fiscal_year_start_month' => 1]);
});

test('invalid settings are refused', function (array $overrides, string $field) {
    $this->actingAs($this->admin)
        ->put(route('company-settings.update'), companySettings($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'TIN not 10 digits' => [['tin' => '12345'], 'tin'],
    'unknown date format' => [['date_format' => 'm/d/Y'], 'date_format'],
    'fiscal year starting in March' => [['fiscal_year_start_month' => 3], 'fiscal_year_start_month'],
    'unknown time zone' => [['timezone' => 'Mars/Olympus'], 'timezone'],
    'not a Ugandan phone' => [['phone' => '12'], 'phone'],
    'no trading name' => [['name' => ''], 'name'],
]);

test('the company\'s choices change how every page shows amounts and dates', function () {
    $this->company->update(['show_decimals' => true, 'negative_in_brackets' => false]);

    $this->actingAs($this->admin)->get(route('company-settings.edit'));

    expect(Money::of('-1500')->format())->toBe('-1,500.00')
        ->and(Money::of('2500.5')->format())->toBe('2,500.50');

    app()->instance(MoneyDisplay::class, new MoneyDisplay);

    expect(Money::of('-1500')->format())->toBe('(1,500)')
        ->and(Money::of('2500.5')->format())->toBe('2,500.50');
});

test('a logo can be uploaded, replaced and removed, on a private disk', function () {
    Storage::fake(CompanySettingsService::LOGO_DISK);

    $this->actingAs($this->admin)
        ->post(route('company-settings.logo.store'), ['logo' => UploadedFile::fake()->image('logo.png', 300, 100)])
        ->assertSessionHasNoErrors();

    $first = $this->company->refresh()->logo_path;
    Storage::disk(CompanySettingsService::LOGO_DISK)->assertExists($first);
    $this->actingAs($this->admin)->get(route('company-settings.logo'))->assertOk();

    $this->travel(2)->seconds();
    $this->actingAs($this->admin)->post(route('company-settings.logo.store'), ['logo' => UploadedFile::fake()->image('new.jpg')]);
    $second = $this->company->refresh()->logo_path;

    Storage::disk(CompanySettingsService::LOGO_DISK)->assertMissing($first);
    Storage::disk(CompanySettingsService::LOGO_DISK)->assertExists($second);

    $this->actingAs($this->admin)->delete(route('company-settings.logo.destroy'));
    Storage::disk(CompanySettingsService::LOGO_DISK)->assertMissing($second);
    expect($this->company->refresh()->logo_path)->toBeNull();

    $entries = CompanyContext::runFor($this->company->id, fn () => AuditLog::query()->where('action', 'manage')->where('description', 'like', '%logo%')->orderBy('id')->pluck('description')->all());
    expect($entries)->toBe(['Uploaded the company logo.', 'Replaced the company logo.', 'Removed the company logo.']);
});

test('a logo must be a small PNG or JPEG, never an SVG', function () {
    Storage::fake(CompanySettingsService::LOGO_DISK);

    $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');

    $this->actingAs($this->admin)->post(route('company-settings.logo.store'), ['logo' => $svg])->assertSessionHasErrors('logo');
    $this->actingAs($this->admin)->post(route('company-settings.logo.store'), ['logo' => UploadedFile::fake()->image('big.png')->size(2048)])->assertSessionHasErrors('logo');

    expect($this->company->refresh()->logo_path)->toBeNull();
});

test('payment methods are added, renamed and switched off, never deleted', function () {
    $this->actingAs($this->admin)
        ->post(route('payment-methods.store'), ['name' => 'Stanbic cheque', 'reference_label' => 'Cheque number'])
        ->assertSessionHasNoErrors();

    $method = PaymentMethod::query()->acrossAllCompanies()->where('name', 'Stanbic cheque')->sole();
    expect($method)->company_id->toBe($this->company->id)->sort_order->toBe(6);

    $this->actingAs($this->admin)
        ->put(route('payment-methods.update', $method), ['name' => 'Stanbic Bank cheque', 'reference_label' => 'Cheque no.', 'is_active' => '0'])
        ->assertSessionHasNoErrors();

    expect($method->refresh())->name->toBe('Stanbic Bank cheque')->is_active->toBeFalse()
        ->and(fn () => $method->delete())->toThrow(LogicException::class);
});

test('a payment method name is unique within the company only', function () {
    $this->actingAs($this->admin)
        ->post(route('payment-methods.store'), ['name' => 'Cash', 'reference_label' => 'Voucher number'])
        ->assertSessionHasErrors('name');

    $other = app(CompanyProvisioningService::class)->create(['name' => 'Lakeside Contractors']);
    $otherAdmin = User::factory()->withAbilities(['settings.manage'])->create(['company_id' => $other->id]);

    $this->actingAs($otherAdmin)
        ->post(route('payment-methods.store'), ['name' => 'Petty cash', 'reference_label' => 'Voucher number'])
        ->assertSessionHasNoErrors();
});

test('another company\'s payment methods are not found', function () {
    $other = app(CompanyProvisioningService::class)->create(['name' => 'Lakeside Contractors']);
    $theirs = PaymentMethod::query()->acrossAllCompanies()->where('company_id', $other->id)->first();

    $this->actingAs($this->admin)
        ->put(route('payment-methods.update', $theirs), ['name' => 'Mine now', 'reference_label' => 'X'])
        ->assertNotFound();
});

test('company settings need settings.manage', function () {
    $user = User::factory()->withAbilities(['projects.view'])->create(['company_id' => $this->company->id]);

    $this->actingAs($user)->get(route('company-settings.edit'))->assertForbidden();
    $this->actingAs($user)->put(route('company-settings.update'), companySettings())->assertForbidden();
    $this->actingAs($user)->post(route('payment-methods.store'), ['name' => 'X', 'reference_label' => 'Y'])->assertForbidden();
    $this->actingAs($user)->post(route('company-settings.logo.store'), ['logo' => UploadedFile::fake()->image('l.png')])->assertForbidden();
});

test('a new company starts with the default payment methods', function () {
    $company = app(CompanyProvisioningService::class)->create(['name' => 'Fresh Co']);

    expect(PaymentMethod::query()->acrossAllCompanies()->where('company_id', $company->id)->orderBy('sort_order')->pluck('name')->all())
        ->toBe(['MTN Mobile Money', 'Airtel Money', 'Bank transfer (EFT / RTGS)', 'Cheque', 'Cash']);
});
