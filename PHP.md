# qiq vs PHP benchmarks

The same 22 core-language benchmarks as [GO.md](GO.md)'s comparison
with Go, written a third time in PHP, in `php/`. Each prints the same checksum
as its qiq version; `run_php.py` checks that.

```sh
./build_qiq.sh             # builds bin/qiq/*
./run_php.py               # 1 warm-up + 5 timed runs each; writes results_php.json
RUNS=10 ./run_php.py fib   # more runs, or only some benchmarks
```

## Results (2026-12-26, qiq 1.0.0)

Intel i7-1165G7 (4 cores, 8 threads), Linux, on AC power, load average about
1.1–1.2. qiq 1.0.0 (release build), default `--cpu x86-64`. PHP 8.3.6 (CLI, NTS)
with OPcache and its tracing JIT turned on, which are off for the CLI by
default:

```sh
php -d memory_limit=-1 -d opcache.enable_cli=1 -d opcache.jit=tracing \
    -d opcache.jit_buffer_size=256M php/<name>.php
```

Wall time, median of 5 runs after a warm-up; peak resident memory from
`/usr/bin/time`. **PHP ÷ qiq** is how many times longer PHP took: above 1×,
qiq is faster; below 1× (in bold), PHP is.

| Benchmark | What it exercises | qiq | PHP + JIT | PHP ÷ qiq | Memory qiq / PHP (MiB) |
|---|---|---:|---:|---:|---:|
| callbacks | `array_map`/`array_filter`/`array_reduce`, 1M ints | 0.062 s | 1.272 s | 20.5× | 31 / 86 |
| nbody | float math on object fields | 0.635 s | 12.357 s | 19.5× | 0.3 / 31 |
| matmul | nested float arrays, nested loops | 0.315 s | 4.711 s | 14.9× | 24 / 78 |
| objects | 200k small objects in an array, updated in place | 0.089 s | 1.084 s | 12.2× | 11 / 64 |
| sort | `sort`, `usort` with a closure | 0.254 s | 2.693 s | 10.6× | 137 / 498 |
| tasks | channels, 100k spawned tasks (PHP: Fibers) | 0.112 s | 1.060 s | 9.5× | 23 / 266 |
| dispatch | interface method calls | 0.593 s | 5.548 s | 9.4× | 0.3 / 32 |
| binarytrees | allocating/freeing small objects | 0.840 s | 7.343 s | 8.7× | 24 / 124 |
| fib | recursive calls | 0.595 s | 3.765 s | 6.3× | 0.3 / 31 |
| generics | a heap with a comparison closure, map/filter/reduce (PHP: no type parameters) | 0.896 s | 5.297 s | 5.9× | 95 / 249 |
| collatz | int arithmetic, branches | 0.701 s | 3.338 s | 4.8× | 0.3 / 31 |
| sieve | `bool` array indexing | 0.866 s | 3.782 s | 4.4× | 95 / 1,557 |
| exceptions | throw and catch, 1 call in 4 fails | 0.094 s | 0.392 s | 4.2× | 0.3 / 32 |
| string_search | `strpos` with an offset, in a loop | 0.007 s | 0.024 s | 3.6× | 4.8 / 39 |
| closures | calling function values, captures | 0.869 s | 2.693 s | 3.1× | 0.3 / 31 |
| json | `json_encode`/`json_decode` of 2000 objects, 200 times | 0.187 s | 0.351 s | 1.9× | 4.6 / 35 |
| formatting | `sprintf` and string interpolation | 0.170 s | 0.298 s | 1.7× | 0.3 / 31 |
| maps_string | string-keyed map, int-to-string keys | 1.103 s | 1.680 s | 1.5× | 48 / 83 |
| strings | concat, implode/explode, str_replace, upper | 0.322 s | 0.407 s | 1.3× | 320 / 464 |
| map_iteration | `foreach` over int- and string-key maps | 0.252 s | 0.281 s | 1.1× | 26 / 55 |
| maps_int | int-keyed map insert/lookup/unset | 1.086 s | 0.822 s | **0.76×** | 92 / 110 |
| regex | `preg_match_all`, `preg_replace` on 1.2 MB (both PCRE2 with JIT) | 0.178 s | 0.089 s | **0.50×** | 18 / 43 |

Geometric mean of PHP ÷ qiq: **4.22×** over all 22. qiq is faster on 20
of the 22; PHP is ahead on maps_int and regex.

