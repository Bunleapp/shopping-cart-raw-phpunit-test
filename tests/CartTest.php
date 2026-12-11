<?php

declare(strict_types=1);

use App\Cart;
use App\DiscountPolicy;
use App\Product;

// Small helpers that build fresh objects for every test (like a "setUp").
$tshirt = fn () => new Product('TSHIRT', 'T-Shirt', 35_000);
$mug    = fn () => new Product('MUG', 'Coffee Mug', 19_900);

test('Cart', 'new cart is empty', function () {
    $cart = new Cart();

    assertTrue($cart->isEmpty());
    assertSame(0, $cart->itemCount());
    assertSame(0, $cart->subtotal());
});

test('Cart', 'adding a product increases item count', function () use ($tshirt) {
    // Arrange
    $cart = new Cart();

    // Act
    $cart->add($tshirt(), 2);

    // Assert
    assertFalse($cart->isEmpty());
    assertSame(2, $cart->itemCount());
    assertSame(2, $cart->quantityOf('TSHIRT'));
});

test('Cart', 'adding same product twice merges quantity', function () use ($mug) {
    $cart = new Cart();
    $cart->add($mug());
    $cart->add($mug(), 3);

    assertSame(4, $cart->quantityOf('MUG'));
});

test('Cart', 'removing a product', function () use ($tshirt, $mug) {
    $cart = new Cart();
    $cart->add($tshirt());
    $cart->add($mug());

    $cart->remove('TSHIRT');

    assertSame(0, $cart->quantityOf('TSHIRT'));
    assertSame(1, $cart->itemCount());
});

test('Cart', 'quantity must be positive', function () use ($mug) {
    assertThrows(InvalidArgumentException::class, fn () => (new Cart())->add($mug(), 0));
});

test('Cart', 'subtotal sums price times quantity', function () use ($tshirt, $mug) {
    $cart = new Cart();
    $cart->add($tshirt(), 2); // 70,000
    $cart->add($mug());       // 19,900

    assertSame(89_900, $cart->subtotal());
});

test('Cart', 'grand total applies discount then VAT', function () use ($tshirt, $mug) {
    // Arrange
    $cart = new Cart();
    $cart->add($tshirt(), 2);
    $cart->add($mug());

    // Act
    $cart->applyDiscount('SAVE10');

    // Assert
    assertSame(80_910, $cart->totalAfterDiscount()); // 89,900 - 10%
    assertSame(5_664, $cart->vat());                 // 7% of 80,910
    assertSame(86_574, $cart->grandTotal());
});

test('Cart', 'invalid discount code is rejected immediately', function () {
    assertThrows(InvalidArgumentException::class, fn () => (new Cart())->applyDiscount('NOT-A-CODE'));
});

test('Cart', 'uses the discount policy (hand-written fake)', function () use ($tshirt) {
    // No mocking library: write the fake class ourselves.
    $fake = new class implements DiscountPolicy {
        public function apply(int $subtotal, ?string $code): int
        {
            return 1_000;
        }
    };

    $cart = new Cart($fake, vatRate: 0.0);
    $cart->add($tshirt());

    assertSame(1_000, $cart->grandTotal());
});
