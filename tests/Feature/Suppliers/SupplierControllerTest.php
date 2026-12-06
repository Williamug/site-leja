<?php

use App\Models\AuditLog;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

const FINANCE_SUPPLIER_ABILITIES = ['suppliers.view', 'suppliers.create', 'suppliers.edit', 'suppliers.view-bank-details'];
const PM_SUPPLIER_ABILITIES = ['suppliers.view', 'suppliers.create', 'suppliers.edit'];

/**
 * @return array<string, mixed>
 */
function validSupplier(array $overrides = []): array
{
    return [
        'name' => 'Lubega Steel & Hardware Ltd',
        'category' => 'Steel & hardware',
        'contact_person' => 'Hassan Lubega',
        'phone' => '0701 552 918',
        'email' => 'accounts@lubegasteel.example',
        'address' => 'Kisenyi, Kampala',
        'tin' => '1012345774',
        'payment_terms' => '60 days',
        'payment_details' => [
            'bank_name' => 'Stanbic Bank',
            'account_name' => 'Lubega Steel & Hardware Ltd',
            'account_number' => '9030012344471',
            'mobile_money_number' => '',
        ],
        ...$overrides,
    ];
}

test('the supplier list shows the company\'s active suppliers', function () {
    $user = User::factory()->withAbilities(['suppliers.view'])->create();
    $active = Supplier::factory()->forCompanyOf($user)->create(['name' => 'Nile Valley Cement']);
    Supplier::factory()->forCompanyOf($user)->inactive()->create();
    Supplier::factory()->create();

    $this->actingAs($user)
        ->get(route('suppliers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('suppliers/Index')
            ->has('suppliers.data', 1)
            ->where('suppliers.data.0.reference', $active->reference)
            ->where('can.create', false));
});

test('the supplier list can be filtered by status and category, and searched', function () {
    $user = User::factory()->withAbilities(['suppliers.view'])->create();
    Supplier::factory()->forCompanyOf($user)->create(['name' => 'Nile Valley Cement', 'category' => 'Cement']);
    Supplier::factory()->forCompanyOf($user)->create(['name' => 'Hima Cement Depot', 'category' => 'Cement', 'tin' => '1099999999']);
    Supplier::factory()->forCompanyOf($user)->inactive()->create(['name' => 'Kasese Quarry', 'category' => 'Aggregates']);

    $this->actingAs($user)
        ->get(route('suppliers.index', ['category' => 'Cement', 'search' => '1099999999']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('suppliers.data', 1)
            ->where('suppliers.data.0.name', 'Hima Cement Depot'));

    $this->actingAs($user)
        ->get(route('suppliers.index', ['status' => 'inactive']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('suppliers.data', 1)
            ->where('suppliers.data.0.name', 'Kasese Quarry'));
});

test('suppliers need suppliers.view', function () {
    $user = User::factory()->withAbilities(['dashboard.view'])->create();

    $this->actingAs($user)->get(route('suppliers.index'))->assertForbidden();
    $this->actingAs($user)->get(route('suppliers.show', Supplier::factory()->forCompanyOf($user)->create()))->assertForbidden();
});

test('a supplier is added with the next reference, a normalised phone and encrypted payment details', function () {
    $finance = User::factory()->withAbilities(FINANCE_SUPPLIER_ABILITIES)->create();

    $this->actingAs($finance)
        ->post(route('suppliers.store'), validSupplier())
        ->assertSessionHasNoErrors();

    $supplier = Supplier::query()->sole();

    expect($supplier)
        ->reference->toBe('SUP-0001')
        ->company_id->toBe($finance->company_id)
        ->created_by->toBe($finance->id)
        ->phone->toBe('+256701552918')
        ->payment_details->toBe([
            'bank_name' => 'Stanbic Bank',
            'account_name' => 'Lubega Steel & Hardware Ltd',
            'account_number' => '9030012344471',
        ])
        ->and(DB::table('suppliers')->value('payment_details'))->not->toContain('9030012344471');
});

test('supplier details are validated', function (array $overrides, string $field) {
    $finance = User::factory()->withAbilities(FINANCE_SUPPLIER_ABILITIES)->create();
    Supplier::factory()->forCompanyOf($finance)->create(['name' => 'Taken Name Ltd']);

    $this->actingAs($finance)
        ->post(route('suppliers.store'), validSupplier($overrides))
        ->assertSessionHasErrors($field);
})->with([
    'missing name' => [['name' => ''], 'name'],
    'name already used in the company' => [['name' => 'Taken Name Ltd'], 'name'],
    'TIN not 10 digits' => [['tin' => '12345'], 'tin'],
    'not a ugandan phone' => [['phone' => '+254712345678'], 'phone'],
    'bad mobile money number' => [['payment_details' => ['mobile_money_number' => '123']], 'payment_details.mobile_money_number'],
]);

test('another company may use the same supplier name', function () {
    Supplier::factory()->create(['name' => 'Lubega Steel & Hardware Ltd']);
    $finance = User::factory()->withAbilities(FINANCE_SUPPLIER_ABILITIES)->create();

    $this->actingAs($finance)
        ->post(route('suppliers.store'), validSupplier())
        ->assertSessionHasNoErrors();
});

test('adding a supplier needs suppliers.create', function () {
    $viewer = User::factory()->withAbilities(['suppliers.view'])->create();

    $this->actingAs($viewer)->get(route('suppliers.create'))->assertForbidden();
    $this->actingAs($viewer)->post(route('suppliers.store'), validSupplier())->assertForbidden();

    expect(Supplier::query()->count())->toBe(0);
});

test('payment details sent by someone who may not see them are ignored', function () {
    $manager = User::factory()->withAbilities(PM_SUPPLIER_ABILITIES)->create();

    $this->actingAs($manager)
        ->post(route('suppliers.store'), validSupplier())
        ->assertSessionHasNoErrors();

    expect(Supplier::query()->sole()->payment_details)->toBeNull();
});

test('an edit by someone who may not see payment details leaves them as they were', function () {
    $manager = User::factory()->withAbilities(PM_SUPPLIER_ABILITIES)->create();
    $supplier = Supplier::factory()->forCompanyOf($manager)->withPaymentDetails()->create();

    $this->actingAs($manager)
        ->get(route('suppliers.edit', $supplier))
        ->assertInertia(fn (Assert $page) => $page->where('supplier.payment_details', null));

    $this->actingAs($manager)
        ->put(route('suppliers.update', $supplier), validSupplier(['payment_details' => ['account_number' => '1111']]))
        ->assertSessionHasNoErrors();

    expect($supplier->refresh()->payment_details['account_number'])->toBe('9030012344471');
});

test('the profile shows payment details masked, and only to those who may see them', function () {
    $finance = User::factory()->withAbilities(FINANCE_SUPPLIER_ABILITIES)->create();
    $viewer = User::factory()->withAbilities(['suppliers.view'])->create(['company_id' => $finance->company_id]);
    $supplier = Supplier::factory()->forCompanyOf($finance)->withPaymentDetails()->create();

    $this->actingAs($finance)
        ->get(route('suppliers.show', $supplier))
        ->assertInertia(fn (Assert $page) => $page
            ->component('suppliers/Show')
            ->where('supplier.payment_details', ['Stanbic Bank · ••••4471']));

    $this->actingAs($viewer)
        ->get(route('suppliers.show', $supplier))
        ->assertInertia(fn (Assert $page) => $page
            ->where('supplier.payment_details', null)
            ->where('can.edit', false));
});

test('payment details never reach the audit log, but a change to them is recorded', function () {
    $finance = User::factory()->withAbilities(FINANCE_SUPPLIER_ABILITIES)->create();
    $supplier = Supplier::factory()->forCompanyOf($finance)->withPaymentDetails()->create();

    $this->actingAs($finance)
        ->put(route('suppliers.update', $supplier), validSupplier([
            'name' => $supplier->name,
            'payment_details' => ['bank_name' => 'Absa Bank Uganda', 'account_number' => '6004512790'],
        ]))
        ->assertSessionHasNoErrors();

    $entries = AuditLog::query()->where('subject_type', $supplier->getMorphClass())->where('subject_id', $supplier->id)->get();

    expect($entries->pluck('description'))->toContain("Changed payment details for {$supplier->reference} {$supplier->name}.")
        ->and($entries->toJson())->not->toContain('6004512790')
        ->and($entries->toJson())->not->toContain('9030012344471');
});

test('a supplier is switched off rather than deleted', function () {
    $finance = User::factory()->withAbilities(FINANCE_SUPPLIER_ABILITIES)->create();
    $supplier = Supplier::factory()->forCompanyOf($finance)->create();

    $this->actingAs($finance)
        ->put(route('suppliers.update', $supplier), validSupplier(['name' => $supplier->name, 'is_active' => '0']))
        ->assertRedirect(route('suppliers.show', $supplier));

    expect($supplier->refresh()->is_active)->toBeFalse()
        ->and(fn () => $supplier->delete())->toThrow(LogicException::class);
});

test('changing a supplier needs suppliers.edit', function () {
    $viewer = User::factory()->withAbilities(['suppliers.view', 'suppliers.create'])->create();
    $supplier = Supplier::factory()->forCompanyOf($viewer)->create();

    $this->actingAs($viewer)->get(route('suppliers.edit', $supplier))->assertForbidden();
    $this->actingAs($viewer)->put(route('suppliers.update', $supplier), validSupplier())->assertForbidden();
});

test('another company\'s supplier cannot be reached', function () {
    $finance = User::factory()->withAbilities(FINANCE_SUPPLIER_ABILITIES)->create();
    $theirs = Supplier::factory()->create();

    $this->actingAs($finance)->get(route('suppliers.show', $theirs))->assertNotFound();
    $this->actingAs($finance)->put(route('suppliers.update', $theirs), validSupplier())->assertNotFound();
});