The previous run (2026-12-24, with qiq 0.11.0) gave 3.83×. PHP's times
moved by 7% or less; qiq got faster since, from the work described in
[GO.md](GO.md): sort 0.576 s → 0.254 s (the radix sort and the two-ended
usort merge), fib 1.003 s → 0.595 s (quiet functions), nbody 0.822 s →
0.635 s (field alias tags), callbacks 0.098 s → 0.062 s (large blocks kept
for reuse), and generics 1.030 s → 0.896 s.

## Where PHP is close or ahead

- **maps_int (PHP faster, 0.76×)**: PHP's arrays, written in
  C, beat qiq's maps here. Its keys are the ints 0 to 1,999,999, and a PHP array
  with int keys uses the int itself as the hash, with entries of just a value,
  a key and a link. qiq's maps keep insertion order too (as PHP's do), and an
  index slot holds a 32-bit hash besides the entry's position. Go was 1.12×
  slower than qiq here, so this is something PHP's arrays do unusually well.
- **regex (PHP faster, 0.50×)**: both use PCRE2 with its JIT, so this
  compares how each calls it. Both make every match's string (PHP into
  `$matches`, qiq as the returned array). PHP keeps each compiled pattern in
  a cache between calls. Why qiq is twice as slow hasn't been measured yet:
  likely places are compiling the pattern at every call, UTF-8 checks of the
  1.2 MB subject, and how the match strings are made.
- **map_iteration, strings, maps_string, formatting, json (1.1–1.9×)**: most
  of the time is in PHP's built-in functions and its array and string code,
  written in C, not in PHP code that the JIT compiles.

## Where qiq is furthest ahead

- **nbody, matmul (20×, 15×)**: float math in tight loops. qiq
  keeps doubles unboxed, in registers and in plain `double` arrays; PHP's JIT
  still works with tagged values (each a 16-byte zval), and checks the types
  it can't prove at every array element and property.
- **callbacks, objects (21×, 12×)**: calls to small closures from
  `array_map`/`array_filter`, and object fields read and written in a loop.
  qiq compiles them to native calls and plain loads and stores at fixed
  offsets; PHP calls each closure through its VM, and each typed property
  write checks its type.
- **tasks (9.5×)**: PHP has no tasks or channels, so `php/tasks.php`
  carries a small scheduler written in PHP on its Fibers (a run queue, buffered
  and unbuffered channels, awaitable tasks). It's one thread, as qiq's tasks
  are; most of its time is that scheduler's PHP code.

## How the PHP versions differ

Each follows its qiq version line by line, in ordinary modern PHP: typed
properties and parameters, constructor promotion, `declare(strict_types=1)`,
and `final` classes. Where PHP lacks what qiq has:

- **generics**: the same `Heap`, `Pair` and map/filter/reduce code, without
  type parameters (PHP has none): `mixed` and `Closure` stand in.
- **json**: `json_decode` makes `stdClass` objects, since PHP can't decode
  into a class; qiq decodes into `Order` objects, checking each field's type.
- **exceptions**: the class is `ParseFailure`, as `ParseError` is built into
  PHP.
- **arrays**: PHP's arrays are values, so where qiq keeps a reference to a
  row or a field's array and changes it (matmul's rows, the heap's items),
  the PHP version takes a reference (`&`).
- **sieve**: a 100M-element `bool` array takes about 1.6 GB in PHP (each
  element is a 16-byte zval), against qiq's 95 MiB, so `memory_limit` is off
  for every PHP run.
- **collatz**: `$x >> 1` for qiq's `x / 2` (on an even, positive `x`), since
  `/` in PHP can give a float.

## Notes

- PHP's memory floor is about 31 MiB, mostly OPcache's shared memory and the
  JIT buffer; qiq's is 0.3 MiB.
- PHP's times include compiling its script, as OPcache doesn't keep code
  between CLI processes; qiq's binaries are compiled beforehand by
  `build_qiq.sh`.
- Without the JIT (PHP as installed), the three benchmarks timed before the
  run was switched to the JIT took: binarytrees 8.77 s, callbacks 1.47 s,
  closures 7.39 s (10.6×, 15.0× and 8.4× qiq 0.11.0). The JIT helped closures most
  (2.7×) and the other two little: their time is in allocation and in calls
  to built-in functions.
- Executables: qiq 67–143 KB (regex 805 KB, with PCRE2); PHP needs its interpreter (about 6 MB, plus
  extensions).
