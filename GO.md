# qiq vs Go benchmarks

Core-language benchmarks: no I/O beyond printing, no network or databases.
Each benchmark is written twice, in `qiq/` and `go/`, doing the same work and
printing a checksum; `run_go.py` checks that both print the same thing.

```sh
./build_qiq.sh    # builds bin/qiq/* (compile times in bin/compile_times_qiq.tsv)
./build_go.sh     # builds bin/go/* (compile times in bin/compile_times_go.tsv)
                  # GO=/path/to/go ./build_go.sh if go isn't on your PATH
./run_go.py       # 1 warm-up + 5 timed runs each; writes results_go.json
RUNS=10 ./run_go.py fib nbody   # more runs, or only some benchmarks
```

## Results (2026-12-28, qiq 1.1.0)

Intel i7-1165G7 (4 cores, 8 threads), Linux. qiq 1.1.0 (release build),
default `--cpu x86-64`; Go 1.27.5, default settings (GOMAXPROCS=8). Wall
time, median of 5 runs; peak resident memory from `/usr/bin/time`. The
machine was mostly idle (load average about 1.1–1.5), on AC power.

| Benchmark | What it exercises | qiq | Go | qiq ÷ Go | Memory qiq / Go (MiB) |
|---|---|---:|---:|---:|---:|
| regex | `preg_match_all`, `preg_replace` on 1.2 MB (PCRE2 JIT vs RE2) | 0.172 s | 1.215 s | **0.14×** | 18 / 11 |
| sort | `sort`, `usort` with a closure | 0.253 s | 0.913 s | **0.28×** | 137 / 109 |
| callbacks | `array_map`/`array_filter`/`array_reduce`, 1M ints | 0.063 s | 0.209 s | **0.30×** | 31 / 60 |
| json | `json_encode`/`json_decode` of 2000 objects, 200 times | 0.192 s | 0.445 s | **0.43×** | 4.6 / 8.8 |
| formatting | `sprintf` and f-string interpolation (Go: `fmt.Sprintf`) | 0.170 s | 0.342 s | **0.50×** | 0.3 / 7.8 |
| matmul | `double[][]`, nested loops | 0.319 s | 0.607 s | **0.53×** | 24 / 27 |
| string_search | `strpos` with an offset, in a loop | 0.007 s | 0.014 s | **0.53×** | 4.8 / 9.9 |
| fib | recursive calls | 0.595 s | 1.099 s | **0.54×** | 0.3 / 1.9 |
| tasks | channels, 100k spawned tasks (vs goroutines) | 0.108 s | 0.162 s | **0.67×** | 23 / 19 |
| nbody | double math on struct fields, the bodies side by side in an array | 0.598 s | 0.881 s | **0.68×** | 0.3 / 2.0 |
| collatz | int arithmetic, branches | 0.701 s | 1.006 s | **0.70×** | 0.3 / 1.9 |
| strings | concat, implode/explode, str_replace, upper | 0.325 s | 0.462 s | **0.70×** | 320 / 283 |
| maps_string | `map[string, int]`, `to_string` | 1.124 s | 1.576 s | **0.71×** | 48 / 77 |
| map_iteration | `foreach` over int- and string-key maps | 0.247 s | 0.345 s | **0.72×** | 26 / 20 |
| exceptions | throw and catch, 1 call in 4 fails (Go: error values) | 0.096 s | 0.131 s | **0.73×** | 0.3 / 8.4 |
| objects | 200k small structs in an array, updated in place | 0.064 s | 0.085 s | **0.75×** | 7.6 / 30 |
| generics | generic `Heap<T>`, `Pair<A, B>`, map/filter/reduce | 0.902 s | 1.175 s | **0.77×** | 95 / 141 |
| binarytrees | allocating/freeing small objects | 0.857 s | 1.058 s | **0.81×** | 24 / 36 |
| maps_int | `map[int, int]` insert/lookup/unset | 1.075 s | 1.214 s | **0.89×** | 92 / 97 |
| sieve | `bool[]` indexing | 0.861 s | 0.856 s | 1.01× | 95 / 98 |
| dispatch | interface method calls | 0.603 s | 0.597 s | 1.01× | 0.3 / 2.1 |
| closures | calling function values, captures | 0.877 s | 0.864 s | 1.02× | 0.3 / 1.9 |

