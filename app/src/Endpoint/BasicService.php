<?php

declare(strict_types=1);

namespace App\Endpoint;

use App\Background\BackgroundTaskStore;
use App\Background\ProcessJob;
use App\Utils\Talk;
use Basic\Service\V1\Proto\BackgroundRequest;
use Basic\Service\V1\Proto\BackgroundResponse;
use Basic\Service\V1\Proto\BackgroundResponseEvent;
use Basic\Service\V1\Proto\BackgroundStatusRequest;
use Basic\Service\V1\Proto\BackgroundStatusResponse;
use Basic\Service\V1\Proto\HelloRequest;
use Basic\Service\V1\Proto\HelloResponse;
use Basic\Service\V1\Proto\HelloResponseEvent;
use Basic\Service\V1\Proto\TalkRequest;
use Basic\Service\V1\Proto\TalkResponse;
use Basic\V1\Proto\BasicServiceInterface;
use Google\Protobuf\Any;
use Google\Protobuf\Internal\Message;
use Io\CloudEvents\V1\Proto\CloudEvent;
use Psr\Log\LoggerInterface;
use Spiral\Queue\QueueInterface;
use Spiral\RoadRunner\GRPC;
use Spiral\RoadRunner\GRPC\Exception\GRPCException;
use Spiral\RoadRunner\GRPC\Exception\NotFoundException;
use Spiral\RoadRunner\GRPC\StatusCode;

final class BasicService implements BasicServiceInterface
{
    /** Upper bound for BackgroundRequest.processes */
    public const int MAX_PROCESSES = 100;

    public function __construct(
        private readonly LoggerInterface $log,
        private readonly QueueInterface $queue,
        private readonly BackgroundTaskStore $tasks,
    ) {}

    #[\Override]
    public function Hello(
        GRPC\ContextInterface $ctx,
        HelloRequest $in,
    ): HelloResponse {
        $event = new HelloResponseEvent();
        $event->setGreeting("Hello, {$in->getMessage()}!");

        $response = new HelloResponse();
        $response->setCloudEvent($this->cloudEvent("basic/v1/hello", "greeting", $event));

        return $response;
    }

    #[\Override]
    public function Talk(
        GRPC\ContextInterface $ctx,
        TalkRequest $in,
    ): TalkResponse {
        $answer = Talk::reply($in->getMessage());

        $response = new TalkResponse();
        $response->setAnswer($answer);

        return $response;
    }

    /**
     * Starts one job per process and returns immediately with STATE_PROCESS and the task id.
     * Use BackgroundStatus to follow the progress.
     */
    #[\Override]
    public function Background(
        GRPC\ContextInterface $ctx,
        BackgroundRequest $in,
    ): BackgroundResponse {
        $processes = (int) $in->getProcesses();
        if ($processes < 0 || $processes > self::MAX_PROCESSES) {
            throw GRPCException::create(
                \sprintf('processes must be between 0 and %d', self::MAX_PROCESSES),
                StatusCode::INVALID_ARGUMENT,
            );
        }

        $taskId = $this->tasks->create($processes);
        for ($i = 0; $i < $processes; $i++) {
            $this->queue->push(ProcessJob::NAME, ['taskId' => $taskId, 'index' => $i]);
        }
        $this->log->info("Background task {$taskId} started with {$processes} processes");

        $response = new BackgroundResponse();
        $response->setCloudEvent($this->cloudEvent(
            "basic/v1/background",
            "processes",
            $this->getTask($taskId),
        ));

        return $response;
    }

    #[\Override]
    public function BackgroundStatus(
        GRPC\ContextInterface $ctx,
        BackgroundStatusRequest $in,
    ): BackgroundStatusResponse {
        $response = new BackgroundStatusResponse();
        $response->setCloudEvent($this->cloudEvent(
            "basic/v1/background",
            "processes",
            $this->getTask($in->getTaskId()),
        ));

        return $response;
    }

    private function getTask(string $taskId): BackgroundResponseEvent
    {
        return $this->tasks->get($taskId)
            ?? throw new NotFoundException("Background task not found: {$taskId}");
    }

    private function cloudEvent(string $source, string $type, Message $data): CloudEvent
    {
        $any = new Any();
        $any->pack($data);

        $cloudevent = new CloudEvent();
        $cloudevent->setId(\uniqid());
        $cloudevent->setSource($source);
        $cloudevent->setType($type);
        $cloudevent->setSpecVersion("1.0");
        $cloudevent->setProtoData($any);

        return $cloudevent;
    }
}
