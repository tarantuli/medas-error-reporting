<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

use Medas\ErrorReporting\Logging\VariableLogger;

if (!function_exists('varlog')) {
    /**
     * Writes variables to the variables log, with the expressions they were passed as. For debugging only.
     *
     * @example varlog($invoice, $invoice->lines);
     * @see VariableLogger
     */
    function varlog(mixed ...$values): void
    {
        service(VariableLogger::class)->logFromGlobalFunction(...$values);
    }
}
