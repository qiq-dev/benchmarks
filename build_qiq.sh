#!/bin/bash
# Builds every benchmark with qiq into bin/qiq/, timing each compile
# (bin/compile_times_qiq.tsv). The Go, Rust and PHP comparisons all use these.
cd "$(dirname "$0")"
QIQ=${QIQ:-../qiq/target/release/qiq}
mkdir -p bin/qiq
: > bin/compile_times_qiq.tsv
for src in qiq/*.qiq; do
    name=$(basename "$src" .qiq)
    start=$(date +%s.%N)
    "$QIQ" build "$src" -o "bin/qiq/$name" || { echo "qiq build failed: $name"; continue; }
    end=$(date +%s.%N)
    printf '%s\t%s\n' "$name" "$(echo "$end - $start" | bc)" >> bin/compile_times_qiq.tsv
done
