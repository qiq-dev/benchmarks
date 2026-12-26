package main

import (
	"fmt"
	"strconv"
)

func main() {
	counts := map[string]int{}
	seed := 11
	for i := 0; i < 6000000; i++ {
		seed = (seed*1103515245 + 12345) % 2147483648
		word := "w" + strconv.Itoa(seed%600000)
		counts[word]++
	}
	best, bestWord := 0, ""
	for word, count := range counts {
		if count > best || (count == best && word < bestWord) {
			best, bestWord = count, word
		}
	}
	fmt.Println(len(counts), bestWord, best)
}
