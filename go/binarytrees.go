package main

import "fmt"

type Node struct{ left, right *Node }

func make_(depth int) *Node {
	if depth == 0 {
		return &Node{nil, nil}
	}
	return &Node{make_(depth - 1), make_(depth - 1)}
}

func check(n *Node) int {
	if n.left == nil {
		return 1
	}
	return 1 + check(n.left) + check(n.right)
}

func main() {
	minDepth, maxDepth := 4, 18
	fmt.Println("stretch", check(make_(maxDepth+1)))
	longLived := make_(maxDepth)
	for depth := minDepth; depth <= maxDepth; depth += 2 {
		iterations := 1 << (maxDepth - depth + minDepth)
		sum := 0
		for i := 0; i < iterations; i++ {
			sum += check(make_(depth))
		}
		fmt.Println(iterations, depth, sum)
	}
	fmt.Println("long lived", check(longLived))
}
