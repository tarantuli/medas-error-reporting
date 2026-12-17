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
 * Config option `error-reporting.file-name-message-max-length`: how much of the exception's message is used for
 * `{message}` in the name of a log file.
 */
#[Service]
readonly class FileNameMessageMaxLength implements ConfigOption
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
        return 'file-name-message-max-length';
    }

    public function description(): string
    {
        return 'Maximum number of characters from the exception message used in the log file name';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): int
    {
        return 32;
    }
}
