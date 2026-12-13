<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Background\BackgroundTaskStore;
use App\Utils\ExternalCall;
use Basic\Service\V1\Proto\State;
use PHPUnit\Framework\TestCase;
use Spiral\Cache\Storage\ArrayStorage;

final class BackgroundTaskStoreTest extends TestCase
{
    private BackgroundTaskStore $store;

    public function testUnknownTaskReturnsNull(): void
    {
        self::assertNull($this->store->get('unknown'));
    }

    public function testTaskIsInProcessUntilAllResultsArrived(): void
    {
        $taskId = $this->store->create(2);

        $event = $this->store->get($taskId);
        self::assertSame(State::STATE_PROCESS, $event->getState());
        self::assertSame($taskId, $event->getTaskId());
        self::assertCount(0, $event->getResponses());
        self::assertNotNull($event->getStartedAt());
        self::assertNull($event->getCompletedAt());

        $this->store->addResult($taskId, 1, (new ExternalCall())->call('service-1', '0.1.1'));

        $event = $this->store->get($taskId);
        self::assertSame(State::STATE_PROCESS, $event->getState());
        self::assertCount(1, $event->getResponses());
    }

    public function testTaskCompletesWithResultsInCompletionOrder(): void
    {
        $taskId = $this->store->create(2);
        $this->store->addResult($taskId, 1, (new ExternalCall())->call('service-1', '0.1.1'));
        \usleep(1000);
        $this->store->addResult($taskId, 0, (new ExternalCall())->call('service-0', '0.0.1'));

        $event = $this->store->get($taskId);

        self::assertSame(State::STATE_COMPLETE, $event->getState());
        self::assertNotNull($event->getCompletedAt());
        self::assertSame(
            ['service-1', 'service-0'],
            \array_map(static fn($r) => $r->getName(), \iterator_to_array($event->getResponses())),
        );
    }

    public function testTaskWithoutProcessesIsCompleteImmediately(): void
    {
        $event = $this->store->get($this->store->create(0));

        self::assertSame(State::STATE_COMPLETE, $event->getState());
        self::assertCount(0, $event->getResponses());
    }

    protected function setUp(): void
    {
        $this->store = new BackgroundTaskStore(new ArrayStorage());
    }
}
