<?php

declare(strict_types=1);

namespace App\Background;

use App\Utils\ExternalCall;
use Spiral\Queue\JobHandler;

/**
 * Runs one process of a background task. RoadRunner runs the jobs of a task
 * in parallel on its job workers. Registered in app/config/queue.php.
 */
final class ProcessJob extends JobHandler
{
    public const string NAME = 'background.process';

    public function invoke(BackgroundTaskStore $store, ExternalCall $externalService, string $taskId, int $index): void
    {
        // simulate a slow external service
        \sleep(\random_int(1, 3));

        $store->addResult($taskId, $index, $externalService->call("service-{$index}", "0.{$index}.1"));
    }
}
