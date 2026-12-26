<?php
// Finding every occurrence of a substring with strpos and an offset.
declare(strict_types=1);

$parts = [];
for ($i = 0; $i < 100000; $i++) {
    $parts[] = "item" . $i;
}
$text = implode(",", $parts);
$found = 0;
$at = strpos($text, "99", 0);
while ($at !== false) {
    $found++;
    $at = strpos($text, "99", $at + 1);
}
echo strlen($text), " $found\n";
