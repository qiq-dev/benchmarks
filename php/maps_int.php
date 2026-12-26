<?php
// Integer-keyed arrays: inserting, looking up, updating and removing.
declare(strict_types=1);

$counts = [];
$seed = 7;
for ($i = 0; $i < 8000000; $i++) {
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    $key = $seed % 2000000;
    $counts[$key] = ($counts[$key] ?? 0) + 1;
}
$hits = 0;
$sum = 0;
for ($i = 0; $i < 8000000; $i++) {
    if (array_key_exists($i, $counts)) {
        $hits++;
        $sum += $counts[$i];
    }
}
for ($i = 0; $i < 1000000; $i++) {
    unset($counts[$i]);
}
echo "$hits $sum ", count($counts), "\n";
