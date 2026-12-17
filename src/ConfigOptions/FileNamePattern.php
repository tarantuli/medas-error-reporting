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
 * Config option `error-reporting.file-name-pattern`: the name of the file `ExceptionLogger` writes an exception to,
 * with `{dateYmd}`, `{timeHi}` and `{message}` as placeholders.
 *
 * @assumes Exceptions that get the same name may replace each other: only the last one is kept.
 */
#[Service]
readonly class FileNamePattern implements ConfigOption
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
        return 'file-name-pattern';
    }

    public function description(): string
    {
        return 'The pattern used to generate the file name. Available placeholders are {dateYmd}, {timeHi} and {message}';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): string
    {
        return '{dateYmd}-{timeHi}_{message}.log';
    }
}
