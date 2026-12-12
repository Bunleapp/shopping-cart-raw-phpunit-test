<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/autoload.php';

use App\Cart;
use App\Product;

$money = static fn(int $minor): string => number_format($minor / 100, 2) . ' KHR';

$cart = new Cart();
$cart->add(new Product('TSHIRT', 'T-Shirt', 35_000), 2);   // 350.00 x 2
$cart->add(new Product('MUG', 'Coffee Mug', 19_900));      // 199.00 x 1
$cart->applyDiscount('SAVE10');

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <title>Shopping Cart Demo</title>
</head>

<body style="font-family: system-ui, sans-serif; max-width: 420px; margin: 40px auto;">
    <h1>Shopping Cart</h1>
    <p>Items in cart: <?= $cart->itemCount() ?></p>
    <table style="width:100%">
        <tr>
            <td>Subtotal</td>
            <td style="text-align:right"><?= $money($cart->subtotal()) ?></td>
        </tr>
        <tr>
            <td>After discount (SAVE10)</td>
            <td style="text-align:right"><?= $money($cart->totalAfterDiscount()) ?></td>
        </tr>
        <tr>
            <td>VAT 7%</td>
            <td style="text-align:right"><?= $money($cart->vat()) ?></td>
        </tr>
        <tr>
            <th style="text-align:left">Grand total</th>
            <th style="text-align:right"><?= $money($cart->grandTotal()) ?></th>
        </tr>
    </table>
</body>

</html>