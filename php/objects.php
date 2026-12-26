<?php
// Many small objects in an array: 200k particles moved, bounced off the
// walls, and counted.
declare(strict_types=1);

final class Particle {
    public int $hits = 0;
    public function __construct(public float $x, public float $y, public float $vx, public float $vy) {}
}

$particles = [];
$seed = 5;
for ($i = 0; $i < 200000; $i++) {
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    $x = (float)($seed % 1000);
    $seed = ($seed * 1103515245 + 12345) % 2147483648;
    $y = (float)($seed % 1000);
    $particles[] = new Particle($x, $y, (float)($i % 7) - 3.0, (float)($i % 5) - 2.0);
}
for ($step = 0; $step < 200; $step++) {
    foreach ($particles as $p) {
        $p->x += $p->vx;
        $p->y += $p->vy;
        if ($p->x < 0.0 || $p->x > 1000.0) {
            $p->vx = -$p->vx;
            $p->hits++;
        }
        if ($p->y < 0.0 || $p->y > 1000.0) {
            $p->vy = -$p->vy;
            $p->hits++;
        }
    }
}
$hits = 0;
$spread = 0.0;
foreach ($particles as $p) {
    $hits += $p->hits;
    $spread += $p->x + $p->y;
}
echo $hits, " ", sprintf("%.1f", $spread), "\n";
