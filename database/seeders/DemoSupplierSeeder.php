<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Scopes\CompanyContext;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Suppliers\SupplierInvoiceService;
use App\Services\Suppliers\SupplierService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The design's 14 suppliers (Suppliers, SupplierProfile), each with full
 * contact, TIN, terms and bank or mobile money details, plus one switched-off
 * supplier and two for the second company. Added through SupplierService, so
 * each gets its SUP reference, then dated to the "supplier since" shown.
 *
 * Runs after DemoCompanySeeder.
 */
class DemoSupplierSeeder extends Seeder
{
    /**
     * @var array<string, array<int, array<string, mixed>>>
     */
    private const SUPPLIERS = [
        DemoCompanySeeder::MAIN_COMPANY => [
            ['name' => 'Nile Valley Cement Distributors', 'category' => 'Cement', 'contact_person' => 'Ronald Ochieng', 'phone' => '0772418230', 'email' => 'accounts@nilevalleycement.example', 'tin' => '1012345231', 'address' => 'Plot 112, Jinja Road, Kampala', 'payment_terms' => '30 days', 'since' => '2023-11-14', 'bank' => ['Centenary Bank', '3100045672318']],
            ['name' => 'Lubega Steel & Hardware Ltd', 'category' => 'Steel & hardware', 'contact_person' => 'Hassan Lubega', 'phone' => '0701552918', 'email' => 'accounts@lubegasteel.example', 'tin' => '1012345774', 'address' => 'Kisenyi, Kampala', 'payment_terms' => '60 days · consumables cash on delivery', 'since' => '2024-03-04', 'bank' => ['Stanbic Bank', '9030012344471']],
            ['name' => 'Eastern Glass & Aluminium Ltd', 'category' => 'Curtain wall & glazing', 'contact_person' => 'Priya Mehta', 'phone' => '0752300410', 'email' => 'sales@easternglass.example', 'tin' => '1012345019', 'address' => 'Plot 7, 6th Street, Industrial Area, Kampala', 'payment_terms' => '50% deposit, balance on installation', 'since' => '2026-09-21', 'bank' => ['Bank of Baroda Uganda', '95020200004418']],
            ['name' => 'Kampala Plant Hire Ltd', 'category' => 'Equipment hire', 'contact_person' => 'Brian Kaweesa', 'phone' => '0776903115', 'email' => 'hire@kampalaplant.example', 'tin' => '1012345562', 'address' => 'Namanve Industrial Park, Mukono', 'payment_terms' => 'Monthly in arrears', 'since' => '2024-07-01', 'bank' => ['Absa Bank Uganda', '6004512790']],
            ['name' => 'Namanve Aggregates & Sand', 'category' => 'Aggregates & sand', 'contact_person' => 'Florence Nansubuga', 'phone' => '0789114662', 'email' => 'orders@namanveaggregates.example', 'tin' => '1012345840', 'address' => 'Namanve, Mukono', 'payment_terms' => '14 days', 'since' => '2025-01-20', 'bank' => ['dfcu Bank', '01523600218'], 'mobile_money' => '0789114662'],
            ['name' => 'Gulu Builders Mart', 'category' => 'Mixed materials', 'contact_person' => 'Geoffrey Ojok', 'phone' => '0772650041', 'email' => 'gulubuildersmart@example.com', 'tin' => '1012345305', 'address' => 'Plot 3, Awich Road, Gulu City', 'payment_terms' => '30 days', 'since' => '2026-01-30', 'bank' => ['Centenary Bank', '3100078812054'], 'mobile_money' => '0772650041'],
            ['name' => 'Rwenzori Timber Works', 'category' => 'Timber & formwork', 'contact_person' => 'Moses Baluku', 'phone' => '0703228974', 'email' => 'rwenzoritimber@example.com', 'tin' => '1012345487', 'address' => 'Rukoki, Kasese', 'payment_terms' => '30 days', 'since' => '2025-05-12', 'bank' => ['Stanbic Bank', '9030017720385'], 'mobile_money' => '0703228974'],
            ['name' => 'Mbarara Electrical Supplies', 'category' => 'Electrical', 'contact_person' => 'Charles Atwine', 'phone' => '0782441509', 'email' => 'sales@mbararaelectrical.example', 'tin' => '1012345116', 'address' => 'High Street, Mbarara City', 'payment_terms' => '30 days', 'since' => '2025-10-02', 'bank' => ['Equity Bank Uganda', '1002200345671']],
            ['name' => 'Tororo Cement Depot (Mukono)', 'category' => 'Cement', 'contact_person' => 'Sylvia Nakimuli', 'phone' => '0779338120', 'email' => 'mukono@tororocementdepot.example', 'tin' => '1012345602', 'address' => 'Mukono Town', 'payment_terms' => '30 days', 'since' => '2025-03-18', 'bank' => ['Housing Finance Bank', '1100093402'], 'mobile_money' => '0779338120'],
            ['name' => 'Kibuye Paints & Finishes', 'category' => 'Paints & finishes', 'contact_person' => 'Ibrahim Ssali', 'phone' => '0700615247', 'email' => 'kibuyepaints@example.com', 'tin' => '1012345938', 'address' => 'Kibuye Roundabout, Kampala', 'payment_terms' => '30 days', 'since' => '2025-08-05', 'bank' => ['Stanbic Bank', '9030020118843']],
            ['name' => 'Crested Plumbing Supplies', 'category' => 'Plumbing', 'contact_person' => 'Annet Kyomuhendo', 'phone' => '0751882094', 'email' => 'orders@crestedplumbing.example', 'tin' => '1012345271', 'address' => 'Nakivubo Road, Kampala', 'payment_terms' => '30 days', 'since' => '2024-11-11', 'bank' => ['Absa Bank Uganda', '6004588213']],
            ['name' => 'Ssese Transport Services', 'category' => 'Transport', 'contact_person' => 'Patrick Mukasa', 'phone' => '0772093357', 'email' => 'ssesetransport@example.com', 'tin' => '1012345659', 'address' => 'Natete, Kampala', 'payment_terms' => 'Per trip, 21 days', 'since' => '2024-05-27', 'mobile_money' => '0772093357'],
            ['name' => 'Wakiso Fuel Station (Kira)', 'category' => 'Fuel', 'contact_person' => 'Daniel Ouma', 'phone' => '0784227310', 'email' => 'kira@wakisofuel.example', 'tin' => '1012345394', 'address' => 'Kira Road, Wakiso', 'payment_terms' => '30 days', 'since' => '2026-02-16', 'bank' => ['Centenary Bank', '3100091277460']],
            ['name' => 'Pearl Safety & PPE Ltd', 'category' => 'Safety equipment', 'contact_person' => 'Esther Nalubega', 'phone' => '0705449861', 'email' => 'sales@pearlsafety.example', 'tin' => '1012345823', 'address' => 'Ntinda, Kampala', 'payment_terms' => '14 days', 'since' => '2025-06-30', 'bank' => ['dfcu Bank', '01523677905']],
            ['name' => 'Kasese Quarry Products', 'category' => 'Aggregates & sand', 'contact_person' => 'Stephen Bwambale', 'phone' => '0774019283', 'email' => 'kasesequarry@example.com', 'tin' => '1012345147', 'address' => 'Kasese', 'payment_terms' => 'Cash on delivery', 'since' => '2024-02-15', 'mobile_money' => '0774019283', 'active' => false],
        ],
        DemoCompanySeeder::SECOND_COMPANY => [
            ['name' => 'Masaka Hardware Centre', 'category' => 'Mixed materials', 'contact_person' => 'Joseph Ssenyonga', 'phone' => '0772900114', 'email' => 'masakahardware@example.com', 'tin' => '1012346011', 'address' => 'Edward Avenue, Masaka City', 'payment_terms' => '30 days', 'since' => '2026-05-28', 'bank' => ['Centenary Bank', '3100055501928']],
            ['name' => 'Lakeside Sand & Stone', 'category' => 'Aggregates & sand', 'contact_person' => 'Rose Nambooze', 'phone' => '0752117903', 'email' => 'lakesidesand@example.com', 'tin' => '1012346208', 'address' => 'Nyendo, Masaka City', 'payment_terms' => 'Cash on delivery', 'since' => '2026-06-04', 'mobile_money' => '0752117903'],
        ],
    ];

