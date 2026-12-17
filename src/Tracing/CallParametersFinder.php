<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\Tracing;

use Medas\Core\Attributes\Service;

/**
 * Finds the expressions that were passed in a call, by reading the source code. `VariableLogger` uses them as names for
 * the values.
 */
#[Service]
readonly class CallParametersFinder
{
    private const array OPENING = ['(', '[', '{', '${', '#['];
    private const array CLOSING = [')', ']', '}'];

    /**
     * @param int $line Where the call is. The first call from there on is used.
     * @param bool $isFunction Whether it's a function rather than a method.
     * @return string[] The expressions as they're written, without comments. Empty when the call can't be found.
     */
    public function find(string $file, int $line, string $name, bool $isFunction = false): array
    {
        // There's no such file for a call in eval()'d code
        $source = @file_get_contents($file);

        if ($source === false) {
            return [];
        }

        $tokens = array_values(array_filter(
            \PhpToken::tokenize($source),
            static fn(\PhpToken $token): bool => !$token->is([T_COMMENT, T_DOC_COMMENT])
        ));

        foreach ($tokens as $index => $token) {
            if ($token->line >= $line && $this->isCall($tokens, $index, $name, $isFunction)) {
                return $this->arguments($tokens, $index + 1);
            }
        }

        return [];
    }

    /**
     * @param \PhpToken[] $tokens
     */
    private function isCall(array $tokens, int $index, string $name, bool $isFunction): bool
    {
        $isMethod = ($tokens[$index - 1] ?? null)?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR]) ?? false;

        if ($isMethod === $isFunction || ltrim($tokens[$index]->text, '\\') !== $name) {
            return false;
        }

        $next = $tokens[$index + 1] ?? null;

        if ($next?->is(T_WHITESPACE)) {
            $next = $tokens[$index + 2] ?? null;
        }

        return $next?->is('(') ?? false;
    }

    /**
     * @param \PhpToken[] $tokens
     * @return string[]
     */
    private function arguments(array $tokens, int $start): array
    {
        $arguments = [];
        $argument = '';
        $depth = 0;

        foreach (array_slice($tokens, $start) as $token) {
            if ($token->is(self::CLOSING) && --$depth === 0) {
                break;
            }

            if ($depth === 1 && $token->is(',')) {
                $arguments[] = trim($argument);
                $argument = '';
            }
            elseif ($depth > 0) {
                $argument .= $token->text;
            }

            if ($token->is(self::OPENING)) {
                ++$depth;
            }
        }

        // Nothing follows a trailing comma
        if (trim($argument) !== '') {
            $arguments[] = trim($argument);
        }

        return $arguments;
    }
}
