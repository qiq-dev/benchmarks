#!/bin/bash
# Builds the Rust benchmarks (rust/src/bin/*.rs) with cargo's default release
# profile, and copies them to bin/rust/.
cd "$(dirname "$0")"
CARGO=${CARGO:-cargo}
(cd rust && "$CARGO" build --release) || exit 1
mkdir -p bin/rust
for src in rust/src/bin/*.rs; do
    name=$(basename "$src" .rs)
    cp "rust/target/release/$name" "bin/rust/$name"
done