    /**
     * Open invoices and credit notes, dated relative to today so overdue and
     * due-soon figures stay as designed whenever the seeder runs: 14
     * suppliers owed 527,300,000, of which 28,990,000 is overdue on three
     * invoices and 74,450,000 falls due in the next 14 days. Lubega's
     * matches its profile: 107,540,000 owed, 6,290,000 overdue.
     *
     * Each row: [invoice number, description, project, category, days ago
     * invoiced, days until due (negative = overdue), amount]. Paid invoices
     * arrive with the Payments module.
     *
     * @var array<string, array<int, array{0: string, 1: string, 2: string, 3: string, 4: int, 5: int, 6: string}>>
     */
    private const INVOICES = [
        'Nile Valley Cement Distributors' => [
            ['NVC-8812', 'Cement CEM II 42.5N, 720 bags', 'KIRA', 'MAT', 52, -22, '18600000'],
            ['NVC-8890', 'Cement CEM II 42.5N, 1,550 bags', 'MUKONO', 'MAT', 14, 16, '40000000'],
            ['NVC-8934', 'Cement CEM II 42.5N, 1,230 bags', 'KIRA', 'MAT', 11, 19, '31800000'],
            ['NVC-8961', 'Cement CEM I 52.5N, 1,400 bags', 'MUKONO', 'MAT', 2, 28, '38000000'],
        ],
        'Lubega Steel & Hardware Ltd' => [
            ['INV-LS-2340', 'Y16 bars, 240 lengths', 'MUKONO', 'STL', 45, 15, '36450000'],
            ['INV-LS-2402', 'Binding wire & cutting discs', 'KIRA', 'STL', 16, -16, '6290000'],
            ['INV-LS-2431', 'Y12 bars, 362 lengths', 'KIRA', 'STL', 8, 52, '43440000'],
            ['INV-LS-2440', 'Y16 bars, 150 lengths', 'MUKONO', 'STL', 2, 58, '22800000'],
        ],
        'Eastern Glass & Aluminium Ltd' => [
            ['EGA-0417', 'Curtain wall and glazing, 50% deposit', 'KIRA', 'SUB', 9, 51, '86000000'],
        ],
        'Kampala Plant Hire Ltd' => [
            ['KPH-3290', 'Vibratory roller hire, October', 'MUKONO', 'EQP', 20, 10, '9600000'],
            ['KPH-3305', 'Excavator and roller hire, November', 'MUKONO', 'EQP', 6, 9, '21200000'],
            ['KPH-3312', 'Motor grader hire, 1–30 November', 'MUKONO', 'EQP', 1, 29, '40000000'],
        ],
        'Namanve Aggregates & Sand' => [
            ['NAS-1141', 'Aggregate 3/4", 64 trucks', 'MUKONO', 'MAT', 3, 11, '47800000'],
        ],
        'Gulu Builders Mart' => [
            ['GBM-0560', 'Hoop iron and nails', 'KIRA', 'MAT', 52, -22, '4100000'],
            ['GBM-0602', 'Iron sheets, 28 gauge, 600 sheets', 'KIRA', 'MAT', 4, 26, '27500000'],
        ],
        'Rwenzori Timber Works' => [
            ['RTW-0778', 'Formwork timber 4x2, 900 pieces', 'KIRA', 'MAT', 6, 24, '22950000'],
        ],
        'Mbarara Electrical Supplies' => [
            ['MES-3341', 'Cable and conduit, Block B first fix', 'KIRA', 'SUB', 11, 19, '18750000'],
        ],
        'Pearl Safety & PPE Ltd' => [
            ['PSP-2209', 'Helmets, boots and reflector vests', 'MUKONO', 'ADM', 5, 9, '5450000'],
        ],
        'Tororo Cement Depot (Mukono)' => [
            ['TCD-0931', 'Cement CEM II 42.5N, 190 bags', 'MUKONO', 'MAT', 3, 27, '4800000'],
        ],
        'Kibuye Paints & Finishes' => [
            ['KPF-1180', 'Primer and undercoat, show flat', 'KIRA', 'MAT', 8, 22, '3960000'],
        ],
        'Crested Plumbing Supplies' => [
            ['CPS-5521', 'uPVC pipes and fittings, first fix', 'KIRA', 'SUB', 12, 18, '4350000'],
        ],
        'Ssese Transport Services' => [
            ['SST-0412', 'Steel delivery, Kisenyi to Mukono, 3 trips', 'MUKONO', 'TRN', 4, 17, '2100000'],
        ],
        'Wakiso Fuel Station (Kira)' => [
            ['WFS-2611', 'Diesel for site generator, November', 'KIRA', 'FUL', 6, 24, '2400000'],
        ],
        'Masaka Hardware Centre' => [
            ['MHC-0208', 'Cement and iron sheets, stall block A', 'MASAKA', 'MAT', 10, 20, '9800000'],
        ],
    ];

