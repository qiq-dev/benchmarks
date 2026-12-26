// Calls through a trait object, to three types.
trait Shape {
    fn area(&self) -> f64;
}
struct Circle { r: f64 }
struct Rect { w: f64, h: f64 }
struct Triangle { b: f64, h: f64 }
impl Shape for Circle {
    fn area(&self) -> f64 { 3.141592653589793 * self.r * self.r }
}
impl Shape for Rect {
    fn area(&self) -> f64 { self.w * self.h }
}
impl Shape for Triangle {
    fn area(&self) -> f64 { 0.5 * self.b * self.h }
}

fn main() {
    let mut shapes: Vec<Box<dyn Shape>> = Vec::new();
    for i in 0..3000 {
        let size = (i % 17 + 1) as f64;
        if i % 3 == 0 {
            shapes.push(Box::new(Circle { r: size }));
        } else if i % 3 == 1 {
            shapes.push(Box::new(Rect { w: size, h: size + 1.0 }));
        } else {
            shapes.push(Box::new(Triangle { b: size, h: size + 2.0 }));
        }
    }
    let mut total = 0.0;
    for _ in 0..100_000 {
        for shape in &shapes {
            total += shape.area();
        }
    }
    println!("{total:.1}");
}
