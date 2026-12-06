<?php

namespace App\Services\Approvals;

use App\Enums\ApprovalStage;
use App\Enums\OverdueAdvancePolicy;
use App\Models\ApprovalRule;
use App\Models\Company;
use App\Support\AuditTrail;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The company's approval rules and advance policies (D4, D8; design:
 * ApprovalRules). Tiers are saved as a whole set: each tier's upper limit
 * is entered, its lower limit follows from the tier before, so the set can
 * never have gaps or overlaps. The last tier has no limit.
 *
 * Requests copy their chain from chainFor() when submitted (D12), so saving
 * new rules never changes a request already in flight.
 */
class ApprovalRuleService
{
    /**
     * Audit entries for this settings page carry this tag, so its change
     * history can be read back.
     */
    public const AUDIT_AREA = 'approval-rules';

    /**
     * The D4 defaults every new company starts with.
     *
     * @return array<int, array{max: string|null, stages: array<int, ApprovalStage>}>
     */
    public static function defaults(): array
    {
        return [
            ['max' => '500000', 'stages' => [ApprovalStage::ProjectManager]],
            ['max' => '5000000', 'stages' => [ApprovalStage::ProjectManager, ApprovalStage::FinanceManager]],
            ['max' => null, 'stages' => [ApprovalStage::ProjectManager, ApprovalStage::FinanceManager, ApprovalStage::Director]],
        ];
    }

    /**
     * Give a new company the default tiers. Runs inside the company's
     * CompanyContext (CompanyProvisioningService).
     */
    public function provisionDefaults(Company $company): void
    {
        if ($company->approvalRules()->exists()) {
            return;
        }

        $this->write(self::defaults());

        AuditTrail::record('settings.manage', 'Company set up with the default approval rules.', $company, tags: ['area' => self::AUDIT_AREA]);
    }

    /**
     * The current tiers, lowest first, with their steps loaded.
     *
     * @return Collection<int, ApprovalRule>
     */
    public function tiers(): Collection
    {
        return ApprovalRule::query()->with('steps')->orderBy('min_amount')->get();
    }

    /**
     * The approval steps a request for this amount needs, in order.
     *
     * @return array<int, ApprovalStage>
     */
    public function chainFor(Money $amount): array
    {
        $tier = $this->tiers()->first(fn (ApprovalRule $rule): bool => $rule->max_amount === null || ! $amount->isGreaterThan($rule->max_amount));

        return $tier?->stages() ?? [];
    }

    /**
     * Replace the tiers and save the policies, recording each change in the
     * audit trail (never the unchanged parts).
     *
     * @param  array<int, array{max: string|null, stages: array<int, ApprovalStage>}>  $tiers
     * @param  array{budget_alert_percent: string, accountability_days: int, accountability_reminder_days: int, overdue_advance_policy: OverdueAdvancePolicy}  $policies
     */
    public function save(Company $company, array $tiers, array $policies): void
    {
        $this->assertContinuous($tiers);

        DB::transaction(function () use ($company, $tiers, $policies): void {
            $company = Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
            $before = $this->snapshot();

            ApprovalRule::query()->delete();
            $this->write($tiers);

            $changes = [...$this->tierChanges($before, $tiers), ...$this->policyChanges($company, $policies)];

            $company->fill($policies);
            // Recorded below in plain words; the field-by-field entry would repeat it.
            $company->saveQuietly();

            foreach ($changes as [$label, $from, $to]) {
                AuditTrail::record(
                    'settings.manage',
                    $from === null ? "{$label}: {$to}." : "{$label} changed from {$from} to {$to}.",
                    $company,
                    before: $from === null ? null : [$label => $from],
                    after: [$label => $to],
                    tags: ['area' => self::AUDIT_AREA],
                );
            }
        });
    }

    /**
     * @param  array<int, array{max: string|null, stages: array<int, ApprovalStage>}>  $tiers
     */
    private function write(array $tiers): void
    {
        $min = Money::zero();

        foreach ($tiers as $tier) {
            $rule = ApprovalRule::query()->create([
                'min_amount' => $min->toDecimal(),
                'max_amount' => $tier['max'] === null ? null : Money::of($tier['max'])->toDecimal(),
            ]);

            foreach (array_values($tier['stages']) as $index => $stage) {
                $rule->steps()->create(['position' => $index + 1, 'stage' => $stage]);
            }

            if ($tier['max'] !== null) {
                $min = Money::of($tier['max'])->plus('1');
            }
        }
    }

