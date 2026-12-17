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
 * Config option `error-reporting.e-mail.subject-pattern`: the subject of the mails, with `{sender}`, `{message}` (its
 * first 100 characters), `{file-name}` and `{line-number}` as placeholders.
 */
#[Service]
readonly class SubjectPattern implements ConfigOption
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
        return 'subject-pattern';
    }

    public function description(): string
    {
        return 'The pattern used to generate the subject. Available placeholders are {message}, {file-name} and {line-number}';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): string
    {
        return '{sender} {message}';
    }
}
