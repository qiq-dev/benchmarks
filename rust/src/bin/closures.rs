// Function values: closures that capture values and a shared counter,
// called through variables (trait objects) and passed to a function.
use std::cell::Cell;

fn make_adder(k: i64) -> Box<dyn Fn(i64) -> i64> {
    Box::new(move |x| x + k)
}

fn apply_times(f: &dyn Fn(i64) -> i64, start: i64, times: i64) -> i64 {
    let mut value = start;
    for _ in 0..times {
        value = f(value) % 1_000_003;
    }
    value
}

fn main() {
    let calls = Cell::new(0i64);
    let counted: Box<dyn Fn(i64) -> i64> = Box::new(|x| {
        calls.set(calls.get() + 1);
        x * 3 + 1
    });
    let add7 = make_adder(7);
    let add11 = make_adder(11);

    let mut result = 0;
    for _ in 0..30 {
        result = apply_times(&*add7, result, 3_000_000);
        result = apply_times(&*add11, result, 3_000_000);
        result = apply_times(&*counted, result, 3_000_000);
    }
    println!("{result} {}", calls.get());
}
