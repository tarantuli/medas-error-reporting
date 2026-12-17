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

#[Service]
readonly class TraceNormalizer
{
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
