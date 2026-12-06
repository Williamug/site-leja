<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\UgandaPhone;
use Database\Factories\SupplierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;
use Williamug\Audited\Traits\Auditable;

/**
 * A supplier or payee (PRD §5.9). Switched off, never deleted, so the
 * payments and expenses that name it keep their reference.
 *
 * Payment details (bank and mobile money) are encrypted at rest, left out of
 * the field-by-field audit log, and shown only to holders of
 * suppliers.view-bank-details.
 *
 * @property int $id
 * @property int $company_id
 * @property string $reference
 * @property string $name
 * @property string|null $category
 * @property string|null $contact_person
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $tin
 * @property string|null $payment_terms
 * @property array{bank_name?: string|null, account_name?: string|null, account_number?: string|null, mobile_money_number?: string|null}|null $payment_details
 * @property bool $is_active
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'category', 'contact_person', 'phone', 'email', 'address', 'tin',
    'payment_terms', 'payment_details', 'is_active',
])]
class Supplier extends Model
{
    /** @use HasFactory<SupplierFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected string $auditModule = 'Suppliers';

    /**
     * Never written to the audit log: the log is readable by auditors, who
     * may not see bank details. A change to them is still recorded, by name.
     *
     * @var array<int, string>
     */
    public array $auditExclude = ['payment_details'];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    protected static function booted(): void
    {
        static::deleting(function (Supplier $supplier): void {
            throw new LogicException('Suppliers are switched off, never deleted: past payments refer to them.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payment_details' => 'encrypted:array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<SupplierInvoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class);
    }

    /**
     * @return HasMany<SupplierCreditNote, $this>
     */
    public function creditNotes(): HasMany
    {
        return $this->hasMany(SupplierCreditNote::class);
    }

    /**
     * @param  Builder<Supplier>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Suppliers whose name, reference, TIN or contact person matches.
     *
     * @param  Builder<Supplier>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', "%{$term}%")
            ->orWhere('reference', 'like', "%{$term}%")
            ->orWhere('tin', 'like', "%{$term}%")
            ->orWhere('contact_person', 'like', "%{$term}%"));
    }

    public function formattedPhone(): ?string
    {
        return UgandaPhone::format($this->phone);
    }

    /**
     * Bank and mobile money details with account numbers cut to their last
     * four digits: "Stanbic Bank · ••••4471".
     *
     * @return array<int, string>
     */
    public function maskedPaymentDetails(): array
    {
        $details = $this->payment_details ?? [];
        $masked = [];

        if (! empty($details['bank_name']) || ! empty($details['account_number'])) {
            $masked[] = trim(($details['bank_name'] ?? 'Bank').' · '.self::mask($details['account_number'] ?? null), ' ·');
        }

        if (! empty($details['mobile_money_number'])) {
            $masked[] = 'Mobile money · '.self::mask($details['mobile_money_number']);
        }

        return $masked;
    }

    public function auditLabel(): string
    {
        return "Supplier {$this->reference} {$this->name}";
    }

    private static function mask(?string $number): string
    {
        if ($number === null || $number === '') {
            return '';
        }

        return '••••'.substr(preg_replace('/\s/', '', $number), -4);
    }
}
