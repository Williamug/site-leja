<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Williamug\Audited\Services\ActivityLogService;

/**
 * Records a business act, named by the ability that permits it.
 *
 *     AuditTrail::record('requests.approve', "Approved {$request->reference}.", $request);
 *
 * "Who may" (the permission matrix) and "who did" (the audit trail) use the
 * same vocabulary, so an auditor never has to translate between them. An
 * ability that is not in PermissionCatalogue throws rather than being recorded
 * under a name nobody can be granted.
 *
 * The package stays behind this seam: services name the act, not the library.
 */
final class AuditTrail
{
    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>|null  $tags
     */
    public static function record(
        string $ability,
        string $description,
        ?Model $subject = null,
        ?array $before = null,
        ?array $after = null,
        ?array $tags = null,
    ): void {
        if (! PermissionCatalogue::has($ability)) {
            throw new InvalidArgumentException(
                "Cannot audit `{$ability}`: it is not an ability in PermissionCatalogue. "
                .'Acts are recorded by the permission that allows them.'
            );
        }

        [$module, $action] = explode('.', $ability, 2);

        ActivityLogService::log(
            action: $action,
            module: PermissionCatalogue::modules()[$module]['label'],
            description: $description,
            oldValues: $before,
            newValues: $after,
            subject: $subject,
            tags: $tags,
        );
    }
}
