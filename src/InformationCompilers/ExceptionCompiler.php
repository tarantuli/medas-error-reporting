<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\InformationCompilers;

use Medas\Core\{Attributes\Service, Events\DebugInformationGatherer, Exceptions\TraceFormatter};
use Medas\ErrorReporting\Formatting\SuggestionFormatter;

/**
 * Writes the report of an exception, as it's logged and mailed: the message, suggestions, causes and trace, then the
 * debug events and everything about the current request.
 *
 * @see SecretHider
 */
#[Service]
readonly class ExceptionCompiler extends BaseCompiler
{
    public function __construct(
        private SuggestionFormatter $suggestionFormatter,
        private TraceFormatter      $traceFormatter,
        DebugInformationGatherer    $debugInformationGatherer,
        SecretHider                 $secretHider,
    )
    {
        parent::__construct($debugInformationGatherer, $secretHider);
    }

    /**
     * Returns the report, without secrets and e-mail addresses.
     */
    public function compile(\Throwable $exception): string
    {
        $output = '';

        $this->addExceptionMessage($output, $exception);
        $this->addSuggestions($output, $exception);
        $this->addChainedExceptions($output, $exception);
        $this->addTraceInformation($output, $exception);
        $this->addDebugInformation($output);
        $this->addRequestHeaders($output);
        $this->addQueryParameters($output);
        $this->addPostBodyInformation($output);
        $this->addServerInformation($output);

        return $this->secretHider->hide($output);
    }

    private function addExceptionMessage(string &$output, \Throwable $exception): void
    {
        $output .= sprintf(
            "%s\n\n%s:%u\n   %s\n\n",
            $exception::class,
            $exception->getFile(),
            $exception->getLine(),
            $exception->getMessage()
        );
    }

    private function addSuggestions(string &$output, \Throwable $exception): void
    {
        $lines = $this->suggestionFormatter->lines($exception);

        if ($lines === []) {
            return;
        }

        $output .= "\n=== SUGGESTIONS ===\n\n";
        $output .= implode("\n", $lines) . "\n\n";
    }

    private function addChainedExceptions(string &$output, \Throwable $exception): void
    {
        $previous = $exception->getPrevious();

        if ($previous === null) {
            return;
        }

        $output .= "\n=== CAUSED BY ===\n\n";

        while ($previous !== null) {
            $output .= sprintf(
                "%s\n\n%s:%u\n   %s\n\n",
                $previous::class,
                $previous->getFile(),
                $previous->getLine(),
                $previous->getMessage()
            );

            $previous = $previous->getPrevious();
        }
    }

    private function addTraceInformation(string &$output, \Throwable $exception): void
    {
        $output .= "\n=== TRACE ===\n\n";
        $output .= $this->traceFormatter->toString($exception->getTrace());
    }
}
