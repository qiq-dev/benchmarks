package main

import "fmt"

func matrix(n int, seed float64) [][]float64 {
	m := [][]float64{}
	for i := 0; i < n; i++ {
		row := make([]float64, n)
		for j := 0; j < n; j++ {
			row[j] = float64((i*n+j)%13) * seed
		}
		m = append(m, row)
	}
	return m
}

func main() {
	n := 1000
	a, b, c := matrix(n, 0.5), matrix(n, 0.25), matrix(n, 0.0)
	for i := 0; i < n; i++ {
		ai, ci := a[i], c[i]
		for k := 0; k < n; k++ {
			aik, bk := ai[k], b[k]
			for j := 0; j < n; j++ {
				ci[j] += aik * bk[j]
			}
		}
	}
	trace := 0.0
	for i := 0; i < n; i++ {
		trace += c[i][i]
	}
	fmt.Printf("%.3f\n", trace)
}
