<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\ConfigOptions;

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup, Interfaces\ConfigOption};

/**
 * Config option `error-reporting.log-exceptions`: whether `ExceptionLogger` writes uncaught exceptions to a file. When
 * it's off, bad requests aren't logged either.
 */
#[Service]
readonly class LogExceptions implements ConfigOption
{
    public function __construct(
        private ErrorReportingGroup $group,
    )
    {
    }

    public function group(): ConfigGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'log-exceptions';
    }

    public function description(): string
    {
        return 'Whether to log exceptions';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): true
    {
        return true;
    }
}