Geometric mean of qiq ÷ Go: **0.60×** over all 22, and 0.60× for the 20
single-threaded ones (without tasks and string_search). qiq is faster on
19 of the 22, and level on closures, dispatch and sieve.

The averages of the earlier full runs, over all 22: 0.60× with qiq 1.0.0;
0.60× with qiq 0.12.0
(after non-null references); 0.64× after the two-ended usort merge; 0.63×
after the radix sort and field alias tags; 0.66× after quiet functions;
0.67× after guarding only the error paths; 0.69× after the 8-byte object
header; 0.70× after moving the class id into the header; 0.71× after the
slab allocator. Before that there were only 15 benchmarks (the seven
added later are callbacks, exceptions, formatting, json, map_iteration,
objects and regex), and their average was 0.83× after copied captures and short map keys, and 1.21×
after retain and release were inlined; the table between those two, with
rows rerun one at a time after each change, reached 0.89×. Before that:
1.35× (nbody 2.19×, dispatch 1.92×, generics 1.98×).

What changed since the previous full run, with qiq 1.0.0: qiq 1.1.0 adds
structs, value types stored inline, and nbody and objects use them now.
The Go versions changed to match: objects keeps a `[]Particle` of values
instead of `[]*Particle`, and nbody's bodies are values in a slice. The
average stays at 0.60×.

- objects, 0.75× → 0.75×: both got faster by about the same, qiq 0.087 s
  → 0.064 s and Go 0.117 s → 0.085 s, as each now has its particles side
  by side. qiq's peak memory went from 11 to 7.6 MiB, as a particle is 40
  bytes of fields with no object header or pointer.
- nbody, 0.69× → 0.68× (qiq 0.624 s → 0.598 s): its five bodies fit in
  the cache either way, so the layout matters little here.
- The other rows moved by run-to-run variation: by 5% or less, except
  tasks (0.76× → 0.67×, Go 0.146 s → 0.162 s) and binarytrees (0.75× →
  0.81×, Go 1.161 s → 1.058 s), where it was Go's time that moved.

Changes in the full run before that, with qiq 1.0.0: nothing in 1.0.0
aims at speed, and the average stayed at 0.60×.

- json, 0.50× → 0.44× (qiq 0.221 s → 0.201 s): the fix for the slowdown
  that came with non-null references, described below, landed after that
  run.
- The other rows moved by run-to-run variation: by 5% or less, except
  binarytrees (0.80× → 0.75×, Go 1.047 s → 1.161 s), tasks (0.68× →
  0.76×), generics (0.76× → 0.81×; qiq 0.964 s here, but 0.891 s in the
  Rust run just after, with the same executable), exceptions (0.67× →
  0.71×) and regex (0.16× → 0.14×).

string_search was 62× (0.769 s) before strpos was fixed; see the notes.

Changes in the full run before that, with qiq 0.12.0 (at commit 1dc4eed):

- The qiq versions count with `for` loops, now that qiq has them, as the
  Go versions do; they used `while` loops before. The executables are the
  same apart from the line numbers in their stack trace strings and three
  instructions in generics and maps_int that come out in a different
  order.
- Freed large blocks are kept for reuse, so a big array made in each
  round of a loop isn't faulted in again each time. callbacks, which makes
  1M-element arrays in each of its 20 rounds, went from 0.51× to 0.31×
  (0.105 s → 0.062 s); its peak memory went from 24 to 31 MiB.
- Non-null references: a property that can't be null isn't checked for
  null when it's read. Against the build before that work (70757b6, with
  the large blocks), runs alternated: objects took 5% less time, nbody and
  generics 3% less; the others were within 1%.
