// Failing calls: one call in four fails, two calls deep. (Rust returns
// Result values, its usual way to report a failure, passed up with `?`.)
#[derive(Debug)]
struct ParseError {
    message: String,
}

fn parse_digit(n: i64) -> Result<i64, ParseError> {
    if n % 4 == 0 {
        return Err(ParseError { message: format!("bad value {n}") });
    }
    Ok(n % 10)
}

fn parse_pair(n: i64) -> Result<i64, ParseError> {
    Ok(parse_digit(n)? + parse_digit(n + 1)?)
}

fn main() {
    let mut total = 0;
    let mut failures = 0;
    let mut message_bytes = 0;
    for i in 0..2_000_000 {
        match parse_pair(i) {
            Ok(value) => total += value,
            Err(e) => {
                failures += 1;
                message_bytes += e.message.len();
            }
        }
    }
    println!("{total} {failures} {message_bytes}");
}
