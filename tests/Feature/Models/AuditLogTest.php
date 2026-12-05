<?php

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

test('stamps the acting user\'s company on each entry', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    Role::query()->create(['name' => 'Quantity Surveyor']);

    expect(AuditLog::query()->latest('id')->first()->company_id)->toBe($user->company_id);
});

test('files an entry written with no company in scope under its subject\'s company', function () {
    $company = Company::factory()->create();

    $role = Role::factory()->for($company)->create();

    $entry = AuditLog::query()->acrossAllCompanies()
        ->where('subject_type', Role::class)
        ->where('subject_id', $role->id)
        ->first();

    expect($entry->company_id)->toBe($company->id);
});

test('files a failed sign-in under the company of the email that was typed', function () {
    $user = User::factory()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);

    expect(AuditLog::query()->acrossAllCompanies()->where('action', 'failed_login')->value('company_id'))
        ->toBe($user->company_id);
});

test('a user cannot read another company\'s audit entries', function () {
    Role::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user);

    expect(AuditLog::query()->where('company_id', '!=', $user->company_id)->count())->toBe(0);
});

test('an entry cannot be changed through the model', function () {
    Role::factory()->create();

    AuditLog::query()->acrossAllCompanies()->first()->update(['description' => 'Rewritten']);
})->throws(RuntimeException::class, 'immutable');

test('an entry cannot be deleted through the model', function () {
    Role::factory()->create();

    AuditLog::query()->acrossAllCompanies()->first()->delete();
})->throws(RuntimeException::class, 'immutable');

test('the database rejects updates that bypass the model', function () {
    Role::factory()->create();

    DB::table('audit_logs')->update(['description' => 'Rewritten']);
})->throws(QueryException::class, 'immutable');

test('the database rejects deletes that bypass the model', function () {
    Role::factory()->create();

    DB::table('audit_logs')->delete();
})->throws(QueryException::class, 'immutable');
