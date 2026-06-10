<?php

namespace App\Support\Money;

use InvalidArgumentException;

class WeightedMoneySplitter
{
    /**
     * @param  array<int, int>  $weights
     * @return array<int, int>
     */
    public function split(int $amountCents, array $weights): array
    {
        if ($amountCents < 0) {
            throw new InvalidArgumentException('Amount must be greater than or equal to zero.');
        }

        if ($weights === []) {
            throw new InvalidArgumentException('At least one weight is required.');
        }

        $totalWeight = array_sum($weights);

        if ($totalWeight <= 0) {
            throw new InvalidArgumentException('Total weight must be greater than zero.');
        }

        $allocations = [];
        $remainders = [];
        $allocatedCents = 0;

        foreach ($weights as $key => $weight) {
            if ($weight <= 0) {
                throw new InvalidArgumentException('Weights must be greater than zero.');
            }

            $weightedAmount = $amountCents * $weight;
            $share = intdiv($weightedAmount, $totalWeight);

            $allocations[$key] = $share;
            $remainders[$key] = $weightedAmount % $totalWeight;
            $allocatedCents += $share;
        }

        $remainingCents = $amountCents - $allocatedCents;

        arsort($remainders, SORT_NUMERIC);

        foreach (array_keys($remainders) as $key) {
            if ($remainingCents === 0) {
                break;
            }

            $allocations[$key]++;
            $remainingCents--;
        }

        ksort($allocations);

        return $allocations;
    }
}
