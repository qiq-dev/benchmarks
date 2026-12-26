#!/usr/bin/env python3
"""Runs every benchmark in bin/qiq against php/<name>.php with OPcache and
its tracing JIT on, checks the outputs match, and reports wall time (median
and best of RUNS) and peak memory. Writes results_php.json.

    ./run_php.py              # all, 5 runs each
    RUNS=10 ./run_php.py fib  # more runs, or only some benchmarks
"""
import json, os, statistics, subprocess, sys, time

RUNS = int(os.environ.get("RUNS", "5"))
PHP = os.environ.get("PHP", "php")
here = os.path.dirname(os.path.abspath(__file__))
os.chdir(here)

MEM_FILE = "bin/.maxrss"
# memory_limit is off for both: sieve's bool array alone is about 1.6 GB.
BASE = [PHP, "-d", "memory_limit=-1"]
CONFIGS = {
    "qiq": lambda name: [f"bin/qiq/{name}"],
    # OPcache and its tracing JIT, which are off for the CLI by default.
    "php": lambda name: BASE + ["-d", "opcache.enable_cli=1", "-d", "opcache.jit=tracing",
                                "-d", "opcache.jit_buffer_size=256M", f"php/{name}.php"],
}

def run(command):
    start = time.perf_counter()
    proc = subprocess.run(["/usr/bin/time", "-f", "%M", "-o", MEM_FILE] + command,
                          stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    elapsed = time.perf_counter() - start
    if proc.returncode != 0:
        sys.exit(f"{' '.join(command)} failed with status {proc.returncode}: {proc.stderr.decode()}")
    with open(MEM_FILE) as f:
        kib = int(f.read().split()[-1])
    return elapsed, kib / 1024.0, proc.stdout

names = sorted(os.path.splitext(f)[0] for f in os.listdir("php") if f.endswith(".php"))
only = sys.argv[1:]
results = {}
for name in names:
    if only and name not in only:
        continue
    row, outputs = {}, {}
    for config, command in CONFIGS.items():
        run(command(name))  # warm-up
        times, mems = [], []
        for _ in range(RUNS):
            t, m, out = run(command(name))
            times.append(t); mems.append(m); outputs[config] = out
        row[config] = {"median": statistics.median(times), "best": min(times), "mem": max(mems)}
    row["match"] = outputs["qiq"] == outputs["php"]
    results[name] = row
    q, p = row["qiq"]["median"], row["php"]["median"]
    print(f"{name:14} qiq {q:7.3f}s  php {p:8.3f}s  php/qiq {p / q:6.1f}x  "
          f"mem {row['qiq']['mem']:7.1f} / {row['php']['mem']:7.1f} MiB  "
          f"{'ok' if row['match'] else 'OUTPUT DIFFERS'}", flush=True)

with open("results_php.json" if not only else "results_php.partial.json", "w") as f:
    json.dump(results, f, indent=2)
