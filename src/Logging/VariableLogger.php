<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\Logging;

use Medas\Core\{
    Attributes\ConfigValue,
    Attributes\Service,
    Interfaces\DirectoryCreator,
    StringMaker
};
use Medas\ErrorReporting\{ConfigOptions, Tracing\CallParametersFinder};

/**
 * Writes the values of variables to a log file, for debugging, with the file and line of the call and the expressions
 * that were passed. The global function `varlog()` does the same without needing the service.
 *
 * @notFor Code that goes to production: nothing is hidden in this file, and nothing limits its size.
 * @sideEffect Creating it creates the log directory.
 */
#[Service]
readonly class VariableLogger
{
    private StringMaker\Settings $stringMakerSettings;
    private string $fileName;

    public function __construct(
        private CallParametersFinder $callParametersFinder,
        DirectoryCreator             $directoryCreator,

        #[ConfigValue(ConfigOptions\LogDirectory::class)]
        string|null                  $logDirectory,

        #[ConfigValue(ConfigOptions\VariablesLogFileName::class)]
        string|null                  $variablesLogFileName,
    )
    {
        $logDirectory ??= 'var/log';
        $variablesLogFileName ??= 'variables.log';

        $directoryCreator->create($logDirectory);

        $this->stringMakerSettings = new StringMaker\Settings(
            forceUtf8: true,
            alwaysAddClass: true
        );

        $this->fileName = $logDirectory . DIRECTORY_SEPARATOR . $variablesLogFileName;
    }

    /**
     * Adds the variables to the log. The names come from the source code of the line that calls it, so with two calls
     * on one line, both get the names of the first.
     *
     * @example $this->variableLogger->log($invoice, $invoice->lines);
     */
    public function log(mixed ...$variables): void
    {
        $caller = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 1)[0];

        $callParameterNames = $this->callParametersFinder->find(
            $caller['file'],
            $caller['line'],
            'log'
        );

        $this->logWithCaller($caller, $callParameterNames, $variables);
    }

    /**
     * Does the same as `log()`, for the code that called `varlog()`.
     *
     * @internal Only for `varlog()`: it takes the file and line of the caller's caller.
     */
    public function logFromGlobalFunction(mixed ...$variables): void
    {
        $caller = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2)[1];

        $callParameterNames = $this->callParametersFinder->find(
            $caller['file'],
            $caller['line'],
            'varlog',
            true
        );

        $this->logWithCaller($caller, $callParameterNames, $variables);
    }

    private function logWithCaller(array $caller, array $callParameterNames, array $variables): void
    {
        $header = sprintf("%s:%u\n", $caller['file'], $caller['line']);

        file_put_contents($this->fileName, $header, FILE_APPEND);

        // Named arguments have their name as the key
        foreach (array_values($variables) as $i => $variable) {
            $content = $this->getContent(
                $callParameterNames[$i] ?? 'argument ' . ($i + 1),
                $variable
            );

            file_put_contents($this->fileName, $content, FILE_APPEND);
        }
    }

    private function getContent(string $name, mixed $variable): string
    {
        return sprintf("%s  -  %s\n", date('Y-m-d H:i:s'), $name)
            . '   '
            . StringMaker::instance()->fromVariable($variable, $this->stringMakerSettings)
            . "\n\n";
    }
}
