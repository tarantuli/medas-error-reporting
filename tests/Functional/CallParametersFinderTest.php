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

use Medas\ErrorReporting\Tracing\CallParametersFinder;
use PHPUnit\Framework\{Attributes\DataProvider, TestCase};

class CallParametersFinderTest extends TestCase
{
    /**
     * @return array<string, array{string, string, bool, string[]}>
     */
    public static function calls(): array
    {
        return [
            'method' => ['$this->logger->log($a, $b->c);', 'log', false, ['$a', '$b->c']],
            'nullsafe method' => ['$logger?->log($a);', 'log', false, ['$a']],
            'function' => ['varlog($a, $b);', 'varlog', true, ['$a', '$b']],
            'function with a leading backslash' => ['\varlog($a);', 'varlog', true, ['$a']],
            'function of the same name as the method' => ['$x = log(2); $y->log($a);', 'log', false, ['$a']],
            'nested commas' => [
                'varlog([$a, $b], f($c, 1), "{$d}, e", fn($x) => [$x]);',
                'varlog',
                true,
                ['[$a, $b]', 'f($c, 1)', '"{$d}, e"', 'fn($x) => [$x]'],
            ],
            'several lines' => ["varlog(\n    \$a, // why\n    \$b,\n);", 'varlog', true, ['$a', '$b']],
            'no arguments' => ['varlog();', 'varlog', true, []],
            'no call' => ['$varlog = 1;', 'varlog', true, []],
        ];
    }

    /**
     * @param string[] $expected
     */
    #[DataProvider('calls')]
    public function testFind(string $code, string $name, bool $isFunction, array $expected): void
    {
        $file = tempnam(sys_get_temp_dir(), 'medas');

        file_put_contents($file, "<?php\n\n" . $code);

        try {
            self::assertSame($expected, new CallParametersFinder()->find($file, 3, $name, $isFunction));
        }
        finally {
            unlink($file);
        }
    }

    public function testMissingFile(): void
    {
        self::assertSame([], new CallParametersFinder()->find(__DIR__ . '/missing', 1, 'log'));
    }
}
