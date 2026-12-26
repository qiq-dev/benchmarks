<?php
// preg_match_all and preg_replace over a 1.2 MB text. (PHP's preg functions
// are PCRE2 with its JIT, as qiq's are.)
declare(strict_types=1);

$lines = [];
for ($i = 0; $i < 20000; $i++) {
    $lines[] = "user" . $i . " <name" . $i . "@example" . ($i % 10) . ".com> paid "
        . ($i * 7 % 1000) . " on 2024-0" . ($i % 9 + 1) . "-1" . ($i % 10);
}
$text = implode("\n", $lines);
$emails = 0;
$dates = 0;
$replaced = 0;
for ($round = 0; $round < 10; $round++) {
    $emails += preg_match_all('/[a-z0-9]+@[a-z0-9]+\.com/', $text, $matches);
    $dates += preg_match_all('/(\d{4})-(\d{2})-(\d{2})/', $text, $matches);
    $replaced += strlen(preg_replace('/\d+/', '#', $text));
}
echo strlen($text), " $emails $dates $replaced\n";
