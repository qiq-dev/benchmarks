// HashMap<i64, i64>: inserting, looking up, updating and removing.
use std::collections::HashMap;

fn main() {
    let mut counts: HashMap<i64, i64> = HashMap::new();
    let mut seed: i64 = 7;
    for _ in 0..8_000_000 {
        seed = (seed * 1103515245 + 12345) % 2147483648;
        *counts.entry(seed % 2_000_000).or_insert(0) += 1;
    }
    let mut hits = 0;
    let mut sum = 0;
    for i in 0..8_000_000 {
        if let Some(count) = counts.get(&i) {
            hits += 1;
            sum += count;
        }
    }
    for i in 0..1_000_000 {
        counts.remove(&i);
    }
    println!("{hits} {sum} {}", counts.len());
}
