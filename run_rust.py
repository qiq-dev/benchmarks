#!/usr/bin/env python3
"""Runs every benchmark in bin/qiq against bin/rust (built by build_rust.sh),
checks the outputs match, and reports wall time (median and best of RUNS)
and peak memory. Writes results_rust.json.

    ./run_rust.py              # all, 5 runs each
    RUNS=10 ./run_rust.py fib  # more runs, or only some benchmarks
"""
import json, os, statistics, subprocess, sys, time

RUNS = int(os.environ.get("RUNS", "5"))
here = os.path.dirname(os.path.abspath(__file__))
os.chdir(here)

MEM_FILE = "bin/.maxrss"
CONFIGS = {
    "qiq": lambda name: [f"bin/qiq/{name}"],
    "rust": lambda name: [f"bin/rust/{name}"],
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

names = sorted(os.path.splitext(f)[0] for f in os.listdir("rust/src/bin") if f.endswith(".rs"))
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
        row[config] = {"median": statistics.median(times), "best": min(times), "mem": max(mems),
                       "size": os.path.getsize(command(name)[0]) / 1024.0}
    row["match"] = outputs["qiq"] == outputs["rust"]
    results[name] = row
    q, r = row["qiq"]["median"], row["rust"]["median"]
    print(f"{name:14} qiq {q:7.3f}s  rust {r:7.3f}s  qiq/rust {q / r:6.2f}x  "
          f"mem {row['qiq']['mem']:7.1f} / {row['rust']['mem']:7.1f} MiB  "
          f"{'ok' if row['match'] else 'OUTPUT DIFFERS'}", flush=True)

with open("results_rust.json" if not only else "results_rust.partial.json", "w") as f:
    json.dump(results, f, indent=2)
