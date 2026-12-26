<?php
// foreach over maps with int and string keys.
declare(strict_types=1);

$numbers = [];
$names = [];
for ($i = 0; $i < 200000; $i++) {
    $numbers[$i * 7] = $i;
    $names["name" . $i] = $i % 1000;
}
$sum = 0;
for ($round = 0; $round < 100; $round++) {
    foreach ($numbers as $key => $value) {
        $sum = ($sum + ($key ^ $value)) % 1000000007;
    }
    foreach ($names as $name => $value) {
        $sum = ($sum + strlen($name) * $value) % 1000000007;
    }
}
echo count($numbers), " ", count($names), " ", $sum, "\n";
