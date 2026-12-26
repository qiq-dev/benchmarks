<?php
// Array indexing: sieve of Eratosthenes.
declare(strict_types=1);

$limit = 100000000;
$composite = array_fill(0, $limit + 1, false);
$count = 0;
for ($i = 2; $i <= $limit; $i++) {
    if (!$composite[$i]) {
        $count++;
        for ($j = $i * $i; $j <= $limit; $j += $i) {
            $composite[$j] = true;
        }
    }
}
echo $count, "\n";
