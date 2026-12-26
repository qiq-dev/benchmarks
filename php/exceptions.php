<?php
// Throwing and catching: one call in four throws, two calls deep. (PHP has
// a built-in ParseError, so the class is called ParseFailure here.)
declare(strict_types=1);

final class ParseFailure extends Exception {}

function parseDigit(int $n): int {
    if ($n % 4 == 0) {
        throw new ParseFailure("bad value " . $n);
    }
    return $n % 10;
}

function parsePair(int $n): int {
    return parseDigit($n) + parseDigit($n + 1);
}

$total = 0;
$failures = 0;
$messageBytes = 0;
for ($i = 0; $i < 2000000; $i++) {
    try {
        $total += parsePair($i);
    } catch (ParseFailure $e) {
        $failures++;
        $messageBytes += strlen($e->getMessage());
    }
}
echo "$total $failures $messageBytes\n";
