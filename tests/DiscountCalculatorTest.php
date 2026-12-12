<?php

declare(strict_types=1);

use App\DiscountCalculator;

// Many inputs, one test body: a plain foreach loop.
// Each row: [subtotal, code, expected total]
$cases = [
    'no code'                       => [50_000, null, 50_000],
    'empty code'                    => [50_000, '', 50_000],
    'SAVE10 takes 10% off'          => [50_000, 'SAVE10', 45_000],
    'codes are case-insensitive'    => [50_000, 'save10', 45_000],
    'FLAT100 takes 100.00 off'      => [50_000, 'FLAT100', 40_000],
    'FLAT100 never goes below zero' => [5_000, 'FLAT100', 0],
    'VIP20 at threshold'            => [100_000, 'VIP20', 80_000],
    'VIP20 below threshold'         => [99_999, 'VIP20', 99_999],
];

// Test 1

foreach ($cases as $label => [$subtotal, $code, $expected]) {
    test('DiscountCalculator', "applies discount: $label", function () use ($subtotal, $code, $expected) {
        assertSame($expected, (new DiscountCalculator())->apply($subtotal, $code));
    });
}

// Test 2
test('DiscountCalculator', 'unknown code throws exception', function () {
    assertThrows(
        InvalidArgumentException::class,
        fn() => (new DiscountCalculator())->apply(10_000, 'FREE'),
        'Unknown discount code: FREE'
    );
});

// Test 3

test('DiscountCalculator', 'negative subtotal throws exception', function () {
    assertThrows(InvalidArgumentException::class, fn() => (new DiscountCalculator())->apply(-1, null));
});
