#!/bin/bash
# Builds the Go benchmarks (go/*.go) into bin/go/, timing each compile
# (bin/compile_times_go.tsv).
cd "$(dirname "$0")"
GO=${GO:-/home/asim/go/bin/go}
export GOPATH="$HOME/.cache/bench-gopath" GOFLAGS=-mod=mod GO111MODULE=off
mkdir -p bin/go
: > bin/compile_times_go.tsv
for src in go/*.go; do
    name=$(basename "$src" .go)
    start=$(date +%s.%N)
    "$GO" build -o "bin/go/$name" "$src" || { echo "go build failed: $name"; continue; }
    end=$(date +%s.%N)
    printf '%s\t%s\n' "$name" "$(echo "$end - $start" | bc)" >> bin/compile_times_go.tsv
done
