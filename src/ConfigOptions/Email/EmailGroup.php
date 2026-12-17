<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\ConfigOptions\Email;

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup};
use Medas\ErrorReporting\ConfigOptions\ErrorReportingGroup;

/**
 * Config group `'e-mail'` in `error-reporting`, which holds the mail server and what `ExceptionMailer` sends with it.
 */
#[Service]
readonly class EmailGroup implements ConfigGroup
{
    public function __construct(
        private ErrorReportingGroup $group,
    )
    {
    }

    public function parent(): ConfigGroup|null
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'e-mail';
    }
}
