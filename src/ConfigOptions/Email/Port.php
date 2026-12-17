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

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup, Interfaces\ConfigOption};

/**
 * Config option `error-reporting.e-mail.port`: the port of the mail server.
 *
 * @assumes The server expects TLS from the start on it, as is usual on 465. A port for STARTTLS, such as 587, doesn't
 *          work.
 */
#[Service]
readonly class Port implements ConfigOption
{
    public function __construct(
        private EmailGroup $group,
    )
    {
    }

    public function group(): ConfigGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'port';
    }

    public function description(): string
    {
        return 'The port of the e-mail SMTP server';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): int
    {
        return 465;
    }
}
