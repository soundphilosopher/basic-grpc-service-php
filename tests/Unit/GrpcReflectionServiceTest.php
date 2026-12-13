<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Endpoint\GrpcReflectionService;
use App\Utils\ServiceRegistry;
use Google\Protobuf\Proto\FileDescriptorProto;
use Grpc\Reflection\V1\Proto\ServerReflectionRequest;
use PHPUnit\Framework\TestCase;
use Spiral\RoadRunner\GRPC\Context;

final class GrpcReflectionServiceTest extends TestCase
{
    private GrpcReflectionService $service;

    public function testListServices(): void
    {
        $resp = $this->call(new ServerReflectionRequest(['list_services' => '*']));

        $names = [];
        foreach ($resp->getListServicesResponse()->getService() as $svc) {
            $names[] = $svc->getName();
        }

        self::assertContains('basic.v1.BasicService', $names);
    }

    public function testFileContainingSymbolReturnsFileWithDependencies(): void
    {
        $resp = $this->call(new ServerReflectionRequest(['file_containing_symbol' => 'basic.v1.BasicService']));

        $files = [];
        foreach ($resp->getFileDescriptorResponse()->getFileDescriptorProto() as $bytes) {
            $file = new FileDescriptorProto();
            $file->mergeFromString($bytes);
            $files[] = $file->getName();
        }

        self::assertContains('basic/v1/basic.proto', $files);
        self::assertContains('basic/service/v1/service.proto', $files);
        self::assertContains('io/cloudevents/v1/cloudevents.proto', $files);
    }

    public function testUnknownSymbolReturnsNotFoundError(): void
    {
        $resp = $this->call(new ServerReflectionRequest(['file_containing_symbol' => 'does.not.Exist']));

        self::assertSame('error_response', $resp->getMessageResponse());
        self::assertSame(5, $resp->getErrorResponse()->getErrorCode());
    }

    protected function setUp(): void
    {
        $this->service = new GrpcReflectionService(
            new ServiceRegistry(__DIR__ . '/../../sdk/descriptor.bin'),
        );
    }

    private function call(ServerReflectionRequest $req): \Grpc\Reflection\V1\Proto\ServerReflectionResponse
    {
        return $this->service->ServerReflectionInfo(new Context([]), $req);
    }
}