    /**
     * Each row: [supplier, credit note number, invoice number, reason, days
     * ago, amount]. Kampala Plant Hire's October invoice was billed twice and
     * credited in full, so it shows as settled on the Invoices tab.
     *
     * @var array<int, array{0: string, 1: string, 2: string, 3: string, 4: int, 5: string}>
     */
    private const CREDIT_NOTES = [
        ['Lubega Steel & Hardware Ltd', 'CN-LS-118', 'INV-LS-2431', '12 damaged lengths', 4, '1440000'],
        ['Kampala Plant Hire Ltd', 'CN-KPH-041', 'KPH-3290', 'Roller hire billed twice (see KPH-3277)', 18, '9600000'],
    ];

    /**
     * Projects the invoices are charged to, by the start of their name.
     */
    private const PROJECTS = [
        'KIRA' => 'Kira Heights',
        'MUKONO' => 'Mukono',
        'MASAKA' => 'Masaka',
    ];

    public function __construct(private SupplierService $suppliers, private SupplierInvoiceService $invoices) {}

    public function run(): void
    {
        foreach (self::SUPPLIERS as $companyName => $suppliers) {
            $company = Company::query()->where('name', $companyName)->firstOrFail();
            $creator = User::query()->where('company_id', $company->id)->orderBy('id')->firstOrFail();
            $recorder = User::query()->where('company_id', $company->id)->whereRelation('role', 'name', 'Finance Manager')->orderBy('id')->first() ?? $creator;

            CompanyContext::runFor($company->id, function () use ($suppliers, $creator, $recorder): void {
                foreach ($suppliers as $details) {
                    $this->supplier($details, $creator);
                }

                $this->invoices($recorder);
            });
        }
    }

