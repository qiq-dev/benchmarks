# qiq vs Rust benchmarks

The same 22 core-language benchmarks as [GO.md](GO.md)'s comparison
with Go, written in Rust, in `rust/` (one cargo project, a binary per
benchmark in `rust/src/bin/`). Each prints the same checksum as its qiq
version; `run_rust.py` checks that.

```sh
./build_qiq.sh              # builds bin/qiq/*
./build_rust.sh             # cargo build --release, copied to bin/rust/*
./run_rust.py               # 1 warm-up + 5 timed runs each; writes results_rust.json
RUNS=10 ./run_rust.py fib   # more runs, or only some benchmarks
```

## Results (2026-12-26, qiq 1.0.0)

Intel i7-1165G7 (4 cores, 8 threads), Linux, on AC power, load average about
1.1–1.2. qiq 1.0.0 (release build), default `--cpu x86-64`. Rust 1.100.0,
cargo's default release profile (opt-level 3, no LTO, generic x86-64), the
system allocator, and the standard library's `HashMap` with its default
hasher. Crates only where the standard library has nothing: `regex`, `serde`
with `serde_json`, and `tokio`.

Wall time, median of 5 runs after a warm-up; peak resident memory from
`/usr/bin/time`. **qiq ÷ Rust** is as in GO.md's table: below 1× (in
bold), qiq is faster; above 1×, Rust is.

| Benchmark | What it exercises | qiq | Rust | qiq ÷ Rust | Memory qiq / Rust (MiB) |
|---|---|---:|---:|---:|---:|
| tasks | channels, 100k spawned tasks (Rust: tokio) | 0.110 s | 1.241 s | **0.09×** | 23 / 28 |
| maps_string | string-keyed map, int-to-string keys | 1.099 s | 1.636 s | **0.67×** | 48 / 66 |
| binarytrees | allocating/freeing small objects (Rust: `Box`) | 0.820 s | 1.150 s | **0.71×** | 24 / 34 |
| formatting | `sprintf` and interpolation (Rust: `format!`) | 0.173 s | 0.238 s | **0.73×** | 0.3 / 2.1 |
| string_search | substring search from an offset, in a loop | 0.007 s | 0.008 s | **0.80×** | 4.8 / 8.3 |
| closures | calling function values, captures (Rust: `dyn Fn`) | 0.865 s | 0.919 s | **0.94×** | 0.3 / 2.1 |
| dispatch | interface method calls (Rust: `dyn Shape`) | 0.586 s | 0.598 s | **0.98×** | 0.3 / 2.3 |
| sieve | `bool` array indexing | 0.863 s | 0.863 s | 1.00× | 95 / 97 |
| collatz | int arithmetic, branches | 0.698 s | 0.654 s | 1.07× | 0.3 / 2.1 |
| fib | recursive calls | 0.607 s | 0.565 s | 1.07× | 0.3 / 2.1 |
| strings | concat, join/split, replace, upper | 0.324 s | 0.293 s | 1.10× | 320 / 297 |
| matmul | nested float arrays, nested loops | 0.314 s | 0.264 s | 1.19× | 24 / 25 |
| nbody | float math on object fields | 0.625 s | 0.519 s | 1.20× | 0.3 / 2.1 |
| map_iteration | iterating over int- and string-key maps | 0.253 s | 0.197 s | 1.28× | 26 / 22 |
| sort | built-in sort, stable sort with a closure | 0.250 s | 0.187 s | 1.34× | 137 / 116 |
| regex | find all, replace on 1.2 MB (Rust: the `regex` crate) | 0.176 s | 0.129 s | 1.37× | 18 / 8.5 |
| generics | generic `Heap<T>`, `Pair<A, B>`, map/filter/reduce | 0.891 s | 0.632 s | 1.41× | 95 / 77 |
| maps_int | int-keyed map insert/lookup/remove (Rust: `HashMap`) | 1.080 s | 0.761 s | 1.42× | 92 / 104 |
| json | encode/decode 2000 objects, 200 times (Rust: serde_json) | 0.188 s | 0.128 s | 1.47× | 4.6 / 3.1 |
| callbacks | map/filter/reduce over 1M ints (Rust: iterators) | 0.062 s | 0.041 s | 1.52× | 31 / 17 |
| objects | 200k small objects in an array, updated in place | 0.089 s | 0.058 s | 1.55× | 11 / 9.7 |
| exceptions | throw and catch, 1 call in 4 fails (Rust: `Result`) | 0.093 s | 0.033 s | 2.83× | 0.3 / 2.1 |