- json got slower, 0.46× → 0.50× (17% against that build, runs
  alternated), for two reasons that came with non-null references: the C
  compiler stopped specialising json.c's append for one byte (a comma or
  a brace), as the encoder grew, so each one called `memcpy`; and an array
  property without a default (`string[] tags`) now starts as an empty
  array, which `json_decode` made for each object before the decoded
  array replaced it, and `new` made even when the constructor sets it.
  Both are fixed since this run: json.c's appends are always inlined, `new`
  leaves out the defaults a constructor sets first (a promoted parameter,
  say), and `json_decode` stores defaults only for the properties the JSON
  leaves out. Against the build before non-null references, runs
  alternated: json within 1% (encoding alone 7% faster), and `new` of a
  class with a `string[]` promoted parameter within 4%, where it had taken
  2.2× as long. json's row, rerun on its own with the fix (at a load
  average of about 6): qiq 0.195 s, Go 0.450 s, 0.43×.
- The other rows moved mostly because this run's machine was quieter: Go
  was 3–10% faster on most rows too. generics (0.92× → 0.76×) and nbody
  (0.77× → 0.70×) are mostly that: the build changes gave them 3% each.

Changes in the full run before that, after the two-ended usort merge:

- `usort` merges each pair of runs from both ends at once, the smallest
  elements from the front and the largest from the back, and two pairs in
  the same loop, so the CPU has four independent chains of comparisons to
  overlap instead of one. Each merge step waited on the one before, about
  9 cycles an element with this benchmark's comparison. It starts from
  runs of four sorted without branches, instead of an insertion sort of
  runs of 12, and a comparison that contradicts itself still gives each
  element once. sort went from 0.36× to 0.27× (0.32 s → 0.25 s against the
  previous build, runs alternated; its `usort` of 2M ints from 0.21 s to
  about 0.14 s). Sorting objects by a field gains most, as the CPU waits on
  several cache misses at once: 2M shuffled objects took 3.9 s before and
  1.45 s now, in a C test of the same code. Sorted and reversed input are
  13–15% slower. Only sort calls `usort`; the other rows
  moved by run-to-run variation, by about 5% or less except exceptions
  (0.68× → 0.75×, qiq 0.093 s → 0.100 s, the same executable), nbody
  (0.73× → 0.77×, qiq 0.659 s → 0.702 s, the same executable) and
  string_search (7 ms against 12–13 ms). So the average over all 22 was
  0.64×, against 0.63× in the run before, though sort alone would have
  lowered it.

Changes in the full run before that, after the radix sort and field alias
tags:

- `sort` and `rsort` of 256 or more ints or doubles use an LSD radix sort,
  a byte at a time, instead of a merge sort, which mispredicted about half
  its comparisons on random data. A byte that's the same in every value is
  skipped, so ints below 2^31 take 4 passes. It gives the merge sort's
  order exactly: equal values, and -0.0 and 0.0, keep their order, and
  arrays with a NaN (unordered) still use the merge sort. sort went from
  0.63× to 0.36× (0.74 s → 0.39 s against the previous build, runs
  alternated); what's left is mostly its `usort` half.
- Each field has an alias analysis tag of its own (the class that
  declares it, and its slot), so LLVM knows a store to one field (`b->vx`)
  can't change another (`c->mass`), and keeps the second in a register
  instead of reloading it after each store, as Rust can with `&mut`. Fields
  are also different memory from arrays' lengths and elements. nbody went
  from 0.89× to 0.73× (0.80 s → 0.66 s against the previous build); regex's
  executable changed too (its standard library code reads fields), with no
  change in time, and no other benchmark's did.
- Calls to the math functions that can't throw (`sqrt`, `floor`, the
  trigonometric functions, and the like; not `log`, which throws for a bad
  base) skip the exception check: nbody's inner loop had one after `sqrt`.
  About 2% of nbody's time.

Changes in the full run before that:

