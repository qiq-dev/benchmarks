<?php
// sprintf and string interpolation.
declare(strict_types=1);

$total = 0;
$sample = "";
for ($i = 0; $i < 1000000; $i++) {
    $code = sprintf("%s-%05d-%.2f", "item", $i, $i / 7.0);
    $points = $i % 97;
    $line = "user $i has $points points ($code)";
    $total += strlen($line);
    if ($i == 123456) {
        $sample = $line;
    }
}
echo "$total $sample\n";