    /**
     * Upper limits must rise and only the last tier may be open-ended. The
     * request validates this for people; this guards every other caller.
     *
     * @param  array<int, array{max: string|null, stages: array<int, ApprovalStage>}>  $tiers
     */
    private function assertContinuous(array $tiers): void
    {
        if ($tiers === [] || end($tiers)['max'] !== null) {
            throw new InvalidArgumentException('The last tier must have no upper limit.');
        }

        $previous = Money::zero();

        foreach (array_slice($tiers, 0, -1) as $tier) {
            if ($tier['max'] === null || ! Money::of($tier['max'])->isGreaterThan($previous)) {
                throw new InvalidArgumentException('Each tier\'s limit must be above the one before.');
            }

            if ($tier['stages'] === []) {
                throw new InvalidArgumentException('Every tier needs at least one approval step.');
            }

            $previous = Money::of($tier['max']);
        }
    }

    /**
     * @return array<int, array{max: string|null, stages: array<int, ApprovalStage>}>
     */
    private function snapshot(): array
    {
        return $this->tiers()->map(fn (ApprovalRule $rule): array => [
            'max' => $rule->max_amount,
            'stages' => $rule->stages(),
        ])->all();
    }

    /**
     * "Tier 2 limit changed from 3,000,000 to 5,000,000", tier by tier.
     *
     * @param  array<int, array{max: string|null, stages: array<int, ApprovalStage>}>  $before
     * @param  array<int, array{max: string|null, stages: array<int, ApprovalStage>}>  $after
     * @return array<int, array{0: string, 1: string|null, 2: string}>
     */
    private function tierChanges(array $before, array $after): array
    {
        $changes = [];

        foreach ($after as $index => $tier) {
            $number = $index + 1;
            $old = $before[$index] ?? null;

            if ($old === null) {
                $changes[] = ["Added tier {$number}", null, $this->describeTier($tier)];

                continue;
            }

            if ($this->limit($old['max']) !== $this->limit($tier['max'])) {
                $changes[] = ["Tier {$number} limit", $this->limit($old['max']), $this->limit($tier['max'])];
            }

            if ($this->steps($old['stages']) !== $this->steps($tier['stages'])) {
                $changes[] = ["Tier {$number} steps", $this->steps($old['stages']), $this->steps($tier['stages'])];
            }
        }

        for ($index = count($after); $index < count($before); $index++) {
            $changes[] = ['Removed tier '.($index + 1), null, $this->describeTier($before[$index])];
        }

        return $changes;
    }

    /**
     * @param  array{budget_alert_percent: string, accountability_days: int, accountability_reminder_days: int, overdue_advance_policy: OverdueAdvancePolicy}  $policies
     * @return array<int, array{0: string, 1: string, 2: string}>
     */
    private function policyChanges(Company $company, array $policies): array
    {
        $pairs = [
            ['Budget alert', $this->percent($company->budget_alert_percent), $this->percent($policies['budget_alert_percent'])],
            ['Receipts due within', "{$company->accountability_days} days", "{$policies['accountability_days']} days"],
            ['Reminder before the due date', "{$company->accountability_reminder_days} days", "{$policies['accountability_reminder_days']} days"],
            ['Overdue advance and a new request', $company->overdue_advance_policy->label(), $policies['overdue_advance_policy']->label()],
        ];

        return array_values(array_filter($pairs, fn (array $pair): bool => $pair[1] !== $pair[2]));
    }

    /**
     * @param  array{max: string|null, stages: array<int, ApprovalStage>}  $tier
     */
    private function describeTier(array $tier): string
    {
        return "up to {$this->limit($tier['max'])}, {$this->steps($tier['stages'])}";
    }

    private function limit(?string $max): string
    {
        return $max === null ? 'no limit' : Money::of($max)->format();
    }

    /**
     * @param  array<int, ApprovalStage>  $stages
     */
    private function steps(array $stages): string
    {
        return implode(' → ', array_map(fn (ApprovalStage $stage): string => $stage->label(), $stages));
    }

    private function percent(string $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.').'%';
    }
}
