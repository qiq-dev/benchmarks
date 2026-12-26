<?php
// Nested float arrays: naive matrix multiplication.
declare(strict_types=1);

$n = 1000;

function matrix(int $n, float $seed): array {
    $m = [];
    for ($i = 0; $i < $n; $i++) {
        $row = array_fill(0, $n, 0.0);
        for ($j = 0; $j < $n; $j++) {
            $row[$j] = (($i * $n + $j) % 13) * $seed;
        }
        $m[] = $row;
    }
    return $m;
}

$a = matrix($n, 0.5);
$b = matrix($n, 0.25);
$c = matrix($n, 0.0);
for ($i = 0; $i < $n; $i++) {
    $ai = $a[$i];
    $ci = &$c[$i];
    for ($k = 0; $k < $n; $k++) {
        $aik = $ai[$k];
        $bk = $b[$k];
        for ($j = 0; $j < $n; $j++) {
            $ci[$j] += $aik * $bk[$j];
        }
    }
    unset($ci);
}
$trace = 0.0;
for ($i = 0; $i < $n; $i++) {
    $trace += $c[$i][$i];
}
echo sprintf("%.3f", $trace), "\n";
