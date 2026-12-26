<?php
// array_map, array_filter and array_reduce over a million ints.
declare(strict_types=1);

$values = [];
for ($i = 0; $i < 1000000; $i++) {
    $values[] = $i;
}
$checksum = 0;
$kept = 0;
for ($round = 0; $round < 20; $round++) {
    $scaled = array_map(fn(int $v): int => $v * 3 + $round, $values);
    $multiples = array_filter($scaled, fn(int $v): bool => $v % 7 == 0);
    $kept += count($multiples);
    $checksum = ($checksum + array_reduce($multiples, fn(int $sum, int $v): int => ($sum + $v) % 1000000007, 0)) % 1000000007;
}
echo "$kept $checksum\n";
