<?php

use App\Models\AuditLog;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use App\Models\Supplier;
use App\Support\AuditTrail;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia as Assert;

require_once __DIR__.'/../Access/helpers.php';

beforeEach(function () {
    $this->company = companyWithRoles();
    $this->director = memberOf($this->company, 'Director', ['name' => 'Grace Namuli']);
    $this->auditor = memberOf($this->company, 'Auditor', ['name' => 'Ruth Nakato']);
    $this->finance = memberOf($this->company, 'Finance Manager', ['name' => 'Peter Okello']);
});

/**
 * Write an entry as someone, at a time, the way a real action would.
 */
function recordAs($user, string $ability, string $description, $subject = null, ?string $at = null, array $tags = []): void
{
    test()->travelTo($at ?? now());
    // Set, not logged in: a login writes its own entries.
    Auth::setUser($user);
    AuditTrail::record($ability, $description, $subject, ['status' => 'before'], ['status' => 'after'], $tags === [] ? null : $tags);
    Auth::forgetUser();
    test()->travelBack();
}

test('the trail lists this company\'s entries, newest first, with who did it and their role at the time', function () {
    recordAs($this->finance, 'suppliers.edit', 'Changed payment details for SUP-0021.', at: '2027-01-05 09:15:00');
    recordAs($this->director, 'budgets.approve', 'Approved budget revision REV-0012-01.', at: '2027-01-05 12:00:00');
    recordAs(memberOf(companyWithRoles(), 'Director'), 'budgets.approve', 'Elsewhere.');

    $this->actingAs($this->auditor)
        ->get(route('audit.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('audit/Index')
            ->where('entries.data.0.change', 'Approved budget revision REV-0012-01.')
            ->where('entries.data.0.user', 'Grace Namuli')
            ->where('entries.data.0.role', 'Director')
            ->where('entries.data.0.action', 'Approve')
            ->where('entries.data.0.when', '05 Jan 15:00')
            ->where('entries.data.1.role', 'Finance Manager')
            ->where('entries.total', fn (int $total) => $total >= 2)
            ->where('entries.data', fn ($rows) => collect($rows)->every(fn ($row) => $row['change'] !== 'Elsewhere.'))
            ->where('readOnly', true));
});

test('the role shown is the one held when acting, not today\'s', function () {
    recordAs($this->finance, 'suppliers.edit', 'Changed a supplier.');
    $this->finance->forceFill(['role_id' => roleNamed($this->company, 'Auditor')->id])->save();

    expect(AuditLog::query()->acrossAllCompanies()->where('description', 'Changed a supplier.')->value('user_level'))->toBe('Finance Manager');
});

test('a Director is not told the trail is read-only, and someone without audit.view is refused', function () {
    $this->actingAs($this->director)->get(route('audit.index'))->assertInertia(fn (Assert $page) => $page->where('readOnly', false));

    $site = memberOf($this->company, 'Site Manager');
    $this->actingAs($site)->get(route('audit.index'))->assertForbidden();
    $this->actingAs($site)->get(route('audit.export'))->assertForbidden();
});

test('entries can be filtered by user, action, record type and date', function () {
    recordAs($this->finance, 'suppliers.edit', 'Peter changed a supplier.', at: '2026-12-01 10:00:00');
    recordAs($this->director, 'budgets.approve', 'Grace approved a budget.', at: '2026-12-04 10:00:00');

    $changes = fn (array $query) => collect($this->actingAs($this->auditor)->get(route('audit.index', $query))->inertiaProps('entries.data'))->pluck('change')->all();

    expect($changes(['user' => $this->finance->id]))->toBe(['Peter changed a supplier.'])
        ->and($changes(['action' => 'approve']))->toContain('Grace approved a budget.')->not->toContain('Peter changed a supplier.')
        ->and($changes(['module' => 'Suppliers']))->toBe(['Peter changed a supplier.'])
        ->and($changes(['from' => '2026-12-03', 'to' => '2026-12-05']))->toContain('Grace approved a budget.')->not->toContain('Peter changed a supplier.');
});

test('the project filter finds entries about the project and about its sites', function () {
    $kira = Project::factory()->create(['company_id' => $this->company->id, 'created_by' => $this->director->id]);
    $other = Project::factory()->create(['company_id' => $this->company->id, 'created_by' => $this->director->id]);
    $site = Site::factory()->create(['project_id' => $kira->id]);

    recordAs($this->director, 'projects.edit', 'Changed Kira Heights.', $kira);
    recordAs($this->director, 'sites.edit', 'Changed a Kira site.', $site);
    recordAs($this->director, 'projects.edit', 'Changed another project.', $other);

    $changes = collect($this->actingAs($this->auditor)->get(route('audit.index', ['project' => $kira->id]))->inertiaProps('entries.data'))->pluck('change');

    expect($changes)->toContain('Changed Kira Heights.')->toContain('Changed a Kira site.')->not->toContain('Changed another project.');
});

test('a search finds an entry by the reference of the record it is about', function () {
    $supplier = Supplier::factory()->create(['company_id' => $this->company->id, 'reference' => 'SUP-0021']);
    recordAs($this->finance, 'suppliers.edit', 'Changed the payment terms.', $supplier);
    recordAs($this->finance, 'suppliers.edit', 'Changed something else.');

    $this->actingAs($this->auditor)
        ->get(route('audit.index', ['search' => 'SUP-0021']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entries.data', fn ($rows) => collect($rows)->pluck('change')->contains('Changed the payment terms.')
                && ! collect($rows)->pluck('change')->contains('Changed something else.')
                && collect($rows)->every(fn ($row) => $row['record'] === 'SUP-0021')));
});

test('an entry opens in full: before and after, device, reason', function () {
    recordAs($this->finance, 'suppliers.edit', 'Changed the bank account.', tags: ['reason' => 'Supplier letter of 01 Dec, confirmed by phone']);
    $entry = AuditLog::query()->acrossAllCompanies()->where('description', 'Changed the bank account.')->sole();

    $this->actingAs($this->auditor)
        ->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36')
        ->get(route('audit.index', ['entry' => $entry->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entry.change', 'Changed the bank account.')
            ->where('entry.reason', 'Supplier letter of 01 Dec, confirmed by phone')
            ->where('entry.changes.0', ['field' => 'Status', 'before' => 'before', 'after' => 'after'])
            ->where('entry.from', fn (string $from) => str_starts_with($from, 'Web')));
});

test('another company\'s entry can\'t be opened', function () {
    recordAs(memberOf(companyWithRoles(), 'Director'), 'budgets.approve', 'Theirs.');
    $theirs = AuditLog::query()->acrossAllCompanies()->where('description', 'Theirs.')->sole();

    $this->actingAs($this->auditor)->get(route('audit.index', ['entry' => $theirs->id]))->assertNotFound();
});

test('the export is a CSV of the filtered entries, safe to open in a spreadsheet', function () {
    recordAs($this->finance, 'suppliers.edit', '=HYPERLINK("http://evil.example")', at: '2026-12-05 09:15:00');
    recordAs($this->director, 'budgets.approve', 'Approved REV-0012-01.');

    $response = $this->actingAs($this->auditor)->get(route('audit.export', ['user' => $this->finance->id]));

    $response->assertOk()->assertHeader('Content-Type', 'text/csv; charset=utf-8');
    $lines = array_map('str_getcsv', array_filter(explode("\n", $response->streamedContent())));

    expect($lines[0])->toBe(['When', 'User', 'Role', 'Action', 'Record type', 'Record', 'Change', 'IP address', 'Device'])
        ->and($lines)->toHaveCount(2)
        ->and($lines[1][0])->toBe('2026-12-05 12:15:00')
        ->and($lines[1][1])->toBe('Peter Okello')
        ->and($lines[1][6])->toBe('\'=HYPERLINK("http://evil.example")');
});

test('a model change made through the screens appears with its fields', function () {
    $this->actingAs($this->director)
        ->post(route('cost-categories.store'), ['code' => 'SEC', 'name' => 'Security services'])
        ->assertSessionHasNoErrors();

    $category = CostCategory::query()->acrossAllCompanies()->where('code', 'SEC')->sole();
    $entry = AuditLog::query()->acrossAllCompanies()->where('subject_type', CostCategory::class)->where('subject_id', $category->id)->sole();

    $this->actingAs($this->auditor)
        ->get(route('audit.index', ['entry' => $entry->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('entry.action', 'Created')
            ->where('entry.user', 'Grace Namuli')
            ->where('entry.role', 'Director')
            ->where('entry.changes', fn ($changes) => collect($changes)->contains(fn ($row) => $row['field'] === 'Name' && $row['after'] === 'Security services')));
});
