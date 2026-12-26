<?php
// Integer arithmetic and branches in tight loops.
declare(strict_types=1);

$best = 0;
$bestN = 0;
for ($n = 1; $n < 5000000; $n++) {
    $x = $n;
    $steps = 0;
    while ($x != 1) {
        if ($x % 2 == 0) {
            $x = $x >> 1;
        } else {
            $x = 3 * $x + 1;
        }
        $steps++;
    }
    if ($steps > $best) {
        $best = $steps;
        $bestN = $n;
    }
}
echo "$bestN $best\n";
