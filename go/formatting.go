package main

import "fmt"

func main() {
	total := 0
	sample := ""
	for i := 0; i < 1000000; i++ {
		code := fmt.Sprintf("%s-%05d-%.2f", "item", i, float64(i)/7.0)
		line := fmt.Sprintf("user %d has %d points (%s)", i, i%97, code)
		total += len(line)
		if i == 123456 {
			sample = line
		}
	}
	fmt.Println(total, sample)
}
