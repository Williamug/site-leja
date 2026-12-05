<?php

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Tables that carry company_id without a BelongsToCompany model, and why.
 */
$exemptTables = [
    'users' => 'The auth guard resolves users before a company is known; queries use User::inCompany().',
    'reference_sequences' => 'Counter rows, only touched by ReferenceGenerator with an explicit company.',
];

test('every table with a company_id column has a model using BelongsToCompany', function () use ($exemptTables) {
    $scopedTables = collect(glob(app_path('Models/*.php')))
        ->map(fn (string $path) => 'App\\Models\\'.Str::before(basename($path), '.php'))
        ->filter(fn (string $class) => is_subclass_of($class, Model::class))
        ->filter(fn (string $class) => in_array(BelongsToCompany::class, class_uses_recursive($class), true))
        ->map(fn (string $class) => (new $class)->getTable())
        ->all();

    $unscoped = collect(Schema::getTableListing(schemaQualified: false))
        ->filter(fn (string $table) => Schema::hasColumn($table, 'company_id'))
        ->reject(fn (string $table) => array_key_exists($table, $exemptTables))
        ->reject(fn (string $table) => in_array($table, $scopedTables, true))
        ->values()
        ->all();

    expect($unscoped)->toBe([]);
});
