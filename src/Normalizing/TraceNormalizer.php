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
 * Turns the trace of an exception into an array that can be sent as JSON. Arguments that aren't a scalar are replaced
 * by their type.
 *
 * @notFor Clients that shouldn't see it: secrets in the arguments aren't hidden.
 */
#[Service]
readonly class TraceNormalizer
{
    /**
     * @return array<array{file: string, line: int, function: string, arguments: string[]}>
     */
    public function normalize(\Throwable $exception): array
    {
        $paths = [];

        foreach ($exception->getTrace() as $trace) {
            $arguments = [];

            foreach ($trace['args'] ?? [] as $arg) {
                $type = get_debug_type($arg);

                if (class_exists($type) || !is_scalar($arg)) {
                    $arguments[] = $type;
                }
                else {
                    $arguments[] = StringMaker::instance()->forceUtf8((string) $arg);
                }
            }

            $paths[] = [
                'file' => $trace['file'] ?? '[main]',
                'line' => $trace['line'] ?? 0,
                'function' => $trace['function'],
                'arguments' => $arguments,
            ];
        }

        return $paths;
    }
}
