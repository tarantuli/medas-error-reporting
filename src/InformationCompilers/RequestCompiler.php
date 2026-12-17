<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\InformationCompilers;

use Medas\Core\Attributes\Service;

#[Service]
readonly class RequestCompiler extends BaseCompiler
{
    public function compile(string $method, string $uri, int $statusCode): string
    {
        $output = sprintf("%s %s -> %d\n", $method, $uri, $statusCode);

        $this->addDebugInformation($output);
        $this->addRequestHeaders($output);
        $this->addQueryParameters($output);
        $this->addPostBodyInformation($output);
        $this->addServerInformation($output);

        return $this->secretHider->hide($output);
    }
}
