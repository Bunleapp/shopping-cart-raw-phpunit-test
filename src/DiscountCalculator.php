<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;

/**
 * Applies discount codes to a subtotal.
 *
 *  - SAVE10   : 10% off
 *  - FLAT100  : 100.00 off (10000 in minor units), never below zero
 *  - VIP20    : 20% off, only for subtotals of 1,000.00 or more
 */
final class DiscountCalculator implements DiscountPolicy
{
    public function apply(int $subtotal, ?string $code): int
    {
        if ($subtotal < 0) {
            throw new InvalidArgumentException('Subtotal must not be negative.');
        }

        if ($code === null || $code === '') {
            return $subtotal;
        }

        return match (strtoupper($code)) {
            'SAVE10'  => (int) round($subtotal * 0.90),
            'FLAT100' => max(0, $subtotal - 10_000),
            'VIP20'   => $subtotal >= 100_000 ? (int) round($subtotal * 0.80) : $subtotal,
            default   => throw new InvalidArgumentException("Unknown discount code: {$code}"),
        };
    }
}
