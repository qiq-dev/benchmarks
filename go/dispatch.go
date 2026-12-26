package main

import "fmt"

type Shape interface{ Area() float64 }

type Circle struct{ r float64 }
type Rect struct{ w, h float64 }
type Triangle struct{ b, h float64 }

func (c *Circle) Area() float64   { return 3.141592653589793 * c.r * c.r }
func (r *Rect) Area() float64     { return r.w * r.h }
func (t *Triangle) Area() float64 { return 0.5 * t.b * t.h }

func main() {
	shapes := []Shape{}
	for i := 0; i < 3000; i++ {
		size := float64(i%17 + 1)
		switch i % 3 {
		case 0:
			shapes = append(shapes, &Circle{size})
		case 1:
			shapes = append(shapes, &Rect{size, size + 1})
		default:
			shapes = append(shapes, &Triangle{size, size + 2})
		}
	}
	total := 0.0
	for round := 0; round < 100000; round++ {
		for _, s := range shapes {
			total += s.Area()
		}
	}
	fmt.Printf("%.1f\n", total)
}
