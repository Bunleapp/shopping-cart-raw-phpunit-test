<?php

declare(strict_types=1);

use App\Product;

test('Product', 'stores sku, name and price', function () {
    $product = new Product('MUG', 'Coffee Mug', 19_900);

    assertSame('MUG', $product->stock);
    assertSame('Coffee Mug', $product->name);
    assertSame(19_900, $product->price);
});

test('Product', 'rejects an empty sku', function () {
    assertThrows(
        InvalidArgumentException::class,
        fn() => new Product('  ', 'Nameless', 100),
        'Stock must not be empty.'
    );
});

test('Product', 'rejects a negative price', function () {
    assertThrows(InvalidArgumentException::class, fn() => new Product('BAD', 'Bad price', -1));
});

test('Product', 'allows a free product (price 0)', function () {
    assertSame(0, (new Product('GIFT', 'Free gift', 0))->price);
});
