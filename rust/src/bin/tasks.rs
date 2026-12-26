// Tasks and channels with tokio: a buffered producer/consumer, a ping-pong
// over channels of capacity 1 (tokio has no unbuffered channel), and many
// small tasks awaited for their results. tokio's default runtime spreads
// tasks over a thread per core, as Go does; qiq runs them on one thread.
use tokio::sync::mpsc;
use tokio::task::JoinHandle;

fn double_later(k: i64) -> JoinHandle<i64> {
    tokio::spawn(async move { k * 2 })
}

#[tokio::main]
async fn main() {
    let (sender, mut buffered) = mpsc::channel::<i64>(100);
    let producer = tokio::spawn(async move {
        for i in 0..1_000_000 {
            sender.send(i).await.unwrap();
        }
    });
    let mut sum = 0;
    while let Some(value) = buffered.recv().await {
        sum += value;
    }
    producer.await.unwrap();

    let (ping, mut ping_in) = mpsc::channel::<i64>(1);
    let (pong_out, mut pong) = mpsc::channel::<i64>(1);
    let echo = tokio::spawn(async move {
        while let Some(value) = ping_in.recv().await {
            pong_out.send(value + 1).await.unwrap();
        }
    });
    let mut ball = 0;
    for _ in 0..200_000 {
        ping.send(ball).await.unwrap();
        ball = pong.recv().await.unwrap();
    }
    drop(ping);
    echo.await.unwrap();

    let mut tasks = Vec::new();
    for i in 0..100_000 {
        tasks.push(double_later(i));
    }
    let mut results = 0;
    for task in tasks {
        results += task.await.unwrap();
    }
    println!("{sum} {ball} {results}");
}
