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
    Interfaces\BadRequestException,
    Interfaces\DirectoryCreator,
    Interfaces\ExceptionHandler
};
use Medas\ErrorReporting\{
    ConfigOptions,
    InformationCompilers\ExceptionCompiler,
    InformationCompilers\SecretHider,
    NotReported
};

/**
 * Writes every uncaught exception to a file of its own in the log directory. Register it as an exception handler.
 *
 * Exceptions that implement `NotReported` are skipped, and a `BadRequestException` too when that's configured.
 *
 * @sideEffect Creating it creates the log directory.
 * @assumes Only the last of a series is needed: an exception in the same minute, with the same start of its message,
 *          replaces the one before it. So an error that keeps occurring doesn't fill the disk.
 * @see ExceptionCompiler
 */
#[Service]
readonly class ExceptionLogger implements ExceptionHandler
{
    private string $logDirectory;

    public function __construct(
        private ExceptionCompiler $exceptionCompiler,
        private SecretHider       $secretHider,

        #[ConfigValue(ConfigOptions\LogBadRequests::class)]
        private bool              $logBadRequests,

        #[ConfigValue(ConfigOptions\LogExceptions::class)]
        private bool              $logExceptions,

        #[ConfigValue(ConfigOptions\FileNameMessageMaxLength::class)]
        private int               $fileNameMessageMaxLength,

        #[ConfigValue(ConfigOptions\FileNamePattern::class)]
        private string            $fileNamePattern,
        DirectoryCreator          $directoryCreator,

        #[ConfigValue(ConfigOptions\LogDirectory::class)]
        string|null               $logDirectory,
    )
    {
        $this->logDirectory = $logDirectory ?? 'var/log';

        $directoryCreator->create($this->logDirectory);
    }

    public function handleException(\Throwable $exception): bool
    {
        if (!$this->logExceptions || $exception instanceof NotReported) {
            return false;
        }

        if (!$this->logBadRequests && $exception instanceof BadRequestException) {
            return false;
        }

        $filename = $this->getFileName($exception);
        $content = $this->exceptionCompiler->compile($exception);
        $bytes = file_put_contents($filename, $content);

        return $bytes !== false;
    }

    private function getFileName(\Throwable $exception): string
    {
        $replacements = [
            '{dateYmd}' => date('Ymd'),
            '{timeHi}' => date('Hi'),
            '{message}'
                => mb_substr(
                    (string) preg_replace(
                        '/\W+/',
                        '-',
                        strtolower($this->secretHider->hide($exception->getMessage()))
                    ),
                    0,
                    $this->fileNameMessageMaxLength
                ),
        ];

        $fileName = str_replace(
            array_keys($replacements),
            array_values($replacements),
            $this->fileNamePattern
        );

        return $this->logDirectory . DIRECTORY_SEPARATOR . $fileName;
    }
}
