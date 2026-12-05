<?php

use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditTrail;

test('records an act under the module and verb of its ability', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    AuditTrail::record('payments.record', 'Recorded PAY-2026-0001.', $user, after: ['amount' => '1000000.00']);

    $entry = AuditLog::query()->latest('id')->first();

    expect($entry->only(['module', 'action', 'description', 'user_id', 'company_id', 'subject_id']))->toBe([
        'module' => 'Payments',
        'action' => 'record',
        'description' => 'Recorded PAY-2026-0001.',
        'user_id' => $user->id,
        'company_id' => $user->company_id,
        'subject_id' => $user->id,
    ])->and($entry->new_values)->toBe(['amount' => '1000000.00']);
});

test('refuses an act that no ability permits', function () {
    AuditTrail::record('payments.publish', 'Published a payment.');
})->throws(InvalidArgumentException::class);
