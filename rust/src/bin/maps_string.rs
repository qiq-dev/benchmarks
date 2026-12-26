// HashMap<String, i64> word counts, with keys made by format!.
use std::collections::HashMap;

fn main() {
    let mut counts: HashMap<String, i64> = HashMap::new();
    let mut seed: i64 = 11;
    for _ in 0..6_000_000 {
        seed = (seed * 1103515245 + 12345) % 2147483648;
        let word = format!("w{}", seed % 600_000);
        *counts.entry(word).or_insert(0) += 1;
    }
    let mut best = 0;
    let mut best_word = "";
    for (word, &count) in &counts {
        if count > best || (count == best && word.as_str() < best_word) {
            best = count;
            best_word = word;
        }
    }
    println!("{} {best_word} {best}", counts.len());
}
