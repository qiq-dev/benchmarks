package main

import (
	"fmt"
	"slices"
)

func main() {
	seed := 42
	n := 6000000
	values := make([]int, n)
	for i := 0; i < n; i++ {
		seed = (seed*1103515245 + 12345) % 2147483648
		values[i] = seed
	}
	sorted := slices.Clone(values)
	slices.Sort(sorted)
	bySecondKey := slices.Clone(values[0:2000000])
	slices.SortStableFunc(bySecondKey, func(a, b int) int { return a%1000 - b%1000 })
	fmt.Println(sorted[0], sorted[n/2], sorted[n-1], bySecondKey[0]%1000, bySecondKey[1999999]%1000)
}
