<?php
declare(strict_types=1);

function allocate_discount(array $subtotals, float $discount): array
{
    $subtotal = array_sum($subtotals);
    if ($subtotal <= 0 || $discount <= 0) return array_fill(0, count($subtotals), 0.0);
    $discount = min($discount, $subtotal);
    $allocated = 0.0;
    $result = [];
    $last = count($subtotals) - 1;
    foreach ($subtotals as $index => $line) {
        $part = $index === $last ? round($discount - $allocated, 2) : round($discount * ((float)$line / $subtotal), 2);
        $result[] = $part;
        $allocated += $part;
    }
    return $result;
}

function net_refund_amount(float $itemNet, float $soldQuantity, float $returnQuantity): float
{
    if ($soldQuantity <= 0 || $returnQuantity <= 0 || $returnQuantity > $soldQuantity) throw new InvalidArgumentException('Cantidad de devolución inválida.');
    return round($itemNet / $soldQuantity * $returnQuantity, 2);
}
