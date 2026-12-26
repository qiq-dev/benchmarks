package main

import "fmt"

func main() {
	buffered := make(chan int, 100)
	done := make(chan struct{})
	go func() {
		for i := 0; i < 1000000; i++ {
			buffered <- i
		}
		close(buffered)
		close(done)
	}()
	sum := 0
	for v := range buffered {
		sum += v
	}
	<-done

	ping, pong := make(chan int), make(chan int)
	echoDone := make(chan struct{})
	go func() {
		for v := range ping {
			pong <- v + 1
		}
		close(echoDone)
	}()
	ball := 0
	for i := 0; i < 200000; i++ {
		ping <- ball
		ball = <-pong
	}
	close(ping)
	<-echoDone

	tasks := make([]chan int, 0, 100000)
	for i := 0; i < 100000; i++ {
		result := make(chan int, 1)
		go func(k int) { result <- k * 2 }(i)
		tasks = append(tasks, result)
	}
	results := 0
	for _, t := range tasks {
		results += <-t
	}
	fmt.Println(sum, ball, results)
}
