package main

import (
	"fmt"
	"strconv"
	"strings"
)

func main() {
	parts := []string{}
	for i := 0; i < 3000000; i++ {
		parts = append(parts, "item"+strconv.Itoa(i))
	}
	joined := strings.Join(parts, ",")
	back := strings.Split(joined, ",")
	replaced := strings.ReplaceAll(joined, "item", "it")
	upper := strings.ToUpper(replaced)
	total := 0
	for _, piece := range back {
		total += len(piece)
	}
	fmt.Println(len(joined), len(back), len(replaced), len(upper), total)
}
