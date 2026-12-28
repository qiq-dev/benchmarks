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

## Results (2026-12-28, qiq 1.1.0)

Intel i7-1165G7 (4 cores, 8 threads), Linux, on AC power, load average about
1.1–1.5. qiq 1.1.0 (release build), default `--cpu x86-64`. Rust 1.100.0,
cargo's default release profile (opt-level 3, no LTO, generic x86-64), the
system allocator, and the standard library's `HashMap` with its default
hasher. Crates only where the standard library has nothing: `regex`, `serde`
with `serde_json`, and `tokio`.

Wall time, median of 5 runs after a warm-up; peak resident memory from
`/usr/bin/time`. **qiq ÷ Rust** is as in GO.md's table: below 1× (in
bold), qiq is faster; above 1×, Rust is.

| Benchmark | What it exercises | qiq | Rust | qiq ÷ Rust | Memory qiq / Rust (MiB) |
|---|---|---:|---:|---:|---:|
| tasks | channels, 100k spawned tasks (Rust: tokio) | 0.107 s | 1.254 s | **0.09×** | 23 / 28 |
| maps_string | string-keyed map, int-to-string keys | 1.115 s | 1.670 s | **0.67×** | 48 / 66 |
| formatting | `sprintf` and interpolation (Rust: `format!`) | 0.164 s | 0.242 s | **0.68×** | 0.3 / 2.2 |
| binarytrees | allocating/freeing small objects (Rust: `Box`) | 0.866 s | 1.161 s | **0.75×** | 24 / 34 |
| string_search | substring search from an offset, in a loop | 0.007 s | 0.008 s | **0.86×** | 4.8 / 8.3 |
| closures | calling function values, captures (Rust: `dyn Fn`) | 0.872 s | 0.930 s | **0.94×** | 0.3 / 2.0 |
| dispatch | interface method calls (Rust: `dyn Shape`) | 0.588 s | 0.595 s | **0.99×** | 0.3 / 2.3 |
| sieve | `bool` array indexing | 0.862 s | 0.864 s | 1.00× | 95 / 97 |
| collatz | int arithmetic, branches | 0.701 s | 0.657 s | 1.07× | 0.3 / 2.1 |
| fib | recursive calls | 0.603 s | 0.564 s | 1.07× | 0.3 / 2.1 |
| objects | 200k small structs in an array, updated in place | 0.066 s | 0.059 s | 1.11× | 7.6 / 9.7 |
| strings | concat, join/split, replace, upper | 0.322 s | 0.290 s | 1.11× | 320 / 297 |
| nbody | double math on struct fields, the bodies side by side in an array | 0.614 s | 0.515 s | 1.19× | 0.3 / 2.1 |
| matmul | nested float arrays, nested loops | 0.314 s | 0.259 s | 1.21× | 24 / 25 |
| map_iteration | iterating over int- and string-key maps | 0.246 s | 0.203 s | 1.22× | 26 / 22 |
| regex | find all, replace on 1.2 MB (Rust: the `regex` crate) | 0.173 s | 0.130 s | 1.32× | 18 / 8.5 |
| sort | built-in sort, stable sort with a closure | 0.253 s | 0.188 s | 1.34× | 137 / 116 |
| generics | generic `Heap<T>`, `Pair<A, B>`, map/filter/reduce | 0.899 s | 0.645 s | 1.39× | 95 / 77 |
| maps_int | int-keyed map insert/lookup/remove (Rust: `HashMap`) | 1.072 s | 0.763 s | 1.41× | 92 / 104 |
| callbacks | map/filter/reduce over 1M ints (Rust: iterators) | 0.062 s | 0.042 s | 1.48× | 31 / 17 |
| json | encode/decode 2000 objects, 200 times (Rust: serde_json) | 0.194 s | 0.129 s | 1.51× | 4.6 / 3.1 |
| exceptions | throw and catch, 1 call in 4 fails (Rust: `Result`) | 0.094 s | 0.033 s | 2.88× | 0.3 / 2.0 |

Geometric mean of qiq ÷ Rust: **1.01×** over all 22, and **1.14×** without
tasks. qiq is faster on 7 of the 22, and level on sieve.

What moved since the previous run, with qiq 1.0.0: objects, 1.55× → 1.11×
(qiq 0.089 s → 0.066 s), as qiq 1.1.0's structs keep its particles side
by side in the array, as Rust's `Vec` does; nbody uses structs too, and
moved by 1% (1.20× → 1.19×). formatting (0.73× → 0.68×), map_iteration
(1.28× → 1.22×) and string_search (0.80× → 0.86×, 7 ms against 8 ms)
moved by 5–8%; the other rows by less than 5%.

Earlier runs:

- With qiq 1.0.0: 1.03× over all 22, 1.16× without tasks. Since the run
  before, json went from 1.71× to 1.47× (qiq 0.220 s → 0.188 s), from the
  fix for the slowdown that came with non-null references (see
  [GO.md](GO.md)); the other rows moved by less than 5%, except
  string_search (0.70× → 0.80×, 7 ms against 8 ms).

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
- **exceptions (2.88×)**: unlike things on purpose, as with Go:
  qiq throws an exception object with a stack trace and unwinds two calls;
  Rust returns a `Result`, its usual way, with `?`, and makes only the
  message string.
- **callbacks (1.48×)**: `iter().map().collect()` knows its length, so
  it allocates the result once, and the closures are inlined into each
  loop.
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
  - nbody: since qiq 1.1.0 the bodies are structs, side by side in the
    array as in Rust's `Vec`, which gained only 1% (1.20× → 1.19×): with
    five bodies, the layout was never what held it back. Rust borrows two
    bodies at once with `split_at_mut`; qiq reads and writes each field
    through `bodies[i]`, with its bounds check. (Since each field has an
    alias tag, qiq doesn't reload `c->mass` after each store to `b`'s
    velocity.)
- **map_iteration (1.22×)** has been 1.11–1.28× across the runs. Its qiq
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
- **closures, dispatch, sieve, fib, collatz, strings, objects
  (level, within 0.94–1.11×)**: the same LLVM compiles both, and these
  loops come out much the same. objects was 1.55× while qiq's arrays held
  references to 48-byte objects, against Rust's 40-byte structs side by
  side in a `Vec`; with qiq 1.1.0's structs, both keep them side by side.
- **fib** was 1.71× in the first run: qiq checked for an exception after
  each call, so LLVM couldn't turn `fib(n - 2)` into a loop as it does
  for Rust. qiq now knows `fib` can't throw (it only does int arithmetic
  and calls itself), skips the checks, and gets the same machine code.
- **string_search (0.86×)**: 7 ms against 8 ms; at that size a millisecond
  is noise.

## How the Rust versions differ

Each follows its qiq version, written the way Rust code usually is:

- Structs in `Vec`s by value (objects, nbody), as qiq's struct arrays hold them; `Box<dyn Trait>` for the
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
  crates); qiq 67–150 KB, regex 809 KB (PCRE2).
- A first `cargo build --release`, crates included, took 9 s.
