<?php
// A binary heap with a comparison function, used with ints and objects, and
// map / filter / reduce functions. (PHP has no generics: the same classes and
// functions, typed as far as PHP's types reach.)
declare(strict_types=1);

final class Heap {
    private array $items = [];

    public function __construct(private Closure $compare) {}

    public function size(): int {
        return count($this->items);
    }

    public function push(mixed $item): void {
        $compare = $this->compare;
        $items = &$this->items;
        $items[] = $item;
        $i = count($items) - 1;
        while ($i > 0) {
            $parent = ($i - 1) >> 1;
            if ($compare($items[$i], $items[$parent]) >= 0) {
                break;
            }
            $swap = $items[$i];
            $items[$i] = $items[$parent];
            $items[$parent] = $swap;
            $i = $parent;
        }
    }

    public function pop(): mixed {
        $compare = $this->compare;
        $items = &$this->items;
        $top = $items[0];
        $last = array_pop($items);
        $n = count($items);
        if ($n > 0) {
            $items[0] = $last;
            $i = 0;
            while (true) {
                $left = 2 * $i + 1;
                if ($left >= $n) {
                    break;
                }
                $smallest = $left;
                $right = $left + 1;
                if ($right < $n && $compare($items[$right], $items[$left]) < 0) {
                    $smallest = $right;
                }
                if ($compare($items[$smallest], $items[$i]) >= 0) {
                    break;
                }
                $swap = $items[$i];
                $items[$i] = $items[$smallest];
                $items[$smallest] = $swap;
                $i = $smallest;
            }
        }
        return $top;
    }
}

final class Pair {
    public function __construct(public mixed $first, public mixed $second) {}
}

function mapAll(array $values, Closure $change): array {
    $result = [];
    foreach ($values as $value) {
        $result[] = $change($value);
    }
    return $result;
}

function filterAll(array $values, Closure $keep): array {
    $result = [];
    foreach ($values as $value) {
        if ($keep($value)) {
            $result[] = $value;
        }
    }
    return $result;
}

function reduceAll(array $values, mixed $initial, Closure $combine): mixed {
    $total = $initial;
    foreach ($values as $value) {
        $total = $combine($total, $value);
    }
    return $total;
}

$seed = 3;
$n = 2000000;

$ints = new Heap(fn(int $a, int $b): int => $a - $b);
for ($i = 0; $i < $n; $i++) {
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    $ints->push($seed % 1000000);
}
$previous = -1;
$ordered = 0;
while ($ints->size() > 0) {
    $value = $ints->pop();
    if ($value >= $previous) {
        $ordered++;
    }
    $previous = $value;
}

$pairs = new Heap(fn(Pair $a, Pair $b): int => $a->first - $b->first);
for ($i = 0; $i < 600000; $i++) {
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    $pairs->push(new Pair($seed % 100000, "p"));
}
$pairSum = 0;
while ($pairs->size() > 0) {
    $pairSum = ($pairSum * 31 + $pairs->pop()->first) % 1000000007;
}

$numbers = [];
for ($i = 0; $i < $n; $i++) {
    $numbers[] = $i;
}
$checksum = 0;
for ($round = 0; $round < 20; $round++) {
    $halves = mapAll($numbers, fn(int $x): float => $x * 0.5);
    $big = filterAll($halves, fn(float $x): bool => $x > 1000.0);
    $total = reduceAll($big, 0.0, fn(float $acc, float $x): float => $acc + $x);
    $checksum = ($checksum + (int)$total) % 1000000007;
}
echo "$ordered $pairSum $checksum\n";
