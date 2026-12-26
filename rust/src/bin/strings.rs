// Strings: building, joining, splitting, replacing and changing case.
fn main() {
    let mut parts = Vec::new();
    for i in 0..3_000_000 {
        parts.push(format!("item{i}"));
    }
    let joined = parts.join(",");
    let back: Vec<&str> = joined.split(',').collect();
    let replaced = joined.replace("item", "it");
    let upper = replaced.to_uppercase();
    let mut total = 0;
    for piece in &back {
        total += piece.len();
    }
    println!("{} {} {} {} {total}", joined.len(), back.len(), replaced.len(), upper.len());
}
