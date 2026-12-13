<?php

declare(strict_types=1);

namespace App\Application\Bootloader;

use App\Background\BackgroundTaskStore;
use Spiral\Boot\Bootloader\Bootloader;
use Spiral\Goridge\RPC\RPCInterface;
use Spiral\RoadRunner\KeyValue\Factory;
use Spiral\RoadRunnerBridge\Bootloader\RoadRunnerBootloader;

/**
 * Stores background task state in the RoadRunner KV storage "background" (see .rr.yaml).
 */
final class BackgroundBootloader extends Bootloader
{
    public const string KV_STORAGE = 'background';

    #[\Override]
    public function defineDependencies(): array
    {
        return [RoadRunnerBootloader::class];
    }

    #[\Override]
    public function defineSingletons(): array
    {
        return [
            BackgroundTaskStore::class => static fn(RPCInterface $rpc): BackgroundTaskStore => new BackgroundTaskStore(
                (new Factory($rpc))->select(self::KV_STORAGE),
            ),
        ];
    }
}
