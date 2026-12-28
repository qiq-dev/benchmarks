# qiq vs PHP benchmarks

The same 22 core-language benchmarks as [GO.md](GO.md)'s comparison
with Go, written a third time in PHP, in `php/`. Each prints the same checksum
as its qiq version; `run_php.py` checks that.

```sh
./build_qiq.sh             # builds bin/qiq/*
./run_php.py               # 1 warm-up + 5 timed runs each; writes results_php.json
RUNS=10 ./run_php.py fib   # more runs, or only some benchmarks
```

## Results (2026-12-28, qiq 1.1.0)

Intel i7-1165G7 (4 cores, 8 threads), Linux, on AC power, load average about
1.1–1.2. qiq 1.1.0 (release build), default `--cpu x86-64`. PHP 8.3.6 (CLI, NTS)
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
| callbacks | `array_map`/`array_filter`/`array_reduce`, 1M ints | 0.063 s | 1.252 s | 20.0× | 31 / 86 |
| nbody | float math on struct fields (PHP: objects) | 0.623 s | 12.392 s | 19.9× | 0.3 / 31 |
| objects | 200k small structs in an array, updated in place (PHP: objects) | 0.063 s | 1.064 s | 17.0× | 7.6 / 63 |
| matmul | nested float arrays, nested loops | 0.313 s | 4.694 s | 15.0× | 24 / 78 |
| sort | `sort`, `usort` with a closure | 0.252 s | 2.702 s | 10.7× | 137 / 498 |
| tasks | channels, 100k spawned tasks (PHP: Fibers) | 0.105 s | 1.048 s | 10.0× | 23 / 266 |
| dispatch | interface method calls | 0.593 s | 5.478 s | 9.2× | 0.3 / 31 |
| binarytrees | allocating/freeing small objects | 0.871 s | 7.303 s | 8.4× | 24 / 124 |
| fib | recursive calls | 0.604 s | 3.774 s | 6.2× | 0.3 / 31 |
| generics | a heap with a comparison closure, map/filter/reduce (PHP: no type parameters) | 0.902 s | 5.319 s | 5.9× | 95 / 248 |
| collatz | int arithmetic, branches | 0.699 s | 3.405 s | 4.9× | 0.3 / 31 |
| sieve | `bool` array indexing | 0.856 s | 3.804 s | 4.4× | 95 / 1,557 |
| exceptions | throw and catch, 1 call in 4 fails | 0.097 s | 0.390 s | 4.0× | 0.3 / 31 |
| string_search | `strpos` with an offset, in a loop | 0.006 s | 0.024 s | 3.8× | 4.8 / 39 |
| closures | calling function values, captures | 0.870 s | 2.672 s | 3.1× | 0.3 / 31 |
| json | `json_encode`/`json_decode` of 2000 objects, 200 times | 0.191 s | 0.344 s | 1.8× | 4.6 / 35 |
| formatting | `sprintf` and string interpolation | 0.171 s | 0.300 s | 1.8× | 0.3 / 31 |
| maps_string | string-keyed map, int-to-string keys | 1.116 s | 1.688 s | 1.5× | 48 / 83 |
| strings | concat, implode/explode, str_replace, upper | 0.328 s | 0.406 s | 1.2× | 320 / 464 |
| map_iteration | `foreach` over int- and string-key maps | 0.247 s | 0.288 s | 1.2× | 26 / 55 |
| maps_int | int-keyed map insert/lookup/unset | 1.078 s | 0.820 s | **0.76×** | 92 / 110 |
| regex | `preg_match_all`, `preg_replace` on 1.2 MB (both PCRE2 with JIT) | 0.174 s | 0.089 s | **0.51×** | 18 / 42 |

Geometric mean of PHP ÷ qiq: **4.29×** over all 22. qiq is faster on 20
of the 22; PHP is ahead on maps_int and regex.

The previous run (2026-12-26, with qiq 1.0.0) gave 4.22×. Since then,
objects went from 12.2× to 17.0× (qiq 0.089 s → 0.063 s), as qiq 1.1.0's
structs keep its particles side by side in the array; nbody uses structs
too, and moved by 2% (19.5× → 19.9×). The other rows moved by 5% or less.

The run before that (2026-12-24, with qiq 0.11.0) gave 3.83×. PHP's times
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
- **regex (PHP faster, 0.51×)**: both use PCRE2 with its JIT, so this
  compares how each calls it. Both make every match's string (PHP into
  `$matches`, qiq as the returned array). PHP keeps each compiled pattern in
  a cache between calls. Why qiq is twice as slow hasn't been measured yet:
  likely places are compiling the pattern at every call, UTF-8 checks of the
  1.2 MB subject, and how the match strings are made.
- **map_iteration, strings, maps_string, formatting, json (1.2–1.8×)**: most
  of the time is in PHP's built-in functions and its array and string code,
  written in C, not in PHP code that the JIT compiles.

## Where qiq is furthest ahead

- **nbody, matmul (20×, 15×)**: float math in tight loops. qiq
  keeps doubles unboxed, in registers and in plain `double` arrays; PHP's JIT
  still works with tagged values (each a 16-byte zval), and checks the types
  it can't prove at every array element and property.
- **callbacks, objects (20×, 17×)**: calls to small closures from
  `array_map`/`array_filter`, and fields read and written in a loop. qiq
  compiles them to native calls and plain loads and stores at fixed
  offsets, in objects' case into structs side by side in the array; PHP
  calls each closure through its VM, keeps each particle as an object, and
  checks each typed property write's type.
- **tasks (10×)**: PHP has no tasks or channels, so `php/tasks.php`
  carries a small scheduler written in PHP on its Fibers (a run queue, buffered
  and unbuffered channels, awaitable tasks). It's one thread, as qiq's tasks
  are; most of its time is that scheduler's PHP code.

## How the PHP versions differ

Each follows its qiq version line by line, in ordinary modern PHP: typed
properties and parameters, constructor promotion, `declare(strict_types=1)`,
and `final` classes. Where PHP lacks what qiq has:

- **structs**: PHP has none, so nbody's bodies and objects' particles are
  objects of final classes. Neither benchmark copies one, so the results
  are the same.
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
- Executables: qiq 67–150 KB (regex 809 KB, with PCRE2); PHP needs its interpreter (about 6 MB, plus
  extensions).
