<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;

/**
 * A product that can be put in the cart.
 * Prices are stored as integers in the smallest unit (e.g. satang / cents)
 * to avoid floating-point rounding problems.
 */
final class Product
{
    public function __construct(
        public readonly string $stock,
        public readonly string $name,
        public readonly int $price,
    ) {
        if (trim($stock) === '') {
            throw new InvalidArgumentException('Stock must not be empty.');
        }

        if ($price < 0) {
            throw new InvalidArgumentException('Price must not be negative.');
        }
    }
}
