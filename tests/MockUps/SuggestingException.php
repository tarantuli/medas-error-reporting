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

use Medas\Core\Exceptions\Suggestions;

class SuggestingException extends \Exception implements Suggestions
{
    public function __construct(
        private readonly array $suggestions,
    )
    {
        parent::__construct('something went wrong');
    }

    public function suggestions(): array
    {
        return $this->suggestions;
    }
}
