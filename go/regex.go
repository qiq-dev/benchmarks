package main

import (
	"fmt"
	"regexp"
	"strconv"
	"strings"
)

func main() {
	lines := make([]string, 0, 20000)
	for i := 0; i < 20000; i++ {
		lines = append(lines, "user"+strconv.Itoa(i)+" <name"+strconv.Itoa(i)+"@example"+strconv.Itoa(i%10)+".com> paid "+
			strconv.Itoa(i*7%1000)+" on 2024-0"+strconv.Itoa(i%9+1)+"-1"+strconv.Itoa(i%10))
	}
	text := strings.Join(lines, "\n")
	email := regexp.MustCompile(`[a-z0-9]+@[a-z0-9]+\.com`)
	date := regexp.MustCompile(`(\d{4})-(\d{2})-(\d{2})`)
	digits := regexp.MustCompile(`\d+`)
	emails, dates, replaced := 0, 0, 0
	for round := 0; round < 10; round++ {
		emails += len(email.FindAllStringIndex(text, -1))
		dates += len(date.FindAllStringSubmatchIndex(text, -1))
		replaced += len(digits.ReplaceAllString(text, "#"))
	}
	fmt.Println(len(text), emails, dates, replaced)
}