- Quiet functions: a free function that only works with ints, doubles and
  bools and can't throw (arithmetic that can't fail, so no int `/` or `%`;
  comparisons, branches, loops, math functions such as `sqrt`; and calls to
  functions like it, itself included) is found before any code is emitted,
  as quiet methods are, and a call to it skips the exception check. fib's
  `fib(n - 1) + fib(n - 2)` then has nothing after its second call but the
  add, so LLVM turns that call into a loop: each call makes one real
  recursive call instead of two, as in Rust's and Go's versions of the same
  code. fib went from 0.90× to 0.55× (1.01 s → 0.59 s against the previous
  build, runs alternated; Rust takes 0.57 s). No other benchmark's
  executable changed.

Changes in the full run before that one:

- Runtime functions called per element or per character set up the
  exception guard (a setjmp) only when they're about to throw: `len()` of
  a string, array or map, `text[i]` and `foreach` over a string, string
  slices and comparisons, `substr`, `str_contains`, `str_ends_with`,
  `strcmp`, `ord`, `chr`, and the checks at the start of a `foreach` over
  an array or map and at each of a map's entries. Each has an unguarded
  fast path, and hands anything else, every error included, to its
  original guarded body, so the errors and their messages are unchanged.
  Against the previous build, runs alternated: map_iteration took 29% less
  time, string_search 12%, exceptions 11%, strings and tasks 5%. In this
  run string_search's row moved the other way (7 ms → 9 ms, Go 12 → 13
  ms): at that size a millisecond is noise. binarytrees (0.79× → 0.73×)
  and tasks (0.85× → 0.80×) moved mostly because Go was slower this time.
- A `foreach` lets go of what it holds (the collection, the key and value
  when it couldn't borrow them, an `Iterable`'s iterator, and the body's
  variables) when the loop ends, instead of when the function returns,
  which at the top level was only at exit. 12 of the 22 executables came
  out byte-for-byte the same; the others were within noise.

Changes in the full runs before that:

- An object's header is 8 bytes instead of 16: its reference count and a
  kind word, which holds its class id, its block's size class and the
  cycle collector's bits. Strings, arrays and maps keep a 16-byte header
  (a string's hash for maps, and their flags) whose last 8 bytes are the
  same two words, so the runtime finds any value's count and kind in the
  8 bytes before it, and tells an object from the rest by the kind's low
  bits (three ids at the top of the range mean string, array and map).
  Every value's kind word has the same top bits, which a freed value's
  kind lacks, so a use after free is still caught in retain and release.
  A Particle in objects takes 48 bytes, as in Go, and a binarytrees node
  24. Against the previous build, runs alternated: objects took 25% less
  time (its 200k particles now fit in the CPU's 12 MB cache, as Go's do),
  binarytrees, generics and exceptions about 6% less; formatting about 5%
  more, with code in its loop that differs only in header offsets (most
  likely placement, as before); the rest within ±1.5%. A first version
  kept the cycle collector's bits in the flags word for strings, arrays
  and maps; the inlined release then had to choose between two words, and
  channels (tasks) were 11% slower, so they moved into the kind word for
  every value. Peak memory: objects 12.7 → 11.1 MiB, binarytrees 33 →
  25 MiB, generics 101 → 95 MiB, tasks 25 → 23 MiB.

Earlier full runs:

- An object's class id is in its header, not in an 8-byte first field:
  the header's 32-bit `hash`, which only strings use (for map keys),
  shares its place with the class id, so every object is 8 bytes smaller.
  Dispatch, `instanceof`, `catch` and `::class` read it 12 bytes before
  the object. The slab allocator's size classes are now 8 bytes apart
  instead of 16, so the saving shows: a Particle in objects takes 56
  bytes instead of 64, and a binarytrees node 32 instead of 48. Against
  the previous build, runs alternated: objects took 19% less time,
  binarytrees 17%, generics 5%; fib 12% (its code is the same, so that's
  where it landed, as below); formatting was about 3% slower, with
  identical code in its loop and runtime functions apart from addresses,
  so most likely placement as well; the rest were within ±2%. Peak
  memory: objects 14.2 → 12.7 MiB, binarytrees 49 → 33 MiB.

- Slab allocator: small blocks (up to 256 bytes, header included) are
  carved from 256 KB chunks in size classes of exactly 16 bytes (now 8), instead
  of coming from musl's malloc rounded up to fill its chunks (which keep 4
  bytes of their own beside each block); freed ones go on their class's
  list as before, and are no longer handed back to malloc once the lists
  hold 64 MB. A Particle in objects takes 64 bytes instead of 80, so more
  of them fit in the cache. An array's elements, once it outgrows the
  space it was made with, use the same blocks: before, they came from
  malloc, and with qiq's own blocks no longer in musl's heap, musl was slow
  to allocate and free them (tasks' ping-pong pushes onto and pops off an
  empty array for each message). Against the previous build, runs
  alternated: objects took 23% less time, strings 16%, tasks 15%,
  exceptions 16%, binarytrees 8%; the rest were within noise (json 3%
  slower and dispatch 4%, at a load average of about 3; fib below).
  Peak memory: objects 17.9 → 13.9 MiB, binarytrees 53 → 49 MiB.
