<?php

use App\Support\Money;

test('sums decimal amounts without floating point residue', function () {
    expect(Money::sum(['0.10', '0.20'])->toDecimal())->toBe('0.30');
});

test('rounds half away from zero', function (string $amount, string $expected) {
    expect(Money::of($amount)->toDecimal())->toBe($expected);
})->with([
    'positive half up' => ['10.005', '10.01'],
    'positive below half' => ['10.004', '10.00'],
    'negative half away from zero' => ['-10.005', '-10.01'],
    'negative below half' => ['-10.004', '-10.00'],
]);

test('keeps working precision until the final rounding', function () {
    $third = Money::of('1000000')->dividedBy(3);

    expect($third->times(3)->toDecimal())->toBe('1000000.00');
});

test('handles multi-billion shilling budgets exactly', function () {
    $actual = Money::of('2646000000.00');
    $committed = Money::of('412500000.00');

    expect(Money::of('4200000000.00')->minus($actual)->minus($committed)->toDecimal())->toBe('1141500000.00');
});

test('rejects amounts that are not plain decimals', function (string $amount) {
    Money::of($amount);
})->with([
    'text' => ['abc'],
    'scientific notation' => ['1e5'],
    'thousands separator' => ['1,000'],
])->throws(InvalidArgumentException::class);

test('refuses to divide by zero', function () {
    Money::of('100')->dividedBy('0');
})->throws(InvalidArgumentException::class);

test('compares amounts at full precision', function () {
    $amount = Money::of('800000.00');

    expect($amount->equals('800000'))->toBeTrue()
        ->and($amount->isGreaterThan('799999.99'))->toBeTrue()
        ->and($amount->isLessThan('800000.01'))->toBeTrue()
        ->and(Money::of('-1')->isNegative())->toBeTrue()
        ->and(Money::zero()->isZero())->toBeTrue();
});

test('clamps to a floor and a ceiling', function () {
    expect(Money::of('-50')->atLeast(0)->toDecimal())->toBe('0.00')
        ->and(Money::of('1200')->atMost('1000')->toDecimal())->toBe('1000.00');
});

test('formats amounts for tables with brackets for negatives', function (string $amount, string $expected) {
    expect(Money::of($amount)->format())->toBe($expected);
})->with([
    'whole shillings' => ['3450000.00', '3,450,000'],
    'billions' => ['13560000000', '13,560,000,000'],
    'under a thousand' => ['800', '800'],
    'zero' => ['0', '0'],
    'negative' => ['-40500000.00', '(40,500,000)'],
    'cents kept' => ['1234.50', '1,234.50'],
    'rounded to cents first' => ['999.995', '1,000'],
    'negative that rounds to zero' => ['-0.004', '0'],
]);

test('formats changes with an explicit sign', function (string $amount, string $expected) {
    expect(Money::of($amount)->formatChange())->toBe($expected);
})->with([
    'increase' => ['65000000', '+65,000,000'],
    'decrease' => ['-65000000', '(65,000,000)'],
    'no change' => ['0.00', '0'],
]);

test('presents an amount for the frontend', function () {
    expect(Money::of('-40500000')->toDisplay())->toBe([
        'amount' => '-40500000.00',
        'formatted' => '(40,500,000)',
        'negative' => true,
    ]);
});
