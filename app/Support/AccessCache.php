<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Cache;

/**
 * Caches each user's resolved role and abilities until access changes.
 *
 * Invalidation is by version stamp, never by deleting keys: every entry is
 * stored under the company's current access version, and bumping the version
 * orphans every cached set for that company at once. Nothing has to work out
 * whose permissions a change affected, which is exactly the reasoning that
 * leaves someone holding an ability that was taken away.
 *
 * The TTL is a backstop; correctness comes from the bump.
 */
class AccessCache
{
    private const TTL_SECONDS = 900;

    /**
     * @param  Closure(): array{role: ?string, permissions: array<int, string>}  $callback
     * @return array{role: ?string, permissions: array<int, string>}
     */
    public static function remember(int $companyId, int $userId, Closure $callback): array
    {
        return Cache::remember(self::key($companyId, $userId), self::TTL_SECONDS, $callback);
    }

    /**
     * Invalidate every cached permission set for a company.
     */
    public static function bump(int $companyId): void
    {
        $versionKey = self::versionKey($companyId);

        // add() first, so a cold cache starts at 1 rather than losing the bump:
        // increment() on a missing key is a no-op in some stores.
        Cache::add($versionKey, 1, self::TTL_SECONDS * 6);
        Cache::increment($versionKey);
    }

    private static function key(int $companyId, int $userId): string
    {
        $version = (int) Cache::get(self::versionKey($companyId), 1);

        return "access:{$companyId}:v{$version}:user:{$userId}";
    }

    private static function versionKey(int $companyId): string
    {
        return "access-version:{$companyId}";
    }
}