    /**
     * The current company's invoices and credit notes, recorded through
     * SupplierInvoiceService so each writes its audit entry.
     */
    private function invoices(User $recorder): void
    {
        $suppliers = Supplier::query()->pluck('id', 'name');
        $categories = CostCategory::query()->pluck('id', 'code');
        $projects = [];

        foreach (self::PROJECTS as $key => $start) {
            $id = Project::query()->where('name', 'like', "{$start}%")->value('id');

            if ($id !== null) {
                $projects[$key] = $id;
            }
        }

        foreach (self::INVOICES as $supplierName => $rows) {
            $supplier = Supplier::query()->where('name', $supplierName)->first();

            if ($supplier === null) {
                continue;
            }

            foreach ($rows as [$number, $description, $project, $category, $daysAgo, $dueInDays, $amount]) {
                $invoice = $this->invoices->recordInvoice($supplier, [
                    'project_id' => $projects[$project] ?? throw new RuntimeException("No demo project for {$project}."),
                    'cost_category_id' => (int) $categories[$category],
                    'invoice_number' => $number,
                    'description' => $description,
                    'invoice_date' => today()->subDays($daysAgo)->toDateString(),
                    'due_date' => today()->addDays($dueInDays)->toDateString(),
                    'amount' => $amount,
                ], $recorder);

                DB::table('supplier_invoices')->where('id', $invoice->id)->update(['created_at' => today()->subDays($daysAgo)->setTime(10, 0)]);
            }
        }

        foreach (self::CREDIT_NOTES as [$supplierName, $number, $invoiceNumber, $reason, $daysAgo, $amount]) {
            if (! isset($suppliers[$supplierName])) {
                continue;
            }

            $invoice = SupplierInvoice::query()->where('supplier_id', $suppliers[$supplierName])->where('invoice_number', $invoiceNumber)->firstOrFail();

            $credit = $this->invoices->recordCreditNote($invoice, [
                'credit_note_number' => $number,
                'reason' => $reason,
                'credit_date' => today()->subDays($daysAgo)->toDateString(),
                'amount' => $amount,
            ], $recorder);

            DB::table('supplier_credit_notes')->where('id', $credit->id)->update(['created_at' => today()->subDays($daysAgo)->setTime(11, 0)]);
        }
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function supplier(array $details, User $creator): void
    {
        $paymentDetails = array_filter([
            'bank_name' => $details['bank'][0] ?? null,
            'account_name' => isset($details['bank']) ? $details['name'] : null,
            'account_number' => $details['bank'][1] ?? null,
            'mobile_money_number' => isset($details['mobile_money']) ? '+256'.substr($details['mobile_money'], 1) : null,
        ]);

        $supplier = $this->suppliers->create([
            'name' => $details['name'],
            'category' => $details['category'] ?? null,
            'contact_person' => $details['contact_person'] ?? null,
            'phone' => '+256'.substr($details['phone'], 1),
            'email' => $details['email'] ?? null,
            'address' => $details['address'] ?? null,
            'tin' => $details['tin'] ?? null,
            'payment_terms' => $details['payment_terms'] ?? null,
            'payment_details' => $paymentDetails === [] ? null : $paymentDetails,
            'is_active' => $details['active'] ?? true,
        ], $creator);

        DB::table('suppliers')->where('id', $supplier->id)->update([
            'created_at' => "{$details['since']} 09:00:00",
            'updated_at' => "{$details['since']} 09:00:00",
        ]);
    }
}
