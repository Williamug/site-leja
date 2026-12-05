<?php

namespace Database\Seeders;

use App\Enums\ContractType;
use App\Enums\GuaranteeType;
use App\Enums\ProjectStatus;
use App\Enums\SiteStatus;
use App\Models\Company;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\ProjectGuarantee;
use App\Models\Scopes\CompanyContext;
use App\Models\Site;
use App\Models\User;
use App\Services\Budgets\BudgetService;
use App\Services\Projects\ProjectService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Sample projects covering every project status, single and multi-site
 * projects, site-level assignments, and guarantees in each state (in force,
 * expiring, expired, released). Guarantee dates are relative to today, so
 * the warnings always show.
 *
 * Budgets go through BudgetService like real ones. Kira Heights carries the
 * design's history: Rev 0 at 4,000,000,000, Rev 1 approved at
 * 4,200,000,000, and a Rev 2 draft adding 65,000,000 for crane hire. The
 * others cover the remaining states: an original waiting for the Director
 * (Ntinda), several approved revisions (Namanve), a rejected revision
 * (Jinja), a budget kept after cancellation (Gulu), and the second company's
 * own budget (Masaka). The draft Entebbe project has no budget yet.
 *
 * Runs after DemoCompanySeeder.
 */
class DemoProjectSeeder extends Seeder
{
    public function __construct(private ProjectService $projects, private BudgetService $budgets) {}

    public function run(): void
    {
        $this->forCompany(DemoCompanySeeder::MAIN_COMPANY, function (): void {
            $this->kiraHeights();
            $this->mukonoKatoshiRoad();
            $this->ntindaSchool();
            $this->namanveWarehouse();
            $this->jinjaWaterTank();
            $this->entebbeStaffQuarters();
            $this->guluHealthCentre();
        });

        $this->forCompany(DemoCompanySeeder::SECOND_COMPANY, function (): void {
            $this->masakaMarket();
        });
    }

    /**
     * The design's main example: active, measured, two sites.
     */
    private function kiraHeights(): void
    {
        $project = $this->project([
            'name' => 'Kira Heights Apartments — Block B',
            'client_name' => 'Kira Housing Co-operative Society',
            'location' => 'Kira Municipality, Wakiso',
            'description' => 'Six-storey block of 48 two- and three-bedroom apartments with basement parking.',
            'contract_value' => '5350000000',
            'start_date' => '2026-03-03',
            'expected_completion_date' => '2027-06-30',
            'status' => ProjectStatus::Active,
            'contract_number' => 'KHCS/WRKS/2026/004',
            'consultant_name' => 'Arch Design Consultants Ltd',
            'contract_type' => ContractType::Measured,
            'retention_percent' => '10',
            'defects_liability_months' => 12,
            'advance_payment_amount' => '535000000',
            'advance_recovery_percent' => '20',
        ], manager: 'pm@example.com', creator: 'director@example.com');

        $mainBlock = $this->site($project, 'B1', 'Main block', 'Plot 4, Kira', 'site@example.com');
        $this->site($project, 'B2', 'External works & parking', 'Plot 4, Kira', 'agnes@example.com');

        $original = [
            'MAT' => '1070000000', 'STL' => '700000000', 'LAB' => '760000000', 'SUB' => '640000000',
            'EQP' => '290000000', 'TRN' => '180000000', 'FUL' => '120000000', 'ADM' => '95000000',
            'PRO' => '105000000', 'MSC' => '40000000',
        ];
        $allocations = ['B1' => '3480000000', 'B2' => '520000000'];

        $this->budget($project, $original, $allocations, 'Original budget from tender BOQ',
            proposedOn: '2026-02-06', decidedOn: '2026-02-12');
        $this->budget($project, [...$original, 'MAT' => '1150000000', 'STL' => '820000000'], $allocations,
            'Steel +120M and cement +80M after supplier price increases, Aug 2026 price lists attached',
            proposedOn: '2026-09-02', decidedOn: '2026-09-18');
        $this->budget($project, [...$original, 'MAT' => '1150000000', 'STL' => '820000000', 'EQP' => '355000000'], $allocations,
            'Tower crane hire extended 6 weeks after slab delays (Equipment hire)',
            proposedOn: '2026-12-05', submit: false);

        $this->assign($project, 'finance@example.com', by: 'pm@example.com');
        $this->assign($project, 'fred@example.com', by: 'pm@example.com', site: $mainBlock);

        $this->guarantee($project, GuaranteeType::PerformanceBond, '535000000', 'BG/0412/26', 'Stanbic Bank Uganda', issued: '2026-03-01', expiresInDays: 21);
        $this->guarantee($project, GuaranteeType::AdvancePaymentGuarantee, '535000000', 'APG/0413/26', 'Stanbic Bank Uganda', issued: '2026-03-01', expiresInDays: 200);
    }

