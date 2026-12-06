<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Exact decimal money arithmetic.
 *
 * Binary floating point cannot represent most decimal amounts exactly, and the
 * residue accumulates across lines until a total is off by a shilling. Every
 * calculation here is done with BCMath on decimal strings, with one rounding
 * policy (half away from zero) applied once, at the point of storage.
 *
 * Floats are refused outright (D1): an amount arrives as a decimal string from
 * a `decimal:2` cast or a request, or as an integer.
 *
 * Immutable: every operation returns a new instance.
 */
final class Money
{
    /**
     * The scale amounts are stored at: money columns are DECIMAL(18,2) (D1).
     */
    public const STORAGE_SCALE = 2;

    /**
     * Wider than any currency, so intermediate products keep their precision
     * until the single, deliberate rounding at the end.
     */
    private const WORKING_SCALE = 12;

    /**
     * @param  numeric-string  $amount
     */
    private function __construct(private readonly string $amount) {}

    public static function of(self|string|int $amount): self
    {
        if ($amount instanceof self) {
            return $amount;
        }

        return new self(self::normalise($amount));
    }

    public static function zero(): self
    {
        return new self(self::normalise(0));
    }

    /**
     * @param  iterable<self|string|int>  $amounts
     */
    public static function sum(iterable $amounts): self
    {
        $total = self::zero();

        foreach ($amounts as $amount) {
            $total = $total->plus($amount);
        }

        return $total;
    }

    public function plus(self|string|int $other): self
    {
        return new self(bcadd($this->amount, self::of($other)->amount, self::WORKING_SCALE));
    }

    public function minus(self|string|int $other): self
    {
        return new self(bcsub($this->amount, self::of($other)->amount, self::WORKING_SCALE));
    }

    public function times(self|string|int $factor): self
    {
        return new self(bcmul($this->amount, self::of($factor)->amount, self::WORKING_SCALE));
    }

    public function dividedBy(self|string|int $divisor): self
    {
        $divisorAmount = self::of($divisor)->amount;

        if (bccomp($divisorAmount, '0', self::WORKING_SCALE) === 0) {
            throw new InvalidArgumentException('Cannot divide money by zero.');
        }

        return new self(bcdiv($this->amount, $divisorAmount, self::WORKING_SCALE));
    }

    /**
     * The larger of this amount and a floor.
     */
    public function atLeast(self|string|int $floor): self
    {
        $floor = self::of($floor);

        return $this->isLessThan($floor) ? $floor : $this;
    }

    /**
     * The smaller of this amount and a ceiling.
     */
    public function atMost(self|string|int $ceiling): self
    {
        $ceiling = self::of($ceiling);

        return $this->isGreaterThan($ceiling) ? $ceiling : $this;
    }

    /**
     * Round half away from zero to the given number of decimal places.
     */
    public function round(int $scale = self::STORAGE_SCALE): self
    {
        if ($scale < 0) {
            throw new InvalidArgumentException('Rounding scale cannot be negative.');
        }

        // Half of one unit at the target scale, e.g. 0.005 for 2 places.
        $nudge = bcdiv('5', bcpow('10', (string) ($scale + 1)), $scale + 1);

        $shifted = $this->isNegative()
            ? bcsub($this->amount, $nudge, $scale + 1)
            : bcadd($this->amount, $nudge, $scale + 1);

        // bcadd at the target scale truncates toward zero; the nudge above has
        // already carried the half, so the net effect is half away from zero.
        return new self(bcadd($shifted, '0', $scale));
    }

    public function isNegative(): bool
    {
        return bccomp($this->amount, '0', self::WORKING_SCALE) < 0;
    }

    public function isZero(): bool
    {
        return bccomp($this->amount, '0', self::WORKING_SCALE) === 0;
    }

    public function isPositive(): bool
    {
        return bccomp($this->amount, '0', self::WORKING_SCALE) > 0;
    }

