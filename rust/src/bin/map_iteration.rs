// Iterating over HashMaps with int and string keys.
use std::collections::HashMap;

fn main() {
    let mut numbers: HashMap<i64, i64> = HashMap::new();
    let mut names: HashMap<String, i64> = HashMap::new();
    for i in 0..200_000i64 {
        numbers.insert(i * 7, i);
        names.insert(format!("name{i}"), i % 1000);
    }
    let mut sum = 0;
    for _ in 0..100 {
        for (key, value) in &numbers {
            sum = (sum + (key ^ value)) % 1_000_000_007;
        }
        for (name, value) in &names {
            sum = (sum + name.len() as i64 * value) % 1_000_000_007;
        }
    }
    println!("{} {} {sum}", numbers.len(), names.len());
}
