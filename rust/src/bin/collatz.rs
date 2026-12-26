// Integer arithmetic and branches in tight loops.
fn main() {
    let mut best = 0;
    let mut best_n = 0;
    for n in 1i64..5_000_000 {
        let mut x = n;
        let mut steps = 0;
        while x != 1 {
            if x % 2 == 0 {
                x /= 2;
            } else {
                x = 3 * x + 1;
            }
            steps += 1;
        }
        if steps > best {
            best = steps;
            best_n = n;
        }
    }
    println!("{best_n} {best}");
}
