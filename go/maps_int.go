package main

import "fmt"

func main() {
	counts := map[int]int{}
	seed := 7
	for i := 0; i < 8000000; i++ {
		seed = (seed*1103515245 + 12345) % 2147483648
		key := seed % 2000000
		counts[key] = counts[key] + 1
	}
	hits, sum := 0, 0
	for i := 0; i < 8000000; i++ {
		if v, ok := counts[i]; ok {
			hits++
			sum += v
		}
	}
	for i := 0; i < 1000000; i++ {
		delete(counts, i)
	}
	fmt.Println(hits, sum, len(counts))
}
