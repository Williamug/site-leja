<?php

use App\Models\Company;
use App\Services\References\ReferenceGenerator;
use Illuminate\Support\Facades\DB;

test('allocates sequential references within a sequence', function () {
    $company = Company::factory()->create();
    $generator = app(ReferenceGenerator::class);

    $references = DB::transaction(fn () => [
        $generator->next('FR-2026', companyId: $company->id),
        $generator->next('FR-2026', companyId: $company->id),
    ]);

    expect($references)->toBe(['FR-2026-0001', 'FR-2026-0002']);
});

test('keeps separate sequences per key and per company', function () {
    [$first, $second] = Company::factory()->count(2)->create();
    $generator = app(ReferenceGenerator::class);

    $references = DB::transaction(fn () => [
        $generator->next('FR-2026', companyId: $first->id),
        $generator->next('PAY-2026', companyId: $first->id),
        $generator->next('FR-2026', companyId: $second->id),
    ]);

    expect($references)->toBe(['FR-2026-0001', 'PAY-2026-0001', 'FR-2026-0001']);
});

test('pads to the requested width', function () {
    $company = Company::factory()->create();

    $reference = DB::transaction(fn () => app(ReferenceGenerator::class)->next('PRJ', 4, $company->id));

    expect($reference)->toBe('PRJ-0001');
});

test('does not skip a number when the saving transaction rolls back', function () {
    $company = Company::factory()->create();
    $generator = app(ReferenceGenerator::class);

    try {
        DB::transaction(function () use ($generator, $company): void {
            $generator->next('FR-2026', companyId: $company->id);

            throw new RuntimeException('Saving the request failed.');
        });
    } catch (RuntimeException) {
    }

    expect(DB::transaction(fn () => $generator->next('FR-2026', companyId: $company->id)))->toBe('FR-2026-0001');
});

test('refuses to allocate without a company in scope', function () {
    DB::transaction(fn () => app(ReferenceGenerator::class)->next('FR-2026'));
})->throws(LogicException::class);
