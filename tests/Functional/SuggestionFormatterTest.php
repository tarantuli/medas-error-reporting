<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReportingTest\Functional;

use Medas\ErrorReporting\Formatting\SuggestionFormatter;
use Medas\ErrorReportingTest\MockUps\SuggestingException;
use PHPUnit\Framework\TestCase;

class SuggestionFormatterTest extends TestCase
{
    public function testExceptionWithoutSuggestions(): void
    {
        self::assertSame(
            [],
            new SuggestionFormatter()->lines(new \RuntimeException('no suggestions'))
        );
    }

    public function testPlainSuggestions(): void
    {
        $exception = new SuggestingException(['check the configuration', 'install the bridge package']);

        self::assertSame(
            ['>  check the configuration', '>  install the bridge package'],
            new SuggestionFormatter()->lines($exception),
        );
    }

    public function testIndentedSuggestions(): void
    {
        $exception = new SuggestingException([
            'bind one of these' => 0,
            'Foo\Bar' => 1,
            'Foo\Baz' => 1,
        ]);

        self::assertSame(
            ['>  bind one of these', '   >  Foo\Bar', '   >  Foo\Baz'],
            new SuggestionFormatter()->lines($exception),
        );
    }
}
