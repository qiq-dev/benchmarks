<?php
// Function values: closures that capture values and a shared counter,
// called through variables and passed to a function.
declare(strict_types=1);

function makeAdder(int $k): Closure {
    return fn(int $x): int => $x + $k;
}

function applyTimes(Closure $f, int $start, int $times): int {
    $value = $start;
    for ($i = 0; $i < $times; $i++) {
        $value = $f($value) % 1000003;
    }
    return $value;
}

$calls = 0;
$counted = function (int $x) use (&$calls): int {
    $calls++;
    return $x * 3 + 1;
};
$add7 = makeAdder(7);
$add11 = makeAdder(11);

$result = 0;
for ($round = 0; $round < 30; $round++) {
    $result = applyTimes($add7, $result, 3000000);
    $result = applyTimes($add11, $result, 3000000);
    $result = applyTimes($counted, $result, 3000000);
}
echo "$result $calls\n";
