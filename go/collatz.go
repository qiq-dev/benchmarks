package main

import "fmt"

func main() {
	best, bestN := 0, 0
	for n := 1; n < 5000000; n++ {
		x, steps := n, 0
		for x != 1 {
			if x%2 == 0 {
				x = x / 2
			} else {
				x = 3*x + 1
			}
			steps++
		}
		if steps > best {
			best, bestN = steps, n
		}
	}
	fmt.Println(bestN, best)
}
