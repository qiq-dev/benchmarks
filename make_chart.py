#!/usr/bin/env python3
"""Draws geomean.svg for README.md: each language's time relative to qiq,
the geometric mean over every benchmark, from results_go.json,
results_rust.json and results_php.json. Run it after any of the run scripts."""
import json, math, os, time

here = os.path.dirname(os.path.abspath(__file__))
os.chdir(here)

# (results file, key, label); each run timed qiq alongside the other language.
RUNS = [("results_go.json", "go", "Go"), ("results_rust.json", "rust", "Rust"), ("results_php.json", "php", "PHP + JIT")]

rows = [("qiq", 1.0)]
count = None
dates = {}  # each run's date (its results file's), and the languages run then
for path, key, label in RUNS:
    dates.setdefault(time.strftime("%Y-%m-%d", time.localtime(os.path.getmtime(path))), []).append(label.split()[0])
    with open(path) as f:
        results = json.load(f)
    ratios = [row[key]["median"] / row["qiq"]["median"] for row in results.values()]
    count = len(ratios)
    rows.append((label, math.exp(sum(map(math.log, ratios)) / len(ratios))))
rows.sort(key=lambda row: row[1])

WIDTH = 680
LABEL_X = 104           # labels end here, right-aligned
PLOT_X = 116            # the baseline
PLOT_WIDTH = 500
TOP = 76                # first row's band
BAND = 40
BAR = 24
scale_max = max(4, math.ceil(max(value for _, value in rows)))
unit = PLOT_WIDTH / scale_max
axis_y = TOP + BAND * len(rows) + 4
height = axis_y + 62


def bar_path(x, y, length, radius=4):
    """A bar from the baseline, square there, with a rounded end."""
    r = min(radius, length / 2, BAR / 2)
    end = x + length
    return (f"M{x:.1f},{y:.1f} H{end - r:.1f} Q{end:.1f},{y:.1f} {end:.1f},{y + r:.1f} "
            f"V{y + BAR - r:.1f} Q{end:.1f},{y + BAR:.1f} {end - r:.1f},{y + BAR:.1f} H{x:.1f} Z")


parts = []
for tick in range(scale_max + 1):
    x = PLOT_X + tick * unit
    parts.append(f'<line class="grid" x1="{x:.1f}" y1="{TOP - 6}" x2="{x:.1f}" y2="{axis_y}"/>')
    parts.append(f'<text class="tick" x="{x:.1f}" y="{axis_y + 18}" text-anchor="middle">{tick}×</text>')
for index, (label, value) in enumerate(rows):
    y = TOP + index * BAND + (BAND - BAR) / 2
    mark = "qiq" if label == "qiq" else "other"
    length = value * unit
    parts.append(f'<text class="label{" strong" if mark == "qiq" else ""}" x="{LABEL_X}" y="{y + BAR / 2 + 5:.1f}" text-anchor="end">{label}</text>')
    parts.append(f'<path class="{mark}" d="{bar_path(PLOT_X, y, length)}"><title>{label}: {value:.2f}× qiq\'s time</title></path>')
    parts.append(f'<text class="value" x="{PLOT_X + length + 8:.1f}" y="{y + BAR / 2 + 5:.1f}">{value:.2f}×</text>')
parts.append(f'<line class="axis" x1="{PLOT_X}" y1="{TOP - 6}" x2="{PLOT_X}" y2="{axis_y}"/>')

summary = ", ".join(f"{label} {value:.2f}×" for label, value in rows)
svg = f'''<svg xmlns="http://www.w3.org/2000/svg" width="{WIDTH}" height="{height}" viewBox="0 0 {WIDTH} {height}" role="img" aria-labelledby="title desc">
<title id="title">Time relative to qiq, geometric mean over {count} benchmarks</title>
<desc id="desc">Lower is faster. {summary}.</desc>
<style>
  .surface {{ fill: #ffffff; }}
  .qiq {{ fill: #257de0; }}
  .other {{ fill: #b5b5b5; }}
  .grid {{ stroke: #e7e7e7; stroke-width: 1; }}
  .axis {{ stroke: #c2c2c2; stroke-width: 1; }}
  text {{ font-family: system-ui, -apple-system, "Segoe UI", sans-serif; }}
  .heading {{ fill: #191919; font-size: 16px; font-weight: 600; }}
  .label, .value {{ fill: #191919; font-size: 14px; }}
  .strong {{ font-weight: 600; }}
  .subtitle, .tick, .note {{ fill: #666666; font-size: 12px; }}
  .tick {{ font-variant-numeric: tabular-nums; }}
  @media (prefers-color-scheme: dark) {{
    .surface {{ fill: #191919; }}
    .qiq {{ fill: #338ced; }}
    .other {{ fill: #5c5c5c; }}
    .grid {{ stroke: #303030; }}
    .axis {{ stroke: #474747; }}
    .heading, .label, .value {{ fill: #efefef; }}
    .subtitle, .tick, .note {{ fill: #9c9c9c; }}
  }}
</style>
<rect class="surface" width="{WIDTH}" height="{height}" rx="8"/>
<text class="heading" x="24" y="30">Time relative to qiq</text>
<text class="subtitle" x="24" y="50">Geometric mean over {count} benchmarks · lower is faster</text>
{chr(10).join(parts)}
<text class="note" x="24" y="{height - 14}">Each language timed in its own run alongside qiq: {"; ".join(" and ".join(names) + " on " + date for date, names in sorted(dates.items(), reverse=True))}.</text>
</svg>
'''
with open("geomean.svg", "w") as f:
    f.write(svg)
print(summary)
