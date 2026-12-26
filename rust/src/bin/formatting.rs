// format! for both: printf-style padding and precision, and interpolation.
fn main() {
    let mut total = 0;
    let mut sample = String::new();
    for i in 0..1_000_000i64 {
        let code = format!("{}-{:05}-{:.2}", "item", i, i as f64 / 7.0);
        let line = format!("user {i} has {} points ({code})", i % 97);
        total += line.len();
        if i == 123456 {
            sample = line;
        }
    }
    println!("{total} {sample}");
}
