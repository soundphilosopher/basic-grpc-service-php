# 🚀 Basic gRPC Service in PHP

![PHP Version](https://img.shields.io/badge/php-%3E%3D8.1-787CB5?style=for-the-badge&logo=php&logoColor=white)
![gRPC](https://img.shields.io/badge/gRPC-00ADD8?style=for-the-badge&logo=grpc&logoColor=white)
![Protocol Buffers](https://img.shields.io/badge/Protobuf-336791?style=for-the-badge&logo=protocol-buffers&logoColor=white)
![CloudEvents](https://img.shields.io/badge/CloudEvents-0078D4?style=for-the-badge&logo=icloud&logoColor=white)

[![Spiral Framework](https://img.shields.io/badge/spiral-framework-blue)](https://spiral.dev)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg?style=flat-square)](https://opensource.org/licenses/MIT)
[![Buf](https://img.shields.io/badge/buf-build-orange)](https://buf.build)

*A demonstration gRPC service built with PHP using the Spiral Framework and RoadRunner, showcasing unary RPC methods with CloudEvents integration. ✨*

## 📋 Overview

This project demonstrates a basic gRPC service implementation in PHP, featuring:
- 🎯 **Unary RPC methods** (Hello, Talk, Background, BackgroundStatus)
- ☁️ **CloudEvents integration** for event-driven responses
- 🛠️ **Buf CLI integration** for protocol buffer code generation
- 🔐 **TLS/SSL support** with certificate-based encryption
- ⚡ **Background processing** with RoadRunner jobs, running in parallel on the job workers
- 🔍 **Reflection support** for service discovery
- 📝 **Structured logging** with Monolog

## ⚠️ Important Limitations

**No gRPC streaming with RoadRunner**: the protobuf compiler does generate streaming *clients*, but RoadRunner's PHP workers handle one request and send one response, so RoadRunner serves every method as unary. The `.proto` files keep the streaming RPCs (`Talk` and `Background`), which carry a single message per call. `Background` therefore starts the work as background jobs and returns immediately; `BackgroundStatus` reports the progress. 🚧

## 🏗️ Architecture

```php
<?php

declare(strict_types=1);

namespace App\Endpoint;

use App\Background\BackgroundTaskStore;
use App\Background\ProcessJob;
use App\Utils\Talk;
use Basic\Service\V1\Proto\BackgroundRequest;
use Basic\Service\V1\Proto\BackgroundResponse;
use Basic\Service\V1\Proto\BackgroundStatusRequest;
use Basic\Service\V1\Proto\BackgroundStatusResponse;
use Basic\Service\V1\Proto\HelloRequest;
use Basic\Service\V1\Proto\HelloResponse;
use Basic\Service\V1\Proto\TalkRequest;
use Basic\Service\V1\Proto\TalkResponse;
use Basic\V1\Proto\BasicServiceInterface;
```

### 🎪 Service Definition

The service implements four RPC methods:

```proto
syntax = "proto3";

package basic.v1;

option php_namespace = "Basic\\V1\\Proto";
option php_metadata_namespace = "Basic\\V1\\GPBMetadata";

import "basic/service/v1/service.proto";

service BasicService {
    rpc Hello(basic.service.v1.HelloRequest) returns (basic.service.v1.HelloResponse) {}
    rpc Talk(stream basic.service.v1.TalkRequest) returns (stream basic.service.v1.TalkResponse) {}
    rpc Background(basic.service.v1.BackgroundRequest) returns (stream basic.service.v1.BackgroundResponse) {}
    rpc BackgroundStatus(basic.service.v1.BackgroundStatusRequest) returns (basic.service.v1.BackgroundStatusResponse) {}
}
```

## 📦 Prerequisites

- 🐘 **PHP 8.1 or higher**
- 🔌 **gRPC PHP Extension** (`ext-grpc`, e.g. `pie install grpc/grpc-php-ext`)
- 📡 **Protobuf PHP Extension** (`ext-protobuf`, e.g. `pecl install protobuf`)
- 🎼 **Composer** for dependency management
- 🦬 **Buf CLI** for protocol buffer generation
- 🛣️ **RoadRunner** binary (automatically downloaded)

## ⚡ Quickstart with mise

All tools (PHP, Buf, grpcurl, mkcert) and tasks are defined in [`mise.toml`](./mise.toml):

```bash
mise install          # PHP is compiled from source, see https://github.com/jdx/vfox-php#requirements
mise run setup        # ext-grpc/ext-protobuf, composer install, .env, RoadRunner, TLS certs, SDK generation
mise run serve        # start the gRPC server on localhost:9443
```

> ⏳ **The first setup takes a while.** mise has no prebuilt PHP binaries for Linux/macOS, so `mise install` compiles PHP from source (needs the [build dependencies](https://github.com/jdx/vfox-php#requirements)). `mise run setup` then compiles `ext-grpc` (via [PIE](https://github.com/php/pie)), which bundles a large part of the gRPC C++ core and is by far the slowest step, plus `ext-protobuf` (via pecl, as there is no official PIE package yet; pinned to 5.36.2 because 5.37.0 intermittently segfaults on shutdown). On a 4-core machine this took about 7 minutes for PHP and about 33 minutes for both extensions.
>
> This happens **once per PHP version**: later runs reuse the installed PHP and skip extensions that are already enabled. PHP is pinned to a minor version (`8.5`) in `mise.toml`, so a new upstream release doesn't trigger a rebuild until you change the pin. PHP 8.6 is not used yet because `ext-grpc` ≤ 1.86.0 doesn't compile on it ([grpc/grpc#43991](https://github.com/grpc/grpc/pull/43991)).

In a second terminal:

```bash
mise run grpc:all                      # health check, list and call every RPC
mise run grpc:hello "Alice"
mise run grpc:talk "I need a coffee"
mise run grpc:background 5            # start a task, returns the task id immediately
mise run grpc:background-status <id>  # state and results so far
mise run grpc:background-wait 5       # start a task and poll until it's complete
mise run grpc:describe basic.service.v1.BackgroundResponseEvent
mise run e2e                           # start server, run all grpcurl calls, stop server
```

`mise tasks` lists everything else (`generate`, `buf:lint`, `test`, `psalm`, `cs:fix`, ...).

## 🚀 Manual Installation

1. **Clone the repository** 📥:
   ```bash
   git clone https://github.com/soundphilosopher/basic-grpc-service-php
   cd basic-grpc-service-php
   ```

2. **Install PHP dependencies** 📚:
   ```bash
   composer install
   ```

3. **Generate protocol buffer code** ⚙️:
   ```bash
   composer run-script buf:generate
   ```

4. **Download RoadRunner binary** 🏃‍♂️:
   ```bash
   composer run-script rr:download
   ```

5. **Generate TLS certificates** 🔒 (for HTTPS/gRPC over TLS):
   ```bash
   # Create self-signed certificates for development
   mkcert -install
   mkcert -cert-file ./certs/local.crt -key-file ./certs/local.key localhost 127.0.0.1 0.0.0.0 ::1
   ```

## ⚙️ Configuration

### 🛣️ RoadRunner Configuration

```yaml
version: "3"

logs:
  encoding: json

rpc:
  listen: "tcp://127.0.0.1:6001"

grpc:
  listen: "tcp://127.0.0.1:9443"
  tls:
    key: "certs/local.key"
    cert: "certs/local.crt"
  proto:
    - "proto/basic/v1/basic.proto"
    - "proto/basic/service/v1/service.proto"
```

### 🦬 Buf Configuration

```yaml
version: v2
plugins:
  # generate PHP code/procedures
  - remote: buf.build/community/roadrunner-server-php-grpc:v5.0.2
    out: sdk
  - remote: buf.build/grpc/php:v1.74.0
    out: sdk
  - remote: buf.build/protocolbuffers/php:v31.1
    out: sdk
```

## 🎬 Running the Service

1. **Start the gRPC server** 🎯:
   ```bash
   ./rr serve
   ```

2. **The service will be available at** 🌐:
   - gRPC endpoint: `localhost:9443` (TLS) 🔐
   - RPC endpoint: `localhost:6001` 🚪

## 📖 API Reference

### 👋 Hello Method
- **Input**: `HelloRequest` with `message` field
- **Output**: `HelloResponse` with CloudEvent containing greeting
- **Purpose**: Simple greeting service that returns a CloudEvent response

### 💬 Talk Method
- **Input**: `TalkRequest` with `message` field
- **Output**: `TalkResponse` with conversational reply
- **Purpose**: ELIZA-style chatbot that provides therapeutic responses 🤖

### ⚡ Background Method
- **Input**: `BackgroundRequest` with `processes` count (0–100)
- **Output**: `BackgroundResponse` with a CloudEvent containing `STATE_PROCESS` and the `task_id`, returned immediately
- **Purpose**: Starts one RoadRunner job per process; the jobs run in parallel on the job workers

### 🔎 BackgroundStatus Method
- **Input**: `BackgroundStatusRequest` with the `task_id`
- **Output**: `BackgroundStatusResponse` with a CloudEvent containing the state (`STATE_PROCESS` / `STATE_COMPLETE`), `started_at`, `completed_at` and the results so far, in completion order
- **Errors**: `NOT_FOUND` for unknown or expired tasks (tasks are kept for one hour)

## 🧪 Testing

### 🎯 Unit Tests

```bash
# Run all tests
composer test 🚀

# Run tests with coverage
composer test-coverage 📊

# Static analysis
composer psalm 🔍
```

## 👩‍💻 Development Workflow

### 🔄 Code Generation

```bash
# Regenerate protocol buffer code
composer run-script buf:generate 🦬

# Fix code style
composer run-script cs:fix ✨

# Run static analysis
composer psalm 🔍
```

### 📁 Project Structure

```
basic-grpc-service-php/
├── app/ 📁                    # Application source code
│   ├── config/ ⚙️            # Configuration files
│   └── src/ 💻               # PHP source files
│       ├── Application/ 🏗️   # Spiral application setup
│       ├── Endpoint/ 🎯      # gRPC service implementations
│       └── Utils/ 🛠️         # Utility classes
├── certs/ 🔐                 # TLS certificates
├── proto/ 📡                 # Protocol buffer definitions
├── sdk/ 📦                   # Generated PHP code from proto files
├── tests/ 🧪                 # Test files
├── buf.gen.yaml 🦬          # Buf code generation config
├── buf.yaml 📋              # Buf workspace config
├── .rr.yaml 🛣️              # RoadRunner configuration
└── composer.json 📚         # PHP dependencies
```

## 🌟 Key Features

### ☁️ CloudEvents Integration
All responses are wrapped in CloudEvents format, providing standardized event metadata:

```php
<?php
//...
        $protoData = new Any();
        $protoData->pack($event);

        $cloudevent = new CloudEvent();
        $cloudevent->setId(\uniqid());
        $cloudevent->setSource("basic/v1/hello");
        $cloudevent->setType("greeting");
        $cloudevent->setSpecVersion("1.0");
        $cloudevent->setProtoData($protoData);
```

### ⚡ Background Jobs
`Background` pushes one job per process to the RoadRunner `background` pipeline (in-memory, see `.rr.yaml`) and returns right away:

```php
<?php
//...

        $taskId = $this->tasks->create($processes);
        for ($i = 0; $i < $processes; $i++) {
            $this->queue->push(ProcessJob::NAME, ['taskId' => $taskId, 'index' => $i]);
        }
```

RoadRunner runs the jobs in parallel on its job workers. Each job stores its result under its own key in the RoadRunner KV storage `background`, so parallel jobs never overwrite each other, and `BackgroundStatus` assembles the current state from there:

```php
<?php
//...

    public function invoke(BackgroundTaskStore $store, ExternalCall $externalService, string $taskId, int $index): void
    {
        // simulate a slow external service
        \sleep(\random_int(1, 3));

        $store->addResult($taskId, $index, $externalService->call("service-{$index}", "0.{$index}.1"));
    }
```

### 🤖 ELIZA Chatbot
The Talk utility implements a classic ELIZA chatbot with pattern matching:

```php
<?php
//...

    private static array $requestInputRegexToResponseOptions = [
        "/i need (.*)/" => [
            "Why do you need %s?",
            "Would it really help you to get %s?",
            "Are you sure you need %s?",
        ],
        '/why don\'?t you ([^\?]*)\??/' => [
            "Do you really think I don't %s?",
            "Perhaps eventually I will %s.",
```

## 🚨 Known Issues & Limitations

1. **🚧 Streaming Not Supported**: RoadRunner serves every gRPC method as unary, because its PHP workers handle one request and send one response. Long-running work goes through background jobs instead (see `Background` / `BackgroundStatus`)
2. **🔍 grpcurl & Reflection**: RoadRunner 3 registers the gRPC reflection services itself, but its implementation can only *list* services, not resolve their symbols. Use grpcurl with the descriptor set generated by Buf (`-protoset sdk/descriptor.bin`), which is what the `grpc:*` mise tasks do. The PHP reflection endpoints in `app/src/Endpoint` are not reachable through RoadRunner (the reflection RPC is a bidirectional stream) and are kept as a reference implementation.
3. **🔂 One message per streaming call**: `Talk` and `Background` are proxied as unary calls, so sending more than one request message fails with `cardinality violation`
4. **💾 In-memory background state**: jobs and task state live in RoadRunner's memory drivers, so they are lost when the server restarts
5. **🏭 Production Readiness**: This is a demonstration project; additional hardening needed for production use

## 🤝 Contributing

1. Follow PSR-12 coding standards 📏
2. Run code style fixer: `composer run-script cs:fix` ✨
3. Ensure all tests pass: `composer test` ✅
4. Update protocol buffers if needed: `composer run-script buf:generate` 🔄

## 📚 Dependencies

- 🌀 **Spiral Framework**: Modern PHP framework with dependency injection
- 🛣️ **RoadRunner**: High-performance application server for PHP
- 📡 **gRPC PHP**: Official gRPC extension for PHP
- 📬 **RoadRunner Jobs & KV**: background job queue and in-memory key-value storage
- 🦬 **Buf**: Modern protobuf toolchain

## 📄 License

MIT License - see [LICENSE](./LICENSE) file for details 📋

---

**Note**: This project serves as an educational example of implementing gRPC services in PHP. While functional, consider the streaming limitations when building production services. 🎓✨
