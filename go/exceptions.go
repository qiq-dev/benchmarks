package main

import (
	"errors"
	"fmt"
	"strconv"
)

type ParseError struct{ message string }

func (e *ParseError) Error() string { return e.message }

func parseDigit(n int) (int, error) {
	if n%4 == 0 {
		return 0, &ParseError{"bad value " + strconv.Itoa(n)}
	}
	return n % 10, nil
}

func parsePair(n int) (int, error) {
	a, err := parseDigit(n)
	if err != nil {
		return 0, err
	}
	b, err := parseDigit(n + 1)
	if err != nil {
		return 0, err
	}
	return a + b, nil
}

func main() {
	total, failures, messageBytes := 0, 0, 0
	for i := 0; i < 2000000; i++ {
		value, err := parsePair(i)
		if err != nil {
			var parseError *ParseError
			if errors.As(err, &parseError) {
				failures++
				messageBytes += len(parseError.Error())
			}
			continue
		}
		total += value
	}
	fmt.Println(total, failures, messageBytes)
}
