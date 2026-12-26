<?php
// Strings: building, joining, splitting, replacing and changing case.
declare(strict_types=1);

$parts = [];
for ($i = 0; $i < 3000000; $i++) {
    $parts[] = "item" . $i;
}
$joined = implode(",", $parts);
$back = explode(",", $joined);
$replaced = str_replace("item", "it", $joined);
$upper = strtoupper($replaced);
$total = 0;
foreach ($back as $piece) {
    $total += strlen($piece);
}
echo strlen($joined), " ", count($back), " ", strlen($replaced), " ", strlen($upper), " $total\n";
