<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\Normalizing;

use Medas\Core\{Attributes\Service, StringMaker};

/**
 * Turns an exception into an array that can be sent as JSON.
 *
 * @notFor Clients that shouldn't see it: secrets in the message and the trace aren't hidden.
 */
#[Service]
readonly class ThrowableNormalizer
{
    public function __construct(
        private TraceNormalizer $traceNormalizer,
    )
    {
    }

    /**
     * @return array{message: string, code: int|string, fileName: string, lineNumber: int, trace: array<array<string,
     *         mixed>>}
     */
    public function normalize(\Throwable $exception): array
    {
        return [
            'message' => StringMaker::instance()->forceUtf8($exception->getMessage()),
            'code' => $exception->getCode(),
            'fileName' => $exception->getFile(),
            'lineNumber' => $exception->getLine(),
            'trace' => $this->traceNormalizer->normalize($exception),
        ];
    }
}
