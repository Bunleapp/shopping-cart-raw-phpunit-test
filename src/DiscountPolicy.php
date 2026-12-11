<?php

declare(strict_types=1);

namespace App;

/**
 * Anything that can turn a subtotal + code into a discounted total.
 * Cart depends on this interface (not the concrete class), which makes it
 * easy to swap in a test double in unit tests.
 */
interface DiscountPolicy
{
    public function apply(int $subtotal, ?string $code): int;
}
