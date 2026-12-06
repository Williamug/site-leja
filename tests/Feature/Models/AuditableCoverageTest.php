<?php

use App\Models\Attributes\AuditedElsewhere;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Williamug\Audited\Traits\Auditable;

/**
 * @return array<int, class-string<Model>>
 */
function appModels(): array
{
    return collect(glob(app_path('Models/*.php')))
        ->map(fn (string $path) => 'App\\Models\\'.Str::before(basename($path), '.php'))
        ->filter(fn (string $class) => is_subclass_of($class, Model::class) && ! (new ReflectionClass($class))->isAbstract())
        ->values()
        ->all();
}

test('every model is audited, or says why not (D19)', function () {
    $unaccounted = collect(appModels())
        ->reject(fn (string $class) => in_array(Auditable::class, class_uses_recursive($class), true))
        ->reject(fn (string $class) => (new ReflectionClass($class))->getAttributes(AuditedElsewhere::class) !== [])
        ->values()
        ->all();

    expect($unaccounted)->toBe([], 'Add the Auditable trait, or #[AuditedElsewhere(reason)] saying what records its changes.');
});

test('a model is not both audited and marked as audited elsewhere', function () {
    $both = collect(appModels())
        ->filter(fn (string $class) => in_array(Auditable::class, class_uses_recursive($class), true))
        ->filter(fn (string $class) => (new ReflectionClass($class))->getAttributes(AuditedElsewhere::class) !== [])
        ->values()
        ->all();

    expect($both)->toBe([]);
});

test('every reason for not auditing says something', function () {
    collect(appModels())
        ->flatMap(fn (string $class) => (new ReflectionClass($class))->getAttributes(AuditedElsewhere::class))
        ->each(fn (ReflectionAttribute $attribute) => expect(strlen($attribute->newInstance()->reason))->toBeGreaterThan(20));
});

test('a model made with make:model starts scoped to its company and audited', function () {
    $stub = file_get_contents(base_path('stubs/model.stub'));

    expect($stub)->toContain('use Auditable, BelongsToCompany;');
});
