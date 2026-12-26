<?php
// String-keyed arrays: word counts.
declare(strict_types=1);

$counts = [];
$seed = 11;
for ($i = 0; $i < 6000000; $i++) {
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    $word = "w" . ($seed % 600000);
    $counts[$word] = ($counts[$word] ?? 0) + 1;
}
$best = 0;
$bestWord = "";
foreach ($counts as $word => $count) {
    if ($count > $best || ($count == $best && strcmp($word, $bestWord) < 0)) {
        $best = $count;
        $bestWord = $word;
    }
}
echo count($counts), " $bestWord $best\n";
