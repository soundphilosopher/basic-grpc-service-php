<?php

declare(strict_types=1);

namespace App\Background;

use Basic\Service\V1\Proto\BackgroundResponseEvent;
use Basic\Service\V1\Proto\SomeServiceResponse;
use Basic\Service\V1\Proto\State;
use Google\Protobuf\Timestamp;
use Psr\SimpleCache\CacheInterface;

/**
 * Keeps the state of background tasks in a PSR-16 storage (RoadRunner KV in production).
 *
 * Every process writes its result under its own key, so jobs running in parallel
 * on different workers never overwrite each other's results.
 */
final class BackgroundTaskStore
{
    /** Seconds a task and its results are kept. */
    public const int TTL = 3600;

    public function __construct(
        private readonly CacheInterface $storage,
    ) {}

    /**
     * Registers a new task and returns its id.
     */
    public function create(int $processes): string
    {
        $taskId = \bin2hex(\random_bytes(16));

        $this->storage->set($this->metaKey($taskId), [
            'processes' => $processes,
            'started_at' => \microtime(true),
        ], self::TTL);

        return $taskId;
    }

    public function addResult(string $taskId, int $index, SomeServiceResponse $response): void
    {
        $this->storage->set($this->resultKey($taskId, $index), [
            'response' => $response->serializeToString(),
            'finished_at' => \microtime(true),
        ], self::TTL);
    }

    /**
     * Current state of the task, or null if the task is unknown or expired.
     */
    public function get(string $taskId): ?BackgroundResponseEvent
    {
        /** @var array{processes: int, started_at: float}|null $meta */
        $meta = $this->storage->get($this->metaKey($taskId));
        if ($meta === null) {
            return null;
        }

        $keys = [];
        for ($i = 0; $i < $meta['processes']; $i++) {
            $keys[] = $this->resultKey($taskId, $i);
        }

        /** @var list<array{response: string, finished_at: float}> $results */
        $results = \array_values(\array_filter(
            [...$this->storage->getMultiple($keys)],
            static fn(mixed $result): bool => \is_array($result),
        ));

        // completion order, like the results arrived before
        \usort(
            $results,
            /**
             * @param array{response: string, finished_at: float} $a
             * @param array{response: string, finished_at: float} $b
             */
            static fn(array $a, array $b): int => $a['finished_at'] <=> $b['finished_at'],
        );

        $event = new BackgroundResponseEvent();
        $event->setTaskId($taskId);
        $event->setStartedAt($this->timestamp($meta['started_at']));
        $event->setResponses(\array_map(
            static function (array $result): SomeServiceResponse {
                $response = new SomeServiceResponse();
                $response->mergeFromString($result['response']);
                return $response;
            },
            $results,
        ));

        if (\count($results) < $meta['processes']) {
            $event->setState(State::STATE_PROCESS);
            return $event;
        }

        $event->setState(State::STATE_COMPLETE);
        $event->setCompletedAt($this->timestamp(
            $results === [] ? $meta['started_at'] : \end($results)['finished_at'],
        ));

        return $event;
    }

    private function metaKey(string $taskId): string
    {
        return "background:{$taskId}:meta";
    }

    private function resultKey(string $taskId, int $index): string
    {
        return "background:{$taskId}:result:{$index}";
    }

    private function timestamp(float $time): Timestamp
    {
        $micros = (int) \round($time * 1_000_000.0);

        $ts = new Timestamp();
        $ts->setSeconds(\intdiv($micros, 1_000_000));
        $ts->setNanos(($micros % 1_000_000) * 1000);
        return $ts;
    }
}
