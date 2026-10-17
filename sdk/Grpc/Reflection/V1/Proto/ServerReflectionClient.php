<?php

declare(strict_types=1);
// GENERATED CODE -- DO NOT EDIT!

// Original file comments:
// Copyright 2016 The gRPC Authors
//
// Licensed under the Apache License, Version 2.0 (the "License");
// you may not use this file except in compliance with the License.
// You may obtain a copy of the License at
//
//     http://www.apache.org/licenses/LICENSE-2.0
//
// Unless required by applicable law or agreed to in writing, software
// distributed under the License is distributed on an "AS IS" BASIS,
// WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
// See the License for the specific language governing permissions and
// limitations under the License.
//
// Service exported by server reflection.  A more complete description of how
// server reflection works can be found at
// https://github.com/grpc/grpc/blob/master/doc/server-reflection.md
//
// The canonical version of this proto can be found at
// https://github.com/grpc/grpc-proto/blob/master/grpc/reflection/v1/reflection.proto
//

namespace Grpc\Reflection\V1\Proto;

class ServerReflectionClient extends \Grpc\BaseStub
{
    /**
     * @param string $hostname hostname
     * @param array $opts channel options
     * @param \Grpc\Channel $channel (optional) re-use channel object
     */
    public function __construct($hostname, $opts, $channel = null)
    {
        parent::__construct($hostname, $opts, $channel);
    }

    /**
     * The reflection service is structured as a bidirectional stream, ensuring
     * all related requests go to a single server.
     * @param array $metadata metadata
     * @param array $options call options
     * @return \Grpc\BidiStreamingCall
     */
    public function ServerReflectionInfo($metadata = [], $options = [])
    {
        return $this->_bidiRequest(
            '/grpc.reflection.v1.ServerReflection/ServerReflectionInfo',
            ['\Grpc\Reflection\V1\Proto\ServerReflectionResponse','decode'],
            $metadata,
            $options,
        );
    }
}
