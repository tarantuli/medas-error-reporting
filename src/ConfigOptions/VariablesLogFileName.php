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
 * Config option `error-reporting.variables-log-file-name`: the file in the log directory that `VariableLogger` writes
 * to.
 */
#[Service]
readonly class VariablesLogFileName implements ConfigOption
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
        return 'variables-log-file-name';
    }

    public function description(): string
    {
        return 'The name of the file where logged variables will be saved';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): string
    {
        return 'variables.log';
    }
}
