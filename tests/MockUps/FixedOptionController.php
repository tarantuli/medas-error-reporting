<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReportingTest\MockUps;

use Medas\Core\Interfaces\{ConfigOption, ConfigOptionController};

/**
 * Has the same value for every option, or fails for every option
 */
readonly class FixedOptionController implements ConfigOptionController
{
    public function __construct(
        private string|\Throwable|null $value,
    )
    {
    }

    public function getValue(ConfigOption $option): mixed
    {
        return $this->value instanceof \Throwable ? throw $this->value : $this->value;
    }

    public function hasValue(ConfigOption $option): bool
    {
        return $this->value !== null;
    }
}
