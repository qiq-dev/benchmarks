// JSON encoding and decoding of a vector of structs, round and round, with
// serde and serde_json.
use serde::{Deserialize, Serialize, Serializer};

// qiq, Go and PHP write a double with no fraction as an integer ("12", not
// "12.0"), as serde_json would write it: written the same way here, so the
// texts (and their byte counts) are the same.
fn whole_as_integer<S: Serializer>(value: &f64, serializer: S) -> Result<S::Ok, S::Error> {
    if value.fract() == 0.0 && value.abs() < 1e15 {
        serializer.serialize_i64(*value as i64)
    } else {
        serializer.serialize_f64(*value)
    }
}

#[derive(Serialize, Deserialize)]
struct Order {
    id: i64,
    customer: String,
    quantity: i64,
    #[serde(serialize_with = "whole_as_integer")]
    price: f64,
    paid: bool,
    tags: Vec<String>,
}

fn main() {
    let mut orders = Vec::new();
    for i in 0..2000i64 {
        let mut tags = Vec::new();
        if i % 3 == 0 {
            tags.push("rush".to_string());
        }
        if i % 5 == 0 {
            tags.push("gift".to_string());
        }
        orders.push(Order {
            id: i,
            customer: format!("customer{}", i % 97),
            quantity: i % 13 + 1,
            price: (i % 100) as f64 * 0.25,
            paid: i % 2 == 0,
            tags,
        });
    }
    let mut bytes = 0;
    let mut quantity = 0;
    let mut tag_count = 0;
    for _ in 0..200 {
        let text = serde_json::to_string(&orders).unwrap();
        bytes += text.len();
        let decoded: Vec<Order> = serde_json::from_str(&text).unwrap();
        for order in &decoded {
            quantity += order.quantity;
            tag_count += order.tags.len();
        }
    }
    println!("{bytes} {quantity} {tag_count}");
}
