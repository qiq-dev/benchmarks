// Nested float vectors: naive matrix multiplication. (The inner loop zips the
// two rows, as Rust code usually would, so it has no bounds checks.)
fn matrix(n: usize, seed: f64) -> Vec<Vec<f64>> {
    let mut m = Vec::new();
    for i in 0..n {
        let mut row = vec![0.0; n];
        for j in 0..n {
            row[j] = ((i * n + j) % 13) as f64 * seed;
        }
        m.push(row);
    }
    m
}

fn main() {
    let n = 1000;
    let a = matrix(n, 0.5);
    let b = matrix(n, 0.25);
    let mut c = matrix(n, 0.0);
    for i in 0..n {
        let ai = &a[i];
        let ci = &mut c[i];
        for k in 0..n {
            let aik = ai[k];
            let bk = &b[k];
            for (cij, bkj) in ci.iter_mut().zip(bk) {
                *cij += aik * bkj;
            }
        }
    }
    let mut trace = 0.0;
    for i in 0..n {
        trace += c[i][i];
    }
    println!("{trace:.3}");
}
