package main

import "fmt"

type Particle struct {
	hits         int
	x, y, vx, vy float64
}

func main() {
	particles := []Particle{}
	seed := 5
	for i := 0; i < 200000; i++ {
		seed = (seed*1103515245 + 12345) % 2147483648
		x := float64(seed % 1000)
		seed = (seed*1103515245 + 12345) % 2147483648
		y := float64(seed % 1000)
		particles = append(particles, Particle{0, x, y, float64(i%7) - 3.0, float64(i%5) - 2.0})
	}
	for step := 0; step < 200; step++ {
		for i := range particles {
			p := &particles[i]
			p.x += p.vx
			p.y += p.vy
			if p.x < 0.0 || p.x > 1000.0 {
				p.vx = -p.vx
				p.hits++
			}
			if p.y < 0.0 || p.y > 1000.0 {
				p.vy = -p.vy
				p.hits++
			}
		}
	}
	hits := 0
	spread := 0.0
	for _, p := range particles {
		hits += p.hits
		spread += p.x + p.y
	}
	fmt.Printf("%d %.1f\n", hits, spread)
}
