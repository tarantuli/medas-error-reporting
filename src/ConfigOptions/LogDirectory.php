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
 * Config option `error-reporting.log-directory`: where `ExceptionLogger` and `VariableLogger` write their files. A
 * relative path starts at the working directory. It's created when it doesn't exist.
 */
#[Service]
readonly class LogDirectory implements ConfigOption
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
        return 'log-directory';
    }

    public function description(): string
    {
        return 'The directory where the logs will be saved';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): string
    {
        return 'var/log';
    }
}