    /**
     * A long road job: three work locations, one guarantee already lapsed.
     */
    private function mukonoKatoshiRoad(): void
    {
        $project = $this->project([
            'name' => 'Mukono–Katosi Road Rehabilitation (Lot 2)',
            'client_name' => 'Uganda National Roads Authority',
            'location' => 'Mukono District',
            'description' => 'Rehabilitation of 38 km of gravel road to bitumen standard, with drainage structures.',
            'contract_value' => '18400000000',
            'start_date' => '2026-01-12',
            'expected_completion_date' => '2027-12-20',
            'revised_completion_date' => '2028-02-28',
            'status' => ProjectStatus::Active,
            'contract_number' => 'UNRA/WRKS/2025-26/00117',
            'consultant_name' => 'Kagga & Partners Engineers',
            'contract_type' => ContractType::Measured,
            'contract_value_includes_vat' => false,
            'retention_percent' => '5',
            'defects_liability_months' => 12,
            'advance_payment_amount' => '1840000000',
            'advance_recovery_percent' => '25',
        ], manager: 'pm2@example.com', creator: 'director@example.com');

        $this->site($project, 'A', 'Section A, km 0–18', 'Mukono – Kisoga', 'fred@example.com');
        $this->site($project, 'B', 'Section B, km 18–38', 'Kisoga – Katosi', 'agnes@example.com');
        $this->site($project, 'YARD', 'Plant yard & camp', 'Kisoga', null, SiteStatus::OnHold);

        $this->budget($project, [
            'MAT' => '6200000000', 'STL' => '1100000000', 'LAB' => '2300000000', 'SUB' => '2850000000',
            'EQP' => '2400000000', 'TRN' => '650000000', 'FUL' => '980000000', 'ADM' => '240000000',
            'PRO' => '180000000', 'MSC' => '100000000',
        ], ['A' => '8000000000', 'B' => '8200000000'], 'Original budget from the priced bill of quantities',
            proposedOn: '2026-01-08', decidedOn: '2026-01-10', proposer: 'pm2@example.com');

        $this->guarantee($project, GuaranteeType::PerformanceBond, '1840000000', 'PB/2026/0031', 'Centenary Bank', issued: '2026-01-05', expiresInDays: 420);
        $this->guarantee($project, GuaranteeType::AdvancePaymentGuarantee, '1840000000', 'APG/2026/0032', 'Centenary Bank', issued: '2026-01-05', expiresInDays: -4);
    }

    private function ntindaSchool(): void
    {
        $project = $this->project([
            'name' => 'Ntinda Primary School Classroom Block',
            'client_name' => 'Kampala Capital City Authority',
            'location' => 'Ntinda, Kampala',
            'contract_value' => '960000000',
            'start_date' => '2027-01-11',
            'expected_completion_date' => '2027-09-30',
            'status' => ProjectStatus::Planning,
            'contract_number' => 'KCCA/WRKS/2026-27/00042',
            'contract_type' => ContractType::LumpSum,
            'retention_percent' => '10',
            'defects_liability_months' => 6,
        ], manager: 'pm@example.com', creator: 'director@example.com');

        $this->site($project, 'S1', 'School grounds', 'Ntinda', 'site@example.com');

        $this->budget($project, [
            'MAT' => '310000000', 'STL' => '120000000', 'LAB' => '190000000', 'SUB' => '95000000',
            'EQP' => '30000000', 'TRN' => '25000000', 'ADM' => '20000000', 'MSC' => '10000000',
        ], [], 'Original budget from the KCCA lump-sum tender', proposedOn: '2026-12-02');
    }

