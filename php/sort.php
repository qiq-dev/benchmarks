<?php
// Sorting: the built-in sort, and usort with a comparison closure.
declare(strict_types=1);

$seed = 42;
$n = 6000000;
$values = array_fill(0, $n, 0);
for ($i = 0; $i < $n; $i++) {
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    $values[$i] = $seed;
}
$sorted = $values;
sort($sorted);
$bySecondKey = array_slice($values, 0, 2000000);
usort($bySecondKey, fn(int $a, int $b): int => ($a % 1000) - ($b % 1000));
echo $sorted[0], " ", $sorted[intdiv($n, 2)], " ", $sorted[$n - 1], " ", $bySecondKey[0] % 1000, " ", $bySecondKey[1999999] % 1000, "\n";
