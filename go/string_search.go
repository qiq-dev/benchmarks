package main

import (
	"fmt"
	"strconv"
	"strings"
)

func main() {
	parts := []string{}
	for i := 0; i < 100000; i++ {
		parts = append(parts, "item"+strconv.Itoa(i))
	}
	text := strings.Join(parts, ",")
	found := 0
	at := strings.Index(text, "99")
	for at >= 0 {
		found++
		next := strings.Index(text[at+1:], "99")
		if next < 0 {
			break
		}
		at += 1 + next
	}
	fmt.Println(len(text), found)
}
