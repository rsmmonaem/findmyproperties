<?php

namespace App\Modules\Commissions\Services;

use App\Models\CommissionAgreement;

class CommissionCalculationService
{
    /**
     * Calculate commission amount from an agreement or explicit override configuration.
     * Supports percentage, fixed, and tiered agreements deterministically.
     *
     * @return array{amount: float, type: string, rate_or_amount: float, formula_summary: string}
     */
    public function calculate(
        int $transactionAmount,
        ?CommissionAgreement $agreement = null,
        string $fallbackType = 'percentage',
        float $fallbackRateOrAmount = 1.00
    ): array {
        $type = $agreement?->agreement_type ?? $fallbackType;
        $rateOrAmount = $agreement ? (float) $agreement->rate_or_amount : $fallbackRateOrAmount;

        if ($type === 'fixed') {
            $amount = round(max(0.0, $rateOrAmount), 2);

            return [
                'amount' => $amount,
                'type' => 'fixed',
                'rate_or_amount' => $rateOrAmount,
                'formula_summary' => sprintf('Fixed fee ৳%s', number_format($amount, 2)),
            ];
        }

        if ($type === 'tiered') {
            // Base rate up to ৳3 Cr, +0.25% performance kicker for deals >= ৳3 Cr.
            $effectiveRate = $transactionAmount >= 30000000 ? ($rateOrAmount + 0.25) : $rateOrAmount;
            $amount = round($transactionAmount * ($effectiveRate / 100), 2);

            return [
                'amount' => $amount,
                'type' => 'tiered',
                'rate_or_amount' => $effectiveRate,
                'formula_summary' => sprintf('Tiered %.2f%% on ৳%s', $effectiveRate, number_format($transactionAmount)),
            ];
        }

        // Percentage default
        $amount = round($transactionAmount * ($rateOrAmount / 100), 2);

        return [
            'amount' => $amount,
            'type' => 'percentage',
            'rate_or_amount' => $rateOrAmount,
            'formula_summary' => sprintf('%.2f%% of ৳%s', $rateOrAmount, number_format($transactionAmount)),
        ];
    }
}