Geometric mean of qiq ÷ Rust: **1.03×** over all 22, and **1.16×** without
tasks. qiq is faster on 7 of the 22, and level on sieve.

What moved since the previous run, with qiq 0.12.0: json, 1.71× → 1.47×
(qiq 0.220 s → 0.188 s), from the fix for the slowdown that came with
non-null references (see [GO.md](GO.md)); and string_search, 0.70× →
0.80×, where a millisecond is noise (7 ms against 8 ms). The other rows
moved by less than 5% in their ratio.

Earlier runs:

- With qiq 0.12.0 (at commit 1dc4eed), after non-null references: 1.03×
  over all 22, 1.16× without tasks. Since the run before, callbacks went
  from 2.25× to 1.50×, as freed large blocks are kept for reuse, so its
  1M-element arrays aren't faulted in again in each round; json from 1.48×
  to 1.71× (the slowdown fixed since); objects from 1.77× to 1.58×, partly
  from not checking non-null properties for null.
- After the two-ended usort merge: 1.04× over all 22, 1.18× without tasks.
- After the radix sort and field alias tags: 1.06× over all 22, 1.20×
  without tasks. Since then, `usort` merges each pair of runs from both
  ends at once, two pairs at a time (sort 1.71× → 1.35×). The other rows
  moved by run-to-run variation, by less than 5% except map_iteration
  (1.11× → 1.14×, Rust faster this time). A first try at this run was
  discarded: both languages ran 10–30% slower in it than in the Go
  comparison just before (Rust's nbody 0.632 s against 0.535 s).
- After quiet functions: 1.10× over all 22, 1.24× without tasks. Since
  then, `sort` of ints and doubles is a radix sort (sort 3.09× →
  1.71×), and each field has an alias tag of its own, so stores to
  one field don't make LLVM reload another (nbody 1.54× → 1.26×). The
  other rows moved by less than 5%.
- The first run, before quiet functions: 1.12× over all 22, 1.27× without
  tasks. Only fib's executable changed (qiq 1.053 s → 0.591 s; 1.71× →
  1.01×); the other rows moved by run-to-run variation (generics, nbody,
  objects and map_iteration by 5–20%, in both directions).

## Where Rust is ahead

- **sort (1.34×)**: almost all of it is the `usort` half. Timed apart, with
  the time to make the values taken off: the built-in `sort` of 6M ints,
  a radix sort in qiq, takes about 0.08 s, and Rust's `sort_unstable`
  (ipnsort) 0.09 s; `usort` of 2M ints by a closure takes about 0.14 s
  (0.21 s before the two-ended merge), and Rust's stable `sort_by`
  (driftsort) about 0.04 s. qiq's `usort` is a bottom-up merge sort,
  inlined at each call with its comparison, that merges from both ends of
  two pairs of runs at once, so four comparisons are in flight; it still
  makes about 19 passes over 2M values. Driftsort makes fewer: it finds
  runs already in the input and, when many values are equal (the
  benchmark sorts by `% 1000`), partitions them away, as a quicksort does,
  with comparisons that don't depend on each other.
- **exceptions (2.83×)**: unlike things on purpose, as with Go:
  qiq throws an exception object with a stack trace and unwinds two calls;
  Rust returns a `Result`, its usual way, with `?`, and makes only the
  message string.
- **callbacks (1.52×)**: `iter().map().collect()` knows its length, so
  it allocates the result once, and the closures are inlined into each
  loop.
