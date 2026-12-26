package main

import "fmt"

func makeAdder(k int) func(int) int { return func(x int) int { return x + k } }

func applyTimes(f func(int) int, start, times int) int {
	value := start
	for i := 0; i < times; i++ {
		value = f(value) % 1000003
	}
	return value
}

func main() {
	calls := 0
	counted := func(x int) int {
		calls++
		return x*3 + 1
	}
	add7 := makeAdder(7)
	add11 := makeAdder(11)
	result := 0
	for round := 0; round < 30; round++ {
		result = applyTimes(add7, result, 3000000)
		result = applyTimes(add11, result, 3000000)
		result = applyTimes(counted, result, 3000000)
	}
	fmt.Println(result, calls)
}
