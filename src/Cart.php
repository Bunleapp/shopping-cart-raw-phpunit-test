<?php

declare(strict_types=1);

namespace App;

use InvalidArgumentException;

/**
 * A simple shopping cart.
 */
final class Cart
{
    /** @var array<string, array{product: Product, qty: int}> */
    private array $items = [];

    private ?string $discountCode = null;

    public function __construct(
        private readonly DiscountPolicy $discounts = new DiscountCalculator(),
        private readonly float $vatRate = 0.07, 
    ) {}

    public function add(Product $product, int $qty = 1): void
    {
        if ($qty < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        if (isset($this->items[$product->stock])) {
            $this->items[$product->stock]['qty'] += $qty;
            return;
        }

        $this->items[$product->stock] = ['product' => $product, 'qty' => $qty];
    }

    public function remove(string $stock): void
    {
        unset($this->items[$stock]);
    }

    public function quantityOf(string $stock): int
    {
        return $this->items[$stock]['qty'] ?? 0;
    }

    public function itemCount(): int
    {
        return array_sum(array_column($this->items, 'qty'));
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function applyDiscount(string $code): void
    {
        // Validate the code straight away so a bad code fails early.
        $this->discounts->apply(0, $code);
        $this->discountCode = $code;
    }

    public function subtotal(): int
    {
        $sum = 0;
        foreach ($this->items as $line) {
            $sum += $line['product']->price * $line['qty'];
        }

        return $sum;
    }

    public function totalAfterDiscount(): int
    {
        return $this->discounts->apply($this->subtotal(), $this->discountCode);
    }

    public function vat(): int
    {
        return (int) round($this->totalAfterDiscount() * $this->vatRate);
    }

    public function grandTotal(): int
    {
        return $this->totalAfterDiscount() + $this->vat();
    }
}