- **objects (1.55×)**: the Rust version holds its 200k particles by
  value in one `Vec` (40 bytes each, side by side), as Rust code usually
  would; qiq's arrays hold references to objects (48 bytes each, plus an
  8-byte pointer), as Go's `[]*Particle` does. This measures that layout as
  much as the code.
- **matmul, maps_int, regex, json, generics, nbody (1.2–1.5×)**:
  - json: serde's derived code knows each field's type at compile time;
    qiq's runtime walks a field list for each object.
  - maps_int: Rust's `HashMap` is a SwissTable, which keeps no insertion
    order.
  - regex: the `regex` crate uses finite automata, not backtracking, and its
    patterns are compiled once, before the loop.
  - matmul: the Rust version zips the two rows in its inner loop, as Rust
    code usually would, so it has no bounds checks and is vectorised. An
    indexed loop, as in the qiq and Go versions, took 0.82 s.
  - nbody: qiq's particles are objects in an array, so each `bodies[i]`
    is a pointer read through the array, with a null check, where Rust
    has the bodies side by side and borrows two at once with
    `split_at_mut`. (Since each field has an alias tag, qiq no longer
    reloads `c->mass` after each store to `b`'s velocity.)
- **map_iteration (1.28×)** has been 1.11–1.28× across the runs. Its qiq
  executable took the same time before and after non-null references (runs
  alternated), so the spread is mostly run-to-run variation.

## Where qiq is ahead

- **tasks (0.09×)**: tokio's default runtime runs tasks on a thread
  per core, so each ping-pong message wakes a task on another thread. With
  tokio's single-threaded runtime (`flavor = "current_thread"`), which is how
  qiq runs tasks, the same program took 0.14 s (qiq 0.109 s, 0.78×). The
  table keeps tokio's default, as the Go comparison keeps Go's 8 threads.
  tokio has no unbuffered channel, so the ping-pong uses channels of
  capacity 1.
- **formatting, maps_string, binarytrees (about 0.7×)**:
  - formatting: Rust's `format!` works through `fmt::Arguments`, calling
    a formatting function for each value; qiq joins f-strings in one
    allocation and writes `%.Nf` itself.
  - maps_string: Rust's default hasher is SipHash-1-3, chosen to resist
    hash flooding, and each `format!` allocates its key; qiq copies keys of
    up to 7 bytes into the map's entry.
  - binarytrees: each `Box` is a call to glibc's malloc and free; qiq takes
    nodes from its own free lists. Rust programs that do this much often use
    an arena (for example the `typed-arena` crate), which these versions
    don't.
- **closures, dispatch, sieve, fib, collatz, strings
  (level, within 0.94–1.10×)**: the same LLVM compiles both, and these
  loops come out much the same.
- **fib** was 1.71× in the first run: qiq checked for an exception after
  each call, so LLVM couldn't turn `fib(n - 2)` into a loop as it does
  for Rust. qiq now knows `fib` can't throw (it only does int arithmetic
  and calls itself), skips the checks, and gets the same machine code.
- **string_search (0.80×)**: 7 ms against 8 ms; at that size a millisecond
  is noise.

## How the Rust versions differ

Each follows its qiq version, written the way Rust code usually is:

- Structs in `Vec`s by value (objects, nbody); `Box<dyn Trait>` for the
  shapes in dispatch and `Box<dyn Fn>` for the function values in closures,
  so those stay calls through a pointer; generic functions and a generic
  `Heap<T, F>` in generics, which Rust compiles once per type.
- `Pair<i64, &str>` in generics holds the literal `"p"` without copying it.
- json: `serde_json` writes a whole double as `12.0`, where qiq, Go and PHP
  write `12`; the price field uses a small serializer that writes whole
  values as integers, so the texts and their byte counts match.
- regex: each match's text is copied into a `String`, as qiq's and PHP's
  `preg_match_all` make a string for each.

## Notes

- Executables: Rust about 435–570 KB, regex 2.7 MB and tasks 0.9 MB (the
  crates); qiq 64–135 KB, regex 800 KB (PCRE2).
- A first `cargo build --release`, crates included, took 9 s.
