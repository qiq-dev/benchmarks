<?php
// Tasks and channels: a buffered producer/consumer, an unbuffered
// ping-pong, and many small tasks awaited for their results. (PHP has no
// tasks or channels built in: a small scheduler on PHP's Fibers, one thread,
// as qiq's tasks run.)
declare(strict_types=1);

final class Scheduler {
    /** @var SplQueue<array{Fiber, mixed}> */
    public static SplQueue $ready;

    public static function wake(Fiber $fiber, mixed $value = null): void {
        self::$ready->enqueue([$fiber, $value]);
    }

    public static function run(Closure $main): void {
        self::$ready = new SplQueue();
        self::wake(new Fiber($main));
        while (!self::$ready->isEmpty()) {
            [$fiber, $value] = self::$ready->dequeue();
            if ($fiber->isStarted()) {
                $fiber->resume($value);
            } else {
                $fiber->start();
            }
        }
    }
}

final class Task {
    private bool $done = false;
    private mixed $result = null;
    /** @var Fiber[] */
    private array $waiting = [];

    public function __construct(Closure $body) {
        Scheduler::wake(new Fiber(function () use ($body): void {
            $this->result = $body();
            $this->done = true;
            foreach ($this->waiting as $fiber) {
                Scheduler::wake($fiber);
            }
            $this->waiting = [];
        }));
    }

    public function await(): mixed {
        if (!$this->done) {
            $this->waiting[] = Fiber::getCurrent();
            Fiber::suspend();
        }
        return $this->result;
    }
}

final class Channel {
    private SplQueue $buffer;
    private SplQueue $senders;   // [Fiber, value] waiting for room
    private SplQueue $receivers; // Fiber waiting for a value
    private bool $closed = false;

    public function __construct(private int $capacity = 0) {
        $this->buffer = new SplQueue();
        $this->senders = new SplQueue();
        $this->receivers = new SplQueue();
    }

    public function send(int $value): void {
        if (!$this->receivers->isEmpty()) {
            Scheduler::wake($this->receivers->dequeue(), $value);
        } elseif ($this->buffer->count() < $this->capacity) {
            $this->buffer->enqueue($value);
        } else {
            $this->senders->enqueue([Fiber::getCurrent(), $value]);
            Fiber::suspend();
        }
    }

    /** The next value, or null once the channel is closed and empty. */
    public function receive(): ?int {
        if (!$this->buffer->isEmpty()) {
            $value = $this->buffer->dequeue();
            if (!$this->senders->isEmpty()) {
                [$sender, $waiting] = $this->senders->dequeue();
                $this->buffer->enqueue($waiting);
                Scheduler::wake($sender);
            }
            return $value;
        }
        if (!$this->senders->isEmpty()) {
            [$sender, $value] = $this->senders->dequeue();
            Scheduler::wake($sender);
            return $value;
        }
        if ($this->closed) {
            return null;
        }
        $this->receivers->enqueue(Fiber::getCurrent());
        return Fiber::suspend();
    }

    public function close(): void {
        $this->closed = true;
        while (!$this->receivers->isEmpty()) {
            Scheduler::wake($this->receivers->dequeue(), null);
        }
    }
}

function spawn(Closure $body): Task {
    return new Task($body);
}

function double_later(int $k): Task {
    return spawn(fn(): int => $k * 2);
}

Scheduler::run(function (): void {
    $buffered = new Channel(100);
    $producer = spawn(function () use ($buffered): void {
        for ($i = 0; $i < 1000000; $i++) {
            $buffered->send($i);
        }
        $buffered->close();
    });
    $sum = 0;
    while (($value = $buffered->receive()) !== null) {
        $sum += $value;
    }
    $producer->await();

    $ping = new Channel();
    $pong = new Channel();
    $echo = spawn(function () use ($ping, $pong): void {
        while (($value = $ping->receive()) !== null) {
            $pong->send($value + 1);
        }
    });
    $ball = 0;
    for ($i = 0; $i < 200000; $i++) {
        $ping->send($ball);
        $ball = $pong->receive();
    }
    $ping->close();
    $echo->await();

    $tasks = [];
    for ($i = 0; $i < 100000; $i++) {
        $tasks[] = double_later($i);
    }
    $results = 0;
    foreach ($tasks as $task) {
        $results += $task->await();
    }
    echo "$sum $ball $results\n";
});
