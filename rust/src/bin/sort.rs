// Sorting: the built-in sort, and a stable sort with a comparison closure.
fn main() {
    let mut seed: i64 = 42;
    let n = 6_000_000;
    let mut values = vec![0i64; n];
    for value in values.iter_mut() {
        seed = (seed * 1103515245 + 12345) % 2147483648;
        *value = seed;
    }
    let mut sorted = values.clone();
    sorted.sort_unstable();
    let mut by_second_key = values[0..2_000_000].to_vec();
    by_second_key.sort_by(|a, b| (a % 1000).cmp(&(b % 1000)));
    println!(
        "{} {} {} {} {}",
        sorted[0], sorted[n / 2], sorted[n - 1], by_second_key[0] % 1000, by_second_key[1_999_999] % 1000
    );
}
