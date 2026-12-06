<?php

use App\Support\PermissionCatalogue;
use Symfony\Component\Finder\Finder;

/**
 * Ability names the code checks: can('x.y'), Gate::authorize('x.y'),
 * allows/denies('x.y'), AuditTrail::record('x.y'), 'can:x.y' middleware,
 * and the frontend's can('x.y').
 *
 * @param  array<int, string>  $directories
 * @return array<int, string>
 */
function abilitiesCheckedIn(array $directories, array $exclude = []): array
{
    $found = [];

    $files = Finder::create()->files()->in($directories)->name(['*.php', '*.ts', '*.vue'])->notPath($exclude);

    foreach ($files as $file) {
        preg_match_all(
            "/(?:\\bcan|authorize|allows|denies|cannot|record|holders->users|holders->roles)\\(\\s*'([a-z-]+\\.[a-z-]+)'|'can:([a-z-]+\\.[a-z-]+)'/",
            $file->getContents(),
            $matches,
        );

        $found = [...$found, ...array_filter($matches[1]), ...array_filter($matches[2])];
    }

    return array_values(array_unique($found));
}

test('every ability the code checks is in the catalogue', function () {
    $checked = abilitiesCheckedIn([app_path(), base_path('routes'), config_path(), resource_path('js')], ['Support/PermissionCatalogue.php']);

    expect(array_values(array_diff($checked, PermissionCatalogue::names())))->toBe([]);
});

test('every ability in the catalogue is checked on the server, unless its module has no pages yet', function () {
    $checked = abilitiesCheckedIn([app_path(), base_path('routes'), config_path()], ['Support/PermissionCatalogue.php']);

    $unchecked = collect(PermissionCatalogue::names())
        ->reject(fn (string $ability) => PermissionCatalogue::pendingModule(explode('.', $ability)[0]) !== null)
        ->reject(fn (string $ability) => in_array($ability, $checked, true))
        ->values()
        ->all();

    expect($unchecked)->toBe([]);
});

test('a pending module is one the catalogue declares', function () {
    expect(array_diff(array_keys(PermissionCatalogue::PENDING_MODULES), array_keys(PermissionCatalogue::modules())))->toBe([]);
});