    /**
     * Handed over and in its defects liability period.
     */
    private function namanveWarehouse(): void
    {
        $project = $this->project([
            'name' => 'Namanve Distribution Warehouse',
            'client_name' => 'Pearl Dairy Distributors Ltd',
            'location' => 'Namanve Industrial Park',
            'contract_value' => '2750000000',
            'start_date' => '2025-09-01',
            'expected_completion_date' => '2026-07-31',
            'actual_completion_date' => '2026-08-28',
            'status' => ProjectStatus::Completed,
            'contract_type' => ContractType::DesignAndBuild,
            'retention_percent' => '5',
            'defects_liability_months' => 12,
        ], manager: 'pm2@example.com', creator: 'director@example.com');

        $this->site($project, 'W1', 'Warehouse site', 'Plot 88, Namanve', null, SiteStatus::Closed);

        $original = [
            'MAT' => '820000000', 'STL' => '610000000', 'LAB' => '380000000', 'SUB' => '290000000',
            'EQP' => '120000000', 'TRN' => '70000000', 'FUL' => '45000000', 'ADM' => '40000000',
            'PRO' => '30000000', 'MSC' => '15000000',
        ];

        $this->budget($project, $original, ['W1' => '2420000000'], 'Original budget from the design-and-build proposal',
            proposedOn: '2025-08-26', decidedOn: '2025-08-28', proposer: 'pm2@example.com');
        $this->budget($project, [...$original, 'SUB' => '385000000'], ['W1' => '2515000000'],
            'Cold room added at the client\'s request; insulated panel subcontract (Subcontractors +95M)',
            proposedOn: '2026-03-04', decidedOn: '2026-03-10', proposer: 'pm2@example.com');
        $this->budget($project, [...$original, 'SUB' => '385000000', 'LAB' => '410000000', 'MSC' => '45000000'], ['W1' => '2575000000'],
            'Final account: labour overtime to meet handover (+30M) and snagging works (+30M)',
            proposedOn: '2026-08-14', decidedOn: '2026-08-20', proposer: 'pm2@example.com');

        $this->guarantee($project, GuaranteeType::PerformanceBond, '275000000', 'PB/0921/25', 'Absa Bank Uganda', issued: '2025-08-25', expiresInDays: -60, releasedDaysAgo: 70);
        $this->guarantee($project, GuaranteeType::RetentionBond, '137500000', 'RB/0815/26', 'Absa Bank Uganda', issued: '2026-08-28', expiresInDays: 300);
    }

    private function jinjaWaterTank(): void
    {
        $project = $this->project([
            'name' => 'Jinja Industrial Water Tank',
            'client_name' => 'National Water and Sewerage Corporation',
            'location' => 'Jinja',
            'contract_value' => '640000000',
            'start_date' => '2026-05-04',
            'expected_completion_date' => '2026-12-18',
            'status' => ProjectStatus::OnHold,
            'contract_type' => ContractType::LumpSum,
            'description' => 'On hold awaiting the client\'s revised structural drawings.',
        ], manager: 'pm2@example.com', creator: 'director@example.com');

        $this->site($project, 'T1', 'Tank site', 'Masese, Jinja', 'fred@example.com', SiteStatus::OnHold);

        $original = [
            'MAT' => '190000000', 'STL' => '140000000', 'LAB' => '95000000', 'SUB' => '60000000',
            'EQP' => '35000000', 'TRN' => '15000000', 'ADM' => '10000000', 'MSC' => '15000000',
        ];

        $this->budget($project, $original, ['T1' => '560000000'], 'Original budget from the lump-sum tender',
            proposedOn: '2026-04-24', decidedOn: '2026-04-28', proposer: 'pm2@example.com');
        $this->budget($project, [...$original, 'STL' => '188000000'], ['T1' => '608000000'],
            'Heavier reinforcement for the redesigned foundations (Steel +48M)',
            proposedOn: '2026-09-15', decidedOn: '2026-09-19', proposer: 'pm2@example.com',
            rejectedWith: 'Wait for the client\'s revised structural drawings before revising the budget.');
    }

    /**
     * A draft with only the basics, as a project looks before tender award.
     */
    private function entebbeStaffQuarters(): void
    {
        $this->project([
            'name' => 'Entebbe Staff Quarters',
            'client_name' => 'Civil Aviation Authority',
            'location' => 'Entebbe',
            'status' => ProjectStatus::Draft,
        ], manager: null, creator: 'director@example.com');
    }

    /**
     * Cancelled by the client after mobilisation; its site stays for history.
     */
    private function guluHealthCentre(): void
    {
        $project = $this->project([
            'name' => 'Gulu Health Centre IV Extension',
            'client_name' => 'Ministry of Health',
            'location' => 'Gulu City',
            'contract_value' => '1480000000',
            'start_date' => '2026-02-02',
            'expected_completion_date' => '2026-11-30',
            'status' => ProjectStatus::Cancelled,
            'contract_type' => ContractType::LumpSum,
            'description' => 'Cancelled by the client in April 2026 when donor funding was withdrawn.',
        ], manager: 'pm@example.com', creator: 'director@example.com');

        $this->site($project, 'H1', 'Health centre site', 'Gulu City', null, SiteStatus::Closed);

        $this->budget($project, [
            'MAT' => '420000000', 'STL' => '260000000', 'LAB' => '250000000', 'SUB' => '180000000',
            'EQP' => '60000000', 'TRN' => '50000000', 'FUL' => '30000000', 'ADM' => '25000000',
            'PRO' => '20000000', 'MSC' => '15000000',
        ], ['H1' => '1310000000'], 'Original budget from the Ministry of Health tender',
            proposedOn: '2026-01-26', decidedOn: '2026-01-28');
    }

