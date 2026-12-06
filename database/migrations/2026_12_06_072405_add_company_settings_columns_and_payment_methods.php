<?php

use App\Services\Onboarding\PaymentMethodProvisioningService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Company & financial set-up (design: CompanySettings). How amounts show,
     * and the payment methods a payment can be made by, each with the
     * reference it asks for (a mobile money transaction ID, a cheque number).
     * Existing companies get the default methods, as new ones do.
     */
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->boolean('show_decimals')->default(false)->after('date_format');
            $table->boolean('negative_in_brackets')->default(true)->after('show_decimals');
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('name', 60);
            $table->string('reference_label', 60);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'name']);
            $table->index(['company_id', 'is_active', 'sort_order']);
        });

        $now = now();

        foreach (DB::table('companies')->pluck('id') as $companyId) {
            DB::table('payment_methods')->insert(collect(PaymentMethodProvisioningService::DEFAULTS)
                ->values()
                ->map(fn (array $method, int $index): array => [
                    'company_id' => $companyId,
                    'name' => $method[0],
                    'reference_label' => $method[1],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_methods');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['show_decimals', 'negative_in_brackets']);
        });
    }
};
