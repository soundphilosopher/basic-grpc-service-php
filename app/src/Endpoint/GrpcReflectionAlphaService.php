<?php

declare(strict_types=1);

namespace App\Endpoint;

use App\Utils\ServiceRegistry;
use Grpc\Reflection\v1alpha\Proto\ErrorResponse;
use Grpc\Reflection\v1alpha\Proto\ExtensionNumberResponse;
use Grpc\Reflection\v1alpha\Proto\FileDescriptorResponse;
use Grpc\Reflection\v1alpha\Proto\ListServiceResponse;
use Grpc\Reflection\v1alpha\Proto\ServerReflectionInterface;
use Grpc\Reflection\v1alpha\Proto\ServerReflectionRequest;
use Grpc\Reflection\v1alpha\Proto\ServerReflectionResponse;
use Grpc\Reflection\v1alpha\Proto\ServiceResponse;
use Spiral\RoadRunner\GRPC;

/**
 * Note: RoadRunner 3 registers the gRPC reflection services natively and the
 * reflection RPC is a bidirectional stream, which RoadRunner cannot proxy to
 * PHP workers. This implementation is therefore not reachable through
 * RoadRunner, but kept (and tested) as a reference implementation.
 */
final class GrpcReflectionAlphaService implements ServerReflectionInterface
{
    /** gRPC status code NOT_FOUND */
    private const int NOT_FOUND = 5;

    public function __construct(private ServiceRegistry $serviceRegistry) {}

    #[\Override]
    public function ServerReflectionInfo(
        GRPC\ContextInterface $ctx,
        ServerReflectionRequest $in,
    ): ServerReflectionResponse {
        $resp = new ServerReflectionResponse();
        $resp->setValidHost($in->getHost());
        $resp->setOriginalRequest($in);

        switch ($in->getMessageRequest()) {
            case "file_by_filename":
                $this->setFiles(
                    $resp,
                    $this->serviceRegistry->getFileByFilenameBytes($in->getFileByFilename()),
                    "File not found: {$in->getFileByFilename()}",
                );
                break;

            case "file_containing_symbol":
                $this->setFiles(
                    $resp,
                    $this->serviceRegistry->getFileContainingSymbolBytes($in->getFileContainingSymbol()),
                    "Symbol not found: {$in->getFileContainingSymbol()}",
                );
                break;

            case "file_containing_extension":
                $ext = $in->getFileContainingExtension();
                $this->setFiles(
                    $resp,
                    $ext === null ? null : $this->serviceRegistry->getFileContainingExtensionBytes(
                        $ext->getContainingType(),
                        $ext->getExtensionNumber(),
                    ),
                    "Extension not found",
                );
                break;

            case "all_extension_numbers_of_type":
                $type = $in->getAllExtensionNumbersOfType();
                $numbers = new ExtensionNumberResponse();
                $numbers->setBaseTypeName($type);
                $numbers->setExtensionNumber($this->serviceRegistry->getAllExtensionNumbersOfType($type));
                $resp->setAllExtensionNumbersResponse($numbers);
                break;

            case "list_services":
                $list = new ListServiceResponse();
                $list->setService(\array_map(
                    static fn(string $name): ServiceResponse => new ServiceResponse(["name" => $name]),
                    $this->serviceRegistry->listServices(),
                ));
                $resp->setListServicesResponse($list);
                break;

            default:
                $this->setError($resp, "Unsupported reflection request");
        }

        return $resp;
    }

    /**
     * @param list<string>|null $files serialized FileDescriptorProto bytes
     */
    private function setFiles(ServerReflectionResponse $resp, ?array $files, string $notFound): void
    {
        if ($files === null) {
            $this->setError($resp, $notFound);
            return;
        }

        $fileResp = new FileDescriptorResponse();
        $fileResp->setFileDescriptorProto($files);
        $resp->setFileDescriptorResponse($fileResp);
    }

    private function setError(ServerReflectionResponse $resp, string $message): void
    {
        $error = new ErrorResponse();
        $error->setErrorCode(self::NOT_FOUND);
        $error->setErrorMessage($message);
        $resp->setErrorResponse($error);
    }
}
