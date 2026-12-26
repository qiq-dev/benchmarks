<?php
// Calls through an interface, to three classes.
declare(strict_types=1);

interface Shape {
    public function area(): float;
}
final class Circle implements Shape {
    public function __construct(private float $r) {}
    public function area(): float { return 3.141592653589793 * $this->r * $this->r; }
}
final class Rect implements Shape {
    public function __construct(private float $w, private float $h) {}
    public function area(): float { return $this->w * $this->h; }
}
final class Triangle implements Shape {
    public function __construct(private float $b, private float $h) {}
    public function area(): float { return 0.5 * $this->b * $this->h; }
}

$shapes = [];
for ($i = 0; $i < 3000; $i++) {
    $size = (float)($i % 17 + 1);
    if ($i % 3 == 0) {
        $shapes[] = new Circle($size);
    } elseif ($i % 3 == 1) {
        $shapes[] = new Rect($size, $size + 1.0);
    } else {
        $shapes[] = new Triangle($size, $size + 2.0);
    }
}
$total = 0.0;
for ($round = 0; $round < 100000; $round++) {
    foreach ($shapes as $shape) {
        $total += $shape->area();
    }
}
echo sprintf("%.1f", $total), "\n";