- `a + b` on two strings only sets up the runtime's exception guard (a
  setjmp) when one is null, and an f-string or a `+` chain of three or
  more pieces makes one string instead of one per `+` (see formatting in
  the notes). strings went from 0.83× to 0.68× with these and the
  slab allocator.
- fib went from 0.81× to 1.02× with no change to its code: its machine
  code is identical, at an address 32 bytes lower (the runtime linked in
  before it changed size), which moves its loop within the cache line. Run
  against the previous build, it's consistently about 12% slower; such
  shifts come and go with unrelated changes (the next change moved it
  back: 0.90×).

Earlier changes, since the full run before that:

- Copied captures: a captured variable that nothing assigns once it's
  bound (a parameter, or a variable declared once at the top of a
  function and never assigned, including by any closure) is copied into
  the closure instead of being shared through a cell of its own. Each
  `spawn(fn() => k * 2)` in tasks made three cells (for `k`, and for
  `spawn`'s `task` and `body`); now none.
- A task's list of waiting fibers is made when the first one waits,
  instead of twice per task (once when it's made, once when it ends).
  With copied captures, a task makes 3 allocations instead of 8: tasks
  went from 1.29× to 1.02×, and its memory from 52 to 32 MiB. A million
  tasks spawned and then awaited: 1.0 s to 0.53 s, 536 to 326 MB.
- Short map keys: a string or char key of up to 7 bytes is copied into its
  map entry (in what was padding), so a search compares the probe with the
  copy instead of reading the stored string, a cache miss in a large map.
  maps_string's keys (`w0` to `w599999`) all fit: it went from 1.11× to
  0.72×. Longer keys are compared as before (a variant with 13-byte keys
  ran in the same time).

- Borrowed locals: a local or foreach value read from an array, map or
  field skips retain/release when the code using it can't make the
  collection let go of it. nbody went from 1.23× to 0.93×.
- Frozen fields: binarytrees' `Node` fields are set only by its
  constructor, so the compiler leaves `Node` untracked by the cycle
  collector. Before, nearly every node was listed as a possible cycle root
  and freed in batches when the collector ran.
- A larger free-block cache: up to 64 MB in all instead of 256 KB per block
  size, so those batches no longer go back through musl's malloc and free.
  With frozen fields, binarytrees went from 3.34× to 1.43×, and its peak
  memory fell from 61 to 53 MiB.

- Fibers get their stacks when they first run, not when they're spawned:
  tasks went from 6.55× to 1.29× (its row was rerun on its own after the change). It
  spawns 100k tasks before awaiting any, and each used to get its own 1 MiB
  stack mapping (mmap, mprotect, a page fault, munmap); now the few that
  run at a time take turns with pooled stacks, and peak memory fell from
  443 to 52 MiB.

- Closure calls and `array[] = value`: the null check before a call through
  a function value and the common case of a push (an array with room) are
  inlined, instead of each being a runtime call that also did a setjmp; and
  a closure's code pointer is marked as never changing, so LLVM calls (and
  inlines) the closure directly when it knows which one it has. generics
  went from 1.70× to 1.07× (map/filter/reduce's closures are now inlined),
  closures from 1.10× to 1.02× (both rows rerun on their own).

- Swaps: `T held = a[i]; a[i] = a[j]; a[j] = held;` with `held` unused
  after is done as two loads and two stores, with no reference counting.
  generics went from 1.07× to 1.01× (rerun on its own): its Pair heap's
  sift loop now only counts the two arguments it passes to `compare`.

- Maps: lookups, inserts and removals are inlined instead of being guarded
  runtime calls (a setjmp each), with code of their own for int keys; the
  map remembers its last search, so `m[k] = (m[k] ?? 0) + 1` and
  `map_key_exists(m, k)` then `m[k]` search once (for a string key the map
  holds the string meanwhile, so its address can't be reused); and each
  index slot keeps 32 bits of its key's hash, so a search for a missing key
  rarely reads entries. maps_int went from 1.60× to 0.88×, maps_string from
  1.15× to 1.11× (both rows rerun on their own). The index's slots doubled,
  so maps take more memory: maps_int 76 → 92 MiB (Go 96), maps_string
  46 → 54 MiB (Go 77). Most of maps_string's time is cache misses on 600k
  keys in random order: the index, the entry, and the key's text.

- usort is inlined at each call: the runtime's stable merge sort became an
  always-inline bottom-up one, so each `usort` call compiles its own copy
  with its comparison as a constant, and a comparison written in place is
  called directly and inlined. It sorts a copy of the array's values rather
  than indexes into the original, so a comparison that changes the array
  can't make it read freed memory. sort went from 1.14× to 0.63× (rerun on
  its own); its `usort` half went from 0.71 s to 0.25 s (Go 0.49 s).

- Quiet methods: a method that can't throw, run other code, or store or
  let go of a reference (it only computes numbers and bools from its
  parameters and its own fields, and stores numbers and bools in them) is
  found before any code is emitted. A call that can only reach quiet
  methods, whichever class the object is, skips the exception check after
  it, and doesn't stop a foreach value or local from being borrowed.
  dispatch went from 1.16× to 0.99× (rerun on its own): its loop now does
  no reference counting, and checks only for a null shape. No other
  benchmark's executable changed.

- Cheaper objects, three changes:
  - `new` is inlined: a block from the free-block cache, with the header
    written at once and the fields zeroed, and the cycle-tracking flag
    worked out when compiling instead of with a strchr at run time.
  - A constructor that only stores its parameters in fields
    (`this->left = left;`, or promoted parameters) is done in place: a
    temporary argument, such as `make(depth - 1)`'s result, moves into its
    field, instead of being retained for the constructor and then let go
    of by the caller.
  - A function that can't let go of anything it's given (it stores no
    references and calls only functions like it) gets arguments read
    from objects without a reference of their own: `check(node->left)`
    no longer retains and releases each node.

  binarytrees went from 1.43× to 1.02× (rerun on its own, with the machine
  under load, which slows Go's multi-threaded garbage collector more than
  qiq). Run against the previous build, it took 25% less time; the other
  benchmarks were within noise.

Measured one change at a time (each benchmark built with the compiler
before and after, runs alternated), nothing else moved by more than noise.
Between full runs, sort (1.04× → 1.14×) and tasks (5.19× → 6.55×, with Go
0.163 s → 0.137 s) moved too, which is run-to-run variation: their A/B runs
showed 1.00× for both changes.

Executables, with qiq 1.1.0: qiq 67–150 KB (regex 809 KB, with PCRE2), Go
2.3–3.9 MB. Compile, the median of three builds of each program: qiq
0.43–0.94 s (fib to json); Go 0.12–0.16 s. Go's build cache serves its
standard library, compiled already, while qiq optimizes its runtime with
each program, so the compile times aren't comparable.

## Notes

- **exceptions** compares unlike things on purpose: qiq throws (an
  exception object, its message, where it was thrown, and unwinding two
  calls), while Go returns error values, its usual way to report a
  failure. It was 7.07× Go (0.943 s): each function the exception passed
  through made its trace's "caller (file:line)" frame with two `snprintf`s
  and an allocation. The compiler now writes each frame as a string
  constant, as everything in it is known where the call is, so a throw
  only creates the exception and pushes constants onto its trace.
- **json** was 2.82× Go (1.325 s) before a rewrite of the hot paths in
  json.c: doubles are formatted with at most two `snprintf`s (most
  with none) instead of up to 17 `snprintf`/`strtod` rounds; each class's
  field list is parsed once instead of at every object; the path for error
  messages is kept as a list and written only for an error, instead of
  with an `snprintf` at every key and element; keys and strings without
  escapes are read in place; and numbers are read without `strtod` or
  `strtoll` where that's exact. Go's encoding/json works by reflection.
  This run's load average was about 2.7.
- **objects**: the loop itself is as tight as Go's (no reference counting,
  and the position update is vectorised); the gap was memory. It was 1.74×
  when a particle took 80 bytes (a 64-byte object in a malloc chunk): 200k
  of them (16 MB) didn't fit in this CPU's 12 MB L3 cache, while Go's 48
  bytes each (9.6 MB) do. The slab allocator packed them at 64 bytes (12.8
  MB), 1.33×; with the class id in the header and 8-byte size classes, 56
  bytes (11.2 MB), 1.10×; with an 8-byte header, 48 bytes, as in Go, and
  0.83×. The 1.10× was a cache effect: with the same work spread over
  more or fewer particles, qiq was 8–13% faster than Go when both fit in
  the cache, level when neither did, and slower only between 160k and
  320k, where Go's did and qiq's didn't. Go kept
  `[]*Particle`, pointers, as qiq's arrays held references. Since qiq 1.1.0
  the particles are structs, side by side in the array, and Go's version
  uses a `[]Particle` of values: 0.75× (qiq 0.064 s, 7.6 MiB).
- **formatting** was 1.40× Go (0.498 s). An f-string, and a `+` chain of
  three or more pieces of text with a literal as its first or second
  part, now makes one string: a single runtime
  call measures the parts, allocates once, and writes ints straight into
  the result, instead of a new string for each `+` and each int (8
  allocations for this benchmark's f-string, now 1). `sprintf` builds its
  output in a stack buffer instead of a malloc'd one, and writes `%.Nf`
  itself where that's exact (at most 9 decimals, not near a tie), instead
  of with glibc's `snprintf`, which is exact but about 4× slower.
- **regex**: PCRE2 with its JIT, against Go's RE2, a different design that
  guarantees linear time; the comparison is of the engines more than the
  languages.
- **callbacks**: Go's Map/Filter/Reduce are written here as qiq's are (append
  to a new slice, calling a function value), since Go has none built in.

- **string_search** was quadratic in qiq: each `strpos(haystack, needle,
  offset)` counted every character of the haystack and walked from its start
  to the offset, and finding a position scanned the rest of the string's
  ASCII. Finding all 50k matches in an 11 MB string took 140 s (Go: 0.11 s);
  since the fix, 0.07 s. The same position cache now serves `len()`,
  `text[i]`, `foreach`, slices and `substr`, so loops over a string's
  characters are linear too (a 1M-character `text[i]` loop: 247 s, now 0.03 s).
- **tasks**: qiq runs tasks on one thread; Go spreads goroutines over 8. All
  100k tasks exist at once (none runs until main waits), but a fiber gets a
  stack only when it runs, so the few that run at a time share pooled stacks.
  The rest of qiq's 23 MiB is each waiting task's objects: its fiber
  (about 80 bytes), Task (10 fields), and two closures, its body and the
  one spawn runs it in; Go's goroutine with its channel is about 200 bytes.
- **binarytrees**: qiq frees each object with reference counting as it goes,
  and allocates each node from its free-block cache (inlined); Go allocates
  by bumping a pointer, and its GC runs concurrently on other cores. A node
  takes 24 bytes in qiq (8-byte header and two fields), 16 bytes in Go.
- Go maps are unordered; qiq maps keep insertion order, which costs some time
  and memory.
- Both languages bounds-check array indexing.
