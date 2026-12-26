<?php
// json_encode and json_decode of an array of objects, round and round.
// (json_decode makes stdClass objects: PHP can't decode into a class.)
declare(strict_types=1);

final class Order {
    public function __construct(public int $id, public string $customer, public int $quantity, public float $price,
        public bool $paid, public array $tags) {}
}

$orders = [];
for ($i = 0; $i < 2000; $i++) {
    $tags = [];
    if ($i % 3 == 0) {
        $tags[] = "rush";
    }
    if ($i % 5 == 0) {
        $tags[] = "gift";
    }
    $orders[] = new Order($i, "customer" . ($i % 97), $i % 13 + 1, ($i % 100) * 0.25, $i % 2 == 0, $tags);
}
$bytes = 0;
$quantity = 0;
$tagCount = 0;
for ($round = 0; $round < 200; $round++) {
    $text = json_encode($orders);
    $bytes += strlen($text);
    $decoded = json_decode($text);
    foreach ($decoded as $order) {
        $quantity += $order->quantity;
        $tagCount += count($order->tags);
    }
}
echo "$bytes $quantity $tagCount\n";