    public function equals(self|string|int $other): bool
    {
        return bccomp($this->amount, self::of($other)->amount, self::WORKING_SCALE) === 0;
    }

    public function isGreaterThan(self|string|int $other): bool
    {
        return bccomp($this->amount, self::of($other)->amount, self::WORKING_SCALE) > 0;
    }

    public function isLessThan(self|string|int $other): bool
    {
        return bccomp($this->amount, self::of($other)->amount, self::WORKING_SCALE) < 0;
    }

    /**
     * The amount as a decimal string rounded to $scale: the form a DECIMAL
     * column stores without a float ever intervening.
     *
     * @return numeric-string
     */
    public function toDecimal(int $scale = self::STORAGE_SCALE): string
    {
        return $this->round($scale)->amount;
    }

    /**
     * The amount as shown in tables (Foundations · Numbers): thousands
     * separators, no decimals for whole shillings, negatives in brackets.
     *
     *     3450000.00 => "3,450,000"     -40500000.00 => "(40,500,000)"
     *
     * Cents are shown when present, because a figure is a fact and rounding it
     * away for display would state a different one. The company chooses
     * (MoneyDisplay) whether whole amounts also show ".00", and whether
     * negatives take brackets or a minus sign.
     */
    public function format(): string
    {
        return $this->signed($this->groupedMagnitude(), '');
    }

    /**
     * A change or variance, with an explicit sign: "+65,000,000",
     * "(65,000,000)", or "0".
     */
    public function formatChange(): string
    {
        $rounded = $this->round();

        if ($rounded->isZero()) {
            return '0';
        }

        return $this->signed($this->groupedMagnitude(), '+');
    }

    /**
     * The shape every amount takes in an Inertia prop, read by the Money
     * component: the stored decimal, its display form, and its sign.
     *
     * @return array{amount: string, formatted: string, negative: bool}
     */
    public function toDisplay(): array
    {
        return [
            'amount' => $this->toDecimal(),
            'formatted' => $this->format(),
            'negative' => $this->round()->isNegative(),
        ];
    }

    /**
     * A change in the Inertia prop shape, formatted with its sign
     * (formatChange): "+65,000,000", "(65,000,000)" or "0".
     *
     * @return array{amount: string, formatted: string, negative: bool}
     */
    public function toChangeDisplay(): array
    {
        return [...$this->toDisplay(), 'formatted' => $this->formatChange()];
    }

    /**
     * The amount as typed into an AmountInput: the stored decimal without
     * trailing zeros, "290000000" or "1250.5".
     */
    public function toInput(): string
    {
        return rtrim(rtrim($this->toDecimal(), '0'), '.');
    }

    public function __toString(): string
    {
        return $this->toDecimal();
    }

    /**
     * The rounded magnitude with thousands separators, cents only if non-zero.
     */
    private function groupedMagnitude(): string
    {
        $decimal = ltrim($this->toDecimal(), '-');
        [$whole, $cents] = explode('.', $decimal);

        $grouped = ltrim(strrev(chunk_split(strrev($whole), 3, ',')), ',');

        return $cents === '00' && ! MoneyDisplay::current()->decimals ? $grouped : "{$grouped}.{$cents}";
    }

    /**
     * A grouped magnitude with its sign, in the company's style for
     * negatives: "(40,500,000)" or "-40,500,000".
     */
    private function signed(string $magnitude, string $positivePrefix): string
    {
        if (! $this->round()->isNegative()) {
            return $positivePrefix.$magnitude;
        }

        return MoneyDisplay::current()->brackets ? "({$magnitude})" : "-{$magnitude}";
    }

    /**
     * @return numeric-string
     */
    private static function normalise(string|int $amount): string
    {
        $amount = trim((string) $amount);

        if (! is_numeric($amount) || str_contains(strtolower($amount), 'e')) {
            throw new InvalidArgumentException("Not a numeric money amount: {$amount}");
        }

        return bcadd($amount, '0', self::WORKING_SCALE);
    }
}
