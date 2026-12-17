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

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup};

/**
 * Config group `'error-reporting'`, which holds the config options of this package.
 */
#[Service]
readonly class ErrorReportingGroup implements ConfigGroup
{
    public function parent(): ConfigGroup|null
    {
        return null;
    }

    public function name(): string
    {
        return 'error-reporting';
    }
}
