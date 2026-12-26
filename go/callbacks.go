package main

import "fmt"

func Map[T, U any](values []T, callback func(T) U) []U {
	result := []U{}
	for _, value := range values {
		result = append(result, callback(value))
	}
	return result
}

func Filter[T any](values []T, callback func(T) bool) []T {
	result := []T{}
	for _, value := range values {
		if callback(value) {
			result = append(result, value)
		}
	}
	return result
}

func Reduce[T, U any](values []T, callback func(U, T) U, initial U) U {
	result := initial
	for _, value := range values {
		result = callback(result, value)
	}
	return result
}

func main() {
	values := []int{}
	for i := 0; i < 1000000; i++ {
		values = append(values, i)
	}
	checksum, kept := 0, 0
	for round := 0; round < 20; round++ {
		scaled := Map(values, func(v int) int { return v*3 + round })
		multiples := Filter(scaled, func(v int) bool { return v%7 == 0 })
		kept += len(multiples)
		checksum = (checksum + Reduce(multiples, func(sum, v int) int { return (sum + v) % 1000000007 }, 0)) % 1000000007
	}
	fmt.Println(kept, checksum)
}
