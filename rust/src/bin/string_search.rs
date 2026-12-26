// Finding every occurrence of a substring, searching on from each match.
fn main() {
    let parts: Vec<String> = (0..100_000).map(|i| format!("item{i}")).collect();
    let text = parts.join(",");
    let mut found = 0;
    let mut at = text.find("99");
    while let Some(position) = at {
        found += 1;
        at = text[position + 1..].find("99").map(|next| position + 1 + next);
    }
    println!("{} {found}", text.len());
}
