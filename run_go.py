#!/usr/bin/env python3
"""Runs every benchmark in bin/qiq and bin/go, checks their outputs match,
and reports wall time (median and best of RUNS) and peak memory. Writes
results_go.json."""
import json, os, statistics, subprocess, sys, time

RUNS = int(os.environ.get("RUNS", "5"))
here = os.path.dirname(os.path.abspath(__file__))
os.chdir(here)

MEM_FILE = "bin/.maxrss"

def run(path):
    # /usr/bin/time reports the program's own peak memory (resident set);
    # the harness's would otherwise be counted, since it forks the program.
    start = time.perf_counter()
    proc = subprocess.run(["/usr/bin/time", "-f", "%M", "-o", MEM_FILE, path], stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    elapsed = time.perf_counter() - start
    if proc.returncode != 0:
        sys.exit(f"{path} failed with status {proc.returncode}: {proc.stderr.decode()}")
    with open(MEM_FILE) as f:
        kib = int(f.read().split()[-1])
    return elapsed, kib / 1024.0, proc.stdout  # MiB

names = sorted(os.path.splitext(f)[0] for f in os.listdir("qiq") if f.endswith(".qiq"))
only = sys.argv[1:]
results = {}
for name in names:
    if only and name not in only:
        continue
    row = {}
    outputs = {}
    for lang in ("qiq", "go"):
        path = f"bin/{lang}/{name}"
        run(path)  # warm-up
        times, mems = [], []
        for _ in range(RUNS):
            t, m, out = run(path)
            times.append(t); mems.append(m); outputs[lang] = out
        row[lang] = {"median": statistics.median(times), "best": min(times), "mem": max(mems),
                     "size": os.path.getsize(path) / 1024.0}
    row["match"] = outputs["qiq"] == outputs["go"]
    results[name] = row
    q, g = row["qiq"]["median"], row["go"]["median"]
    print(f"{name:14} qiq {q:7.3f}s  go {g:7.3f}s  qiq/go {q / g:6.2f}x  "
          f"mem {row['qiq']['mem']:7.1f} / {row['go']['mem']:7.1f} MiB  {'ok' if row['match'] else 'OUTPUT DIFFERS'}",
          flush=True)

with open("results_go.json" if not only else "results_go.partial.json", "w") as f:
    json.dump(results, f, indent=2)
