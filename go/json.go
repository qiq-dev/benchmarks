package main

import (
	"encoding/json"
	"fmt"
	"strconv"
)

type Order struct {
	ID       int      `json:"id"`
	Customer string   `json:"customer"`
	Quantity int      `json:"quantity"`
	Price    float64  `json:"price"`
	Paid     bool     `json:"paid"`
	Tags     []string `json:"tags"`
}

func main() {
	orders := make([]Order, 0, 2000)
	for i := 0; i < 2000; i++ {
		tags := []string{}
		if i%3 == 0 {
			tags = append(tags, "rush")
		}
		if i%5 == 0 {
			tags = append(tags, "gift")
		}
		orders = append(orders, Order{i, "customer" + strconv.Itoa(i%97), i%13 + 1, float64(i%100) * 0.25, i%2 == 0, tags})
	}
	bytes, quantity, tagCount := 0, 0, 0
	for round := 0; round < 200; round++ {
		text, err := json.Marshal(orders)
		if err != nil {
			panic(err)
		}
		bytes += len(text)
		var decoded []Order
		if err := json.Unmarshal(text, &decoded); err != nil {
			panic(err)
		}
		for _, order := range decoded {
			quantity += order.Quantity
			tagCount += len(order.Tags)
		}
	}
	fmt.Println(bytes, quantity, tagCount)
}
