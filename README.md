# qiq benchmarks

22 core-language benchmarks, each written in qiq, Go, Rust and PHP to do the
same work and print the same checksum. Each run script checks that the
checksums match. None of them do I/O beyond printing, and none use the
network or a database.

## Summary

![Bar chart of each language's time relative to qiq, the geometric mean over 22 benchmarks, lower is faster: Rust 0.99×, qiq 1.00×, Go 1.67×, PHP with its JIT 4.29×](geomean.svg)

The chart shows how long each language takes relative to qiq, on average:
Rust takes 0.99× qiq's time, Go 1.67× and PHP 4.29×. The tables give the
same comparison the other way round, as qiq's time ÷ the other
language's.

| Compared with | qiq ÷ other, geometric mean | qiq faster on | Measured |
|---|---:|---:|---|
| Go 1.27.5 | **0.60×** | 19 of 22 | 2026-12-28, qiq 1.1.0 |
| Rust 1.100.0 | 1.01× (1.14× without tasks) | 7 of 22 | 2026-12-28, qiq 1.1.0 |
| PHP 8.3.6, OPcache and JIT on | **0.23×** | 20 of 22 | 2026-12-28, qiq 1.1.0 |

Below 1× (in bold), qiq is faster: at 0.60×, qiq takes 60% as long as Go,
on average. Overall, qiq is faster than Go, about level with Rust, and
about 4× as fast as PHP with its JIT.

- **Go:** qiq is faster on 19 of the 22, and about level on closures,
  dispatch and sieve. It's furthest ahead on regex (PCRE2's JIT against Go's RE2), sort
  and callbacks.
- **Rust:** most single-threaded loops (fib, collatz, sieve, dispatch,
  closures) come out about level, since LLVM compiles both. Rust is ahead
  where it knows more when compiling: exceptions (qiq throws, Rust returns
  a `Result`), json (serde's derived code) and callbacks (iterators).
  objects, 1.55× with qiq 1.0.0, is 1.11× now that qiq's structs keep the
  particles side by side, as Rust's `Vec` does.
  qiq is ahead on tasks (tokio's default runtime uses a thread per core),
  maps_string, binarytrees and formatting.
- **PHP:** qiq is faster on 20 of the 22, by 1.2× (map_iteration) to 20×
  (callbacks), and 3× or more on 15 of them. PHP is ahead on regex (both
  use PCRE2 with its JIT) and maps_int.

Each benchmark, as qiq's time ÷ the other language's:

| Benchmark | qiq | ÷ Go | ÷ Rust | ÷ PHP |
|---|---:|---:|---:|---:|
| binarytrees | 0.857 s | **0.81×** | **0.75×** | **0.12×** |
| callbacks | 0.063 s | **0.30×** | 1.48× | **0.05×** |
| closures | 0.877 s | 1.02× | **0.94×** | **0.33×** |
| collatz | 0.701 s | **0.70×** | 1.07× | **0.21×** |
| dispatch | 0.603 s | 1.01× | **0.99×** | **0.11×** |
| exceptions | 0.096 s | **0.73×** | 2.88× | **0.25×** |
| fib | 0.595 s | **0.54×** | 1.07× | **0.16×** |
| formatting | 0.170 s | **0.50×** | **0.68×** | **0.57×** |
| generics | 0.902 s | **0.77×** | 1.39× | **0.17×** |
| json | 0.192 s | **0.43×** | 1.51× | **0.56×** |
| map_iteration | 0.247 s | **0.72×** | 1.22× | **0.86×** |
| maps_int | 1.075 s | **0.89×** | 1.41× | 1.31× |
| maps_string | 1.124 s | **0.71×** | **0.67×** | **0.66×** |
| matmul | 0.319 s | **0.53×** | 1.21× | **0.07×** |
| nbody | 0.598 s | **0.68×** | 1.19× | **0.05×** |
| objects | 0.064 s | **0.75×** | 1.11× | **0.06×** |
| regex | 0.172 s | **0.14×** | 1.32× | 1.95× |
| sieve | 0.861 s | 1.01× | 1.00× | **0.22×** |
| sort | 0.253 s | **0.28×** | 1.34× | **0.09×** |
| string_search | 0.007 s | **0.53×** | **0.86×** | **0.27×** |
| strings | 0.325 s | **0.70×** | 1.11× | **0.81×** |
| tasks | 0.108 s | **0.67×** | **0.09×** | **0.10×** |
| **geometric mean** | | **0.60×** | 1.01× | **0.23×** |

All three were run on the same day with the same qiq 1.1.0 build, one
after another. qiq's times are from the Go run; each ratio comes from its
own run, which timed qiq again alongside the other language. PHP.md gives
the PHP column the other way round, as how many times longer PHP takes
(4.29× on average).

The reports have every table, the memory used, what each benchmark
exercises, how the versions differ and why each language is ahead where it
is:

- [GO.md](GO.md): qiq against Go, with the history of qiq's performance
  work.
- [RUST.md](RUST.md): qiq against Rust.
- [PHP.md](PHP.md): qiq against PHP.

## Machine

Intel i7-1165G7 (4 cores, 8 threads), Linux, on AC power and mostly idle.
Wall time is the median of 5 runs after a warm-up. qiq is a release build
with its default `--cpu x86-64`.

## Running

```sh
./build_qiq.sh        # bin/qiq/*, used by all three comparisons
./build_go.sh         # bin/go/* (GO=/path/to/go if go isn't on your PATH)
./build_rust.sh       # bin/rust/* (cargo build --release)
./run_go.py           # writes results_go.json
./run_rust.py         # writes results_rust.json
./run_php.py          # writes results_php.json
./make_chart.py       # redraws geomean.svg from the three results files
RUNS=10 ./run_go.py fib nbody   # more runs, or only some benchmarks
```

The sources are in `qiq/`, `go/`, `rust/` (one cargo project, a
binary per benchmark) and `php/`.
