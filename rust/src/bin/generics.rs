// Generics: a generic binary heap with a comparison function, used with ints
// and structs, and generic map / filter / reduce functions.
struct Heap<T, F: Fn(&T, &T) -> i64> {
    items: Vec<T>,
    compare: F,
}

impl<T, F: Fn(&T, &T) -> i64> Heap<T, F> {
    fn new(compare: F) -> Self {
        Heap { items: Vec::new(), compare }
    }

    fn size(&self) -> usize {
        self.items.len()
    }

    fn push(&mut self, item: T) {
        let items = &mut self.items;
        items.push(item);
        let mut i = items.len() - 1;
        while i > 0 {
            let parent = (i - 1) / 2;
            if (self.compare)(&items[i], &items[parent]) >= 0 {
                break;
            }
            items.swap(i, parent);
            i = parent;
        }
    }

    fn pop(&mut self) -> T {
        let items = &mut self.items;
        let last = items.pop().unwrap();
        if items.is_empty() {
            return last;
        }
        let top = std::mem::replace(&mut items[0], last);
        let n = items.len();
        let mut i = 0;
        loop {
            let left = 2 * i + 1;
            if left >= n {
                break;
            }
            let mut smallest = left;
            let right = left + 1;
            if right < n && (self.compare)(&items[right], &items[left]) < 0 {
                smallest = right;
            }
            if (self.compare)(&items[smallest], &items[i]) >= 0 {
                break;
            }
            items.swap(i, smallest);
            i = smallest;
        }
        top
    }
}

struct Pair<A, B> {
    first: A,
    #[allow(dead_code)]
    second: B,
}

fn map_all<T, U>(values: &[T], change: impl Fn(&T) -> U) -> Vec<U> {
    let mut result = Vec::new();
    for value in values {
        result.push(change(value));
    }
    result
}

fn filter_all<T: Clone>(values: &[T], keep: impl Fn(&T) -> bool) -> Vec<T> {
    let mut result = Vec::new();
    for value in values {
        if keep(value) {
            result.push(value.clone());
        }
    }
    result
}

fn reduce_all<T, A>(values: &[T], initial: A, combine: impl Fn(A, &T) -> A) -> A {
    let mut total = initial;
    for value in values {
        total = combine(total, value);
    }
    total
}

fn main() {
    let mut seed: i64 = 3;
    let n = 2_000_000;

    let mut ints = Heap::new(|a: &i64, b: &i64| a - b);
    for _ in 0..n {
        seed = (seed * 1103515245 + 12345) % 2147483648;
        ints.push(seed % 1_000_000);
    }
    let mut previous = -1;
    let mut ordered = 0;
    while ints.size() > 0 {
        let value = ints.pop();
        if value >= previous {
            ordered += 1;
        }
        previous = value;
    }

    let mut pairs = Heap::new(|a: &Pair<i64, &str>, b: &Pair<i64, &str>| a.first - b.first);
    for _ in 0..600_000 {
        seed = (seed * 1103515245 + 12345) % 2147483648;
        pairs.push(Pair { first: seed % 100_000, second: "p" });
    }
    let mut pair_sum = 0;
    while pairs.size() > 0 {
        pair_sum = (pair_sum * 31 + pairs.pop().first) % 1_000_000_007;
    }

    let mut numbers: Vec<i64> = Vec::new();
    for i in 0..n {
        numbers.push(i);
    }
    let mut checksum = 0;
    for _ in 0..20 {
        let halves = map_all(&numbers, |x| *x as f64 * 0.5);
        let big = filter_all(&halves, |x| *x > 1000.0);
        let total = reduce_all(&big, 0.0, |acc, x| acc + x);
        checksum = (checksum + total as i64) % 1_000_000_007;
    }
    println!("{ordered} {pair_sum} {checksum}");
}
