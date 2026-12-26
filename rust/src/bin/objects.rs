// Many small structs in a vector: 200k particles moved, bounced off the
// walls, and counted. (Held by value in the vector, as Rust code would
// usually hold them; qiq's arrays, and Go's []*Particle, hold references.)
struct Particle {
    x: f64,
    y: f64,
    vx: f64,
    vy: f64,
    hits: i64,
}

fn main() {
    let mut particles = Vec::new();
    let mut seed: i64 = 5;
    for i in 0..200_000i64 {
        seed = (seed * 1103515245 + 12345) % 2147483648;
        let x = (seed % 1000) as f64;
        seed = (seed * 1103515245 + 12345) % 2147483648;
        let y = (seed % 1000) as f64;
        particles.push(Particle { x, y, vx: (i % 7) as f64 - 3.0, vy: (i % 5) as f64 - 2.0, hits: 0 });
    }
    for _ in 0..200 {
        for p in particles.iter_mut() {
            p.x += p.vx;
            p.y += p.vy;
            if p.x < 0.0 || p.x > 1000.0 {
                p.vx = -p.vx;
                p.hits += 1;
            }
            if p.y < 0.0 || p.y > 1000.0 {
                p.vy = -p.vy;
                p.hits += 1;
            }
        }
    }
    let mut hits = 0;
    let mut spread = 0.0;
    for p in &particles {
        hits += p.hits;
        spread += p.x + p.y;
    }
    println!("{hits} {spread:.1}");
}
