<?php
// Allocating and freeing many small objects.
declare(strict_types=1);

final class Node {
    public function __construct(public ?Node $left, public ?Node $right) {}
}

function make(int $depth): Node {
    if ($depth == 0) {
        return new Node(null, null);
    }
    return new Node(make($depth - 1), make($depth - 1));
}

function check(Node $node): int {
    if ($node->left === null) {
        return 1;
    }
    return 1 + check($node->left) + check($node->right);
}

$minDepth = 4;
$maxDepth = 18;
echo "stretch ", check(make($maxDepth + 1)), "\n";
$longLived = make($maxDepth);
for ($depth = $minDepth; $depth <= $maxDepth; $depth += 2) {
    $iterations = 1 << ($maxDepth - $depth + $minDepth);
    $sum = 0;
    for ($i = 0; $i < $iterations; $i++) {
        $sum += check(make($depth));
    }
    echo "$iterations $depth $sum\n";
}
echo "long lived ", check($longLived), "\n";
