package main

import "fmt"

type Heap[T any] struct {
	items   []T
	compare func(a, b T) int
}

func NewHeap[T any](compare func(a, b T) int) *Heap[T] { return &Heap[T]{compare: compare} }

func (h *Heap[T]) Size() int { return len(h.items) }

func (h *Heap[T]) Push(item T) {
	h.items = append(h.items, item)
	items := h.items
	i := len(items) - 1
	for i > 0 {
		parent := (i - 1) / 2
		if h.compare(items[i], items[parent]) >= 0 {
			break
		}
		items[i], items[parent] = items[parent], items[i]
		i = parent
	}
}

func (h *Heap[T]) Pop() T {
	items := h.items
	top := items[0]
	n := len(items) - 1
	last := items[n]
	items = items[:n]
	h.items = items
	if n > 0 {
		items[0] = last
		i := 0
		for {
			left := 2*i + 1
			if left >= n {
				break
			}
			smallest := left
			right := left + 1
			if right < n && h.compare(items[right], items[left]) < 0 {
				smallest = right
			}
			if h.compare(items[smallest], items[i]) >= 0 {
				break
			}
			items[i], items[smallest] = items[smallest], items[i]
			i = smallest
		}
	}
	return top
}

type Pair[A, B any] struct {
	first  A
	second B
}

func mapAll[T, U any](values []T, change func(T) U) []U {
	result := []U{}
	for _, v := range values {
		result = append(result, change(v))
	}
	return result
}

func filterAll[T any](values []T, keep func(T) bool) []T {
	result := []T{}
	for _, v := range values {
		if keep(v) {
			result = append(result, v)
		}
	}
	return result
}

func reduceAll[T, A any](values []T, initial A, combine func(A, T) A) A {
	total := initial
	for _, v := range values {
		total = combine(total, v)
	}
	return total
}

func main() {
	seed := 3
	n := 2000000

	ints := NewHeap(func(a, b int) int { return a - b })
	for i := 0; i < n; i++ {
		seed = (seed*1103515245 + 12345) % 2147483648
		ints.Push(seed % 1000000)
	}
	previous, ordered := -1, 0
	for ints.Size() > 0 {
		v := ints.Pop()
		if v >= previous {
			ordered++
		}
		previous = v
	}

	pairs := NewHeap(func(a, b *Pair[int, string]) int { return a.first - b.first })
	for i := 0; i < 600000; i++ {
		seed = (seed*1103515245 + 12345) % 2147483648
		pairs.Push(&Pair[int, string]{seed % 100000, "p"})
	}
	pairSum := 0
	for pairs.Size() > 0 {
		pairSum = (pairSum*31 + pairs.Pop().first) % 1000000007
	}

	numbers := []int{}
	for i := 0; i < n; i++ {
		numbers = append(numbers, i)
	}
	checksum := 0
	for round := 0; round < 20; round++ {
		halves := mapAll(numbers, func(x int) float64 { return float64(x) * 0.5 })
		big := filterAll(halves, func(x float64) bool { return x > 1000.0 })
		total := reduceAll(big, 0.0, func(acc, x float64) float64 { return acc + x })
		checksum = (checksum + int(total)) % 1000000007
	}
	fmt.Println(ordered, pairSum, checksum)
}
