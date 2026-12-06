<?php

namespace App\Models\Attributes;

use Attribute;

/**
 * Marks a model that deliberately doesn't use the Auditable trait, and says
 * why (D19). The usual reason is an append-only record whose service writes
 * its own, plainer AuditTrail entry. AuditableCoverageTest fails for any
 * model with neither the trait nor this attribute.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class AuditedElsewhere
{
    public function __construct(public string $reason) {}
}
