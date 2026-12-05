<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The in-app design reference (the Foundations board, built from the real
 * components). Local environment only; the figures are the HANDOFF sample
 * data and pass through the same server-side formatting as real records.
 */
class DesignSystemController extends Controller
{
    public function __invoke(): Response
    {
        $amount = fn (string $value): array => Money::of($value)->toDisplay();

        return Inertia::render('design/Foundations', [
            'figures' => [
                ['label' => 'Revised budget', 'value' => $amount('4200000000'), 'note' => 'REV-0012-02 · approved 28 Nov'],
                ['label' => 'Actual', 'value' => $amount('2646000000'), 'note' => '63.0% · accepted costs only'],
                ['label' => 'Committed', 'value' => $amount('412500000'), 'note' => '9.8% · approved, not yet cost'],
                ['label' => 'Remaining', 'value' => $amount('1141500000'), 'note' => '27.2% of budget'],
            ],
            'categories' => [
                ['ref' => 'CAT-02', 'name' => 'Steel & reinforcement', 'budget' => $amount('820000000'), 'actual' => $amount('641300000'), 'committed' => $amount('96500000'), 'remaining' => $amount('82200000'), 'health' => 'near'],
                ['ref' => 'CAT-03', 'name' => 'Labour', 'budget' => $amount('760000000'), 'actual' => $amount('498600000'), 'committed' => $amount('0'), 'remaining' => $amount('261400000'), 'health' => 'within'],
                ['ref' => 'CAT-11', 'name' => 'Example overrun row', 'budget' => $amount('40000000'), 'actual' => $amount('43100000'), 'committed' => $amount('0'), 'remaining' => $amount('-3100000'), 'health' => 'over'],
            ],
            'categoryTotal' => [
                'budget' => $amount('1620000000'), 'actual' => $amount('1183000000'), 'committed' => $amount('96500000'), 'remaining' => $amount('340500000'),
            ],
            'advance' => [
                'lines' => [
                    ['label' => 'Issued', 'value' => $amount('1000000')],
                    ['label' => 'less Accepted expenses', 'value' => $amount('-800000')],
                    ['label' => 'less Cash returned', 'value' => $amount('0')],
                ],
                'result' => ['label' => 'Outstanding', 'value' => $amount('200000')],
            ],
            'change' => Money::of('65000000')->formatChange(),
        ]);
    }
}
