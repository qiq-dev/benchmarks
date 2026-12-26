// map, filter and reduce over a million ints, with iterator adapters.
fn main() {
    let values: Vec<i64> = (0..1_000_000).collect();
    let mut checksum = 0;
    let mut kept = 0;
    for round in 0..20 {
        let scaled: Vec<i64> = values.iter().map(|v| v * 3 + round).collect();
        let multiples: Vec<i64> = scaled.into_iter().filter(|v| v % 7 == 0).collect();
        kept += multiples.len();
        checksum = (checksum + multiples.iter().fold(0, |sum, v| (sum + v) % 1_000_000_007)) % 1_000_000_007;
    }
    println!("{kept} {checksum}");
}
