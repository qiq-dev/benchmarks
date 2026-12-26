package main

import (
	"fmt"
	"strconv"
)

func main() {
	numbers := map[int]int{}
	names := map[string]int{}
	for i := 0; i < 200000; i++ {
		numbers[i*7] = i
		names["name"+strconv.Itoa(i)] = i % 1000
	}
	sum := 0
	for round := 0; round < 100; round++ {
		for key, value := range numbers {
			sum = (sum + (key ^ value)) % 1000000007
		}
		for name, value := range names {
			sum = (sum + len(name)*value) % 1000000007
		}
	}
	fmt.Println(len(numbers), len(names), sum)
}
