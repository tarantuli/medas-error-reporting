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
 * Config option `error-reporting.secret-names`: names of request fields that `SecretHider` hides the value of, besides
 * those it recognises itself, like `password` and `token`. Use it for personal data as well.
 *
 * @assumes A name is written exactly as in the request, so upper and lower case matter.
 */
#[Service]
readonly class SecretNames implements ConfigOption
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
        return 'secret-names';
    }

    public function description(): string
    {
        return 'Names of request fields whose value is hidden in reports, besides the usual ones like "password"';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): array
    {
        return [];
    }
}
