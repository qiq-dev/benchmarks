// Finding all matches and replacing over a 1.2 MB text, with the regex
// crate (finite automata, like Go's RE2; qiq and PHP use PCRE2's JIT).
use regex::Regex;

fn main() {
    let mut lines = Vec::new();
    for i in 0..20_000 {
        lines.push(format!(
            "user{i} <name{i}@example{}.com> paid {} on 2024-0{}-1{}",
            i % 10, i * 7 % 1000, i % 9 + 1, i % 10
        ));
    }
    let text = lines.join("\n");
    let email = Regex::new(r"[a-z0-9]+@[a-z0-9]+\.com").unwrap();
    let date = Regex::new(r"(\d{4})-(\d{2})-(\d{2})").unwrap();
    let digits = Regex::new(r"\d+").unwrap();
    let mut emails = 0;
    let mut dates = 0;
    let mut replaced = 0;
    for _ in 0..10 {
        // Each match's text is copied out, as qiq's and PHP's preg_match_all
        // make a string for each.
        emails += email.find_iter(&text).map(|m| m.as_str().to_string()).collect::<Vec<_>>().len();
        dates += date.captures_iter(&text).map(|c| c[0].to_string()).collect::<Vec<_>>().len();
        replaced += digits.replace_all(&text, "#").len();
    }
    println!("{} {emails} {dates} {replaced}", text.len());
}