    private function masakaMarket(): void
    {
        $project = $this->project([
            'name' => 'Masaka Central Market Stalls',
            'client_name' => 'Masaka City Council',
            'location' => 'Masaka',
            'contract_value' => '1250000000',
            'start_date' => '2026-06-01',
            'expected_completion_date' => '2027-03-31',
            'status' => ProjectStatus::Active,
            'contract_type' => ContractType::LumpSum,
        ], manager: 'pm@lakeside.example.com', creator: 'director@lakeside.example.com');

        $this->site($project, 'A', 'Market block A', 'Masaka', null);

        $this->budget($project, [
            'MAT' => '360000000', 'STL' => '210000000', 'LAB' => '230000000', 'SUB' => '150000000',
            'EQP' => '45000000', 'TRN' => '35000000', 'ADM' => '25000000', 'PRO' => '20000000',
            'MSC' => '15000000',
        ], [], 'Original budget from the City Council tender',
            proposedOn: '2026-05-20', decidedOn: '2026-05-25',
            proposer: 'pm@lakeside.example.com', director: 'director@lakeside.example.com');
    }

    /**
     * @param  callable(): void  $callback
     */
    private function forCompany(string $name, callable $callback): void
    {
        $company = Company::query()->where('name', $name)->firstOrFail();

        CompanyContext::runFor($company->id, $callback);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function project(array $attributes, ?string $manager, string $creator): Project
    {
        return $this->projects->create(
            [...$attributes, 'project_manager_id' => $manager === null ? null : $this->person($manager)->id],
            $this->person($creator),
        );
    }

    private function site(Project $project, string $code, string $name, string $location, ?string $manager, SiteStatus $status = SiteStatus::Active): Site
    {
        return $this->projects->addSite($project, [
            'code' => $code,
            'name' => $name,
            'location' => $location,
            'site_manager_id' => $manager === null ? null : $this->person($manager)->id,
            'status' => $status,
        ]);
    }

    private function assign(Project $project, string $email, string $by, ?Site $site = null): void
    {
        $this->projects->assign($project, $this->person($email), $site, $this->person($by));
    }

    private function guarantee(
        Project $project,
        GuaranteeType $type,
        string $amount,
        string $reference,
        string $issuer,
        string $issued,
        int $expiresInDays,
        ?int $releasedDaysAgo = null,
    ): void {
        $guarantee = new ProjectGuarantee([
            'type' => $type,
            'reference' => $reference,
            'issuer' => $issuer,
            'amount' => $amount,
            'issued_on' => $issued,
            'expires_on' => today()->addDays($expiresInDays)->toDateString(),
            'released_on' => $releasedDaysAgo === null ? null : today()->subDays($releasedDaysAgo)->toDateString(),
        ]);
        $guarantee->project_id = $project->id;
        $guarantee->save();
    }

    /**
     * Propose a budget revision through BudgetService, then date it as it
     * would have happened. With $decidedOn it is approved, or rejected when
     * $rejectedWith gives the Director's reason. Without $decidedOn it is
     * left submitted, and with $submit false it is left as a draft.
     *
     * @param  array<string, string>  $amounts  cost category code => amount
     * @param  array<string, string>  $allocations  site code => amount
     */
    private function budget(
        Project $project,
        array $amounts,
        array $allocations,
        string $reason,
        string $proposedOn,
        ?string $decidedOn = null,
        bool $submit = true,
        string $proposer = 'pm@example.com',
        string $director = 'director@example.com',
        ?string $rejectedWith = null,
    ): void {
        $categories = CostCategory::query()->pluck('id', 'code');
        $sites = $project->sites()->pluck('id', 'code');

        $revision = $this->budgets->openDraft($project, $this->person($proposer));
        $categoryAmounts = [];
        $siteAmounts = [];

        foreach ($amounts as $code => $amount) {
            $categoryAmounts[(int) $categories[$code]] = $amount;
        }

        foreach ($allocations as $code => $amount) {
            $siteAmounts[(int) $sites[$code]] = $amount;
        }

        $this->budgets->saveDraft($revision, $categoryAmounts, $siteAmounts);

        $dates = ['created_at' => "{$proposedOn} 09:00:00", 'updated_at' => "{$proposedOn} 09:00:00"];

        if ($submit) {
            $this->budgets->submit($revision, $reason);
            $dates['submitted_at'] = "{$proposedOn} 10:00:00";
        }

        if ($decidedOn !== null) {
            $rejectedWith === null
                ? $this->budgets->approve($revision, $this->person($director), null)
                : $this->budgets->reject($revision, $this->person($director), $rejectedWith);
            $dates['decided_at'] = "{$decidedOn} 11:00:00";
            $dates['updated_at'] = "{$decidedOn} 11:00:00";
        }

        // A decided revision refuses Eloquent updates, so the sample dates are set directly.
        DB::table('budget_revisions')->where('id', $revision->id)->update($dates);
    }

    private function person(string $email): User
    {
        return User::query()->where('email', $email)->firstOrFail();
    }
}
