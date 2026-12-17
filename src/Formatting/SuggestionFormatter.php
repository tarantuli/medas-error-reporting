<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\Formatting;

use Medas\Core\{Attributes\Service, Exceptions\Suggestions};

/**
 * Turns the suggestions of an exception into lines for error reports, indented as
 * @class(Medas\ConsolePrinter\ExceptionPrinter) indents them.
 *
 * @see Suggestions
 */
#[Service]
readonly class SuggestionFormatter
{
    /**
     * @return string[] One line per suggestion, starting with `>`, indented three spaces per indentation level. Empty
     *                  when the exception doesn't implement `Suggestions`, or has none.
     */
    public function lines(\Throwable $exception): array
    {
        if (!$exception instanceof Suggestions) {
            return [];
        }

        $lines = [];

        foreach ($exception->suggestions() as $key => $value) {
            // A string key is the suggestion itself, with its indentation level as the value
            if (is_string($key)) {
                $suggestion = $key;
                $indentation = (int) $value;
            }
            else {
                $suggestion = $value;
                $indentation = 0;
            }

            $lines[] = str_repeat('   ', $indentation) . '>  ' . $suggestion;
        }

        return $lines;
    }
}
