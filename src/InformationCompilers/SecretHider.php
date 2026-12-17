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

use Medas\Core\{
    Attributes\ConfigValue,
    Attributes\Service,
    CachedImplementorList,
    Interfaces\ConfigOption,
    Interfaces\ConfigOptionController,
    Interfaces\IsSensitive
};
use Medas\ErrorReporting\ConfigOptions\SecretNames;

/**
 * Takes passwords, tokens and other secrets out of a report, and every e-mail address.
 *
 * One value turns up in many places: the body, a header, the server values, an argument in the trace, a debug event.
 * So this doesn't look for the places, but for the values. Wherever the report has one of these, it gets a placeholder
 * instead:
 *
 * - what the request sent under a name that says it's secret, and every cookie;
 * - the configured value of every option that implements @class(Medas\Core\Interfaces\IsSensitive).
 *
 * E-mail addresses are recognised by what they look like, so also those from elsewhere, such as the database.
 *
 * @notFor Secrets that are in neither, such as a password typed in the console or a token that's generated. Mark the
 *         parameters that take those with `#[\SensitiveParameter]`, which keeps them out of every trace.
 */
#[Service]
readonly class SecretHider
{
    private const string PLACEHOLDER = '[hidden]';

    private const string SECRET_NAME = '/passw|passphrase|secret|token|credential|authori[sz]ation|cookie|session.?id'
        . '|auth.?pw|api.?key|private.?key|encryption.?key|(otp|backup).?code|^code$/i';

    // A shorter value would also match parts of ordinary words and numbers
    private const int MIN_LENGTH = 4;

    // Long values may be cut off in a trace or debug event; those are recognised by this much of their start
    private const int RECOGNISABLE_LENGTH = 16;

    // Also as it looks in a URL, with %40. The lengths are the longest an address may have: without them, one long
    // value, like an uploaded file, would exceed PHP's limits. The domain ends in letters only, so package@1.2.3 stays.
    private const string EMAIL_ADDRESS = '/[\w.%+\-\x80-\xff][\w.%+\-\'\x80-\xff]{0,63}(?:@|%40)'
        . '(?:[\w\-\x80-\xff]{1,63}\.){1,10}(?:xn--[a-z0-9\-]{1,59}|[a-z]{2,63})/i';

    private CachedImplementorList $sensitiveServices;

    public function __construct(
        private ConfigOptionController $optionController,

        /** Names besides the usual ones, exactly as the request has them. */
        #[ConfigValue(SecretNames::class)]
        private array                  $secretNames,
    )
    {
        $this->sensitiveServices = new CachedImplementorList(IsSensitive::class);
    }

    /**
     * @param string|null $body The raw request body; null reads the one of the current request.
     */
    public function hide(string $report, string|null $body = null): string
    {
        $body ??= (string) file_get_contents('php://input');
        $bodyData = $this->parseBody($body);

        // Without its names there's no telling what is secret in it
        if ($bodyData === null) {
            $report = str_replace($body, self::PLACEHOLDER, $report);
            $bodyData = [];
        }

        parse_str((string) parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY), $refererData);

        $values = [
            ...array_filter(array_values($_COOKIE), is_string(...)),
            ...$this->secretValues($_SERVER),
            ...$this->secretValues($_GET),
            ...$this->secretValues($_POST),
            ...$this->secretValues($refererData),
            ...$this->secretValues($bodyData),
            ...$this->configuredSecrets(),
        ];

        return $this->hideEmailAddresses($this->replace($report, $values));
    }

    /**
     * @return array<mixed>|null Null for a body that can't be read.
     */
    private function parseBody(string $body): array|null
    {
        if (trim($body) === '') {
            return [];
        }

        if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/x-www-form-urlencoded')) {
            parse_str($body, $data);

            return $data;
        }

        $data = json_decode($body, true);

        return is_array($data) ? $data : null;
    }

    /**
     * @return string[]
     */
    private function configuredSecrets(): array
    {
        $values = [];

        // The exception being reported may be about the configuration itself, and reporting it must never throw
        try {
            foreach ($this->sensitiveServices->get() as $option) {
                if ($option instanceof ConfigOption) {
                    $values = [...$values, ...$this->configuredSecret($option)];
                }
            }
        }
        catch (\Throwable) {
        }

        return $values;
    }

    /**
     * @return string[]
     */
    private function configuredSecret(ConfigOption $option): array
    {
        try {
            $value = $this->optionController->hasValue($option)
                ? $this->optionController->getValue($option)
                : null;
        }
        catch (\Throwable) {
            return [];
        }

        $values = $this->secretValues([$value], true);

        // A URL like smtps://username:password@host: the password may also turn up by itself
        $password = is_string($value) ? parse_url($value, PHP_URL_PASS) : null;

        return is_string($password) ? [...$values, $password, rawurldecode($password)] : $values;
    }

    /**
     * @param array<mixed> $data
     * @return string[]
     */
    private function secretValues(array $data, bool $isSecret = false): array
    {
        $values = [];

        foreach ($data as $name => $value) {
            $isSecretValue = $isSecret || $this->isSecretName((string) $name);

            if (is_array($value)) {
                $values = [...$values, ...$this->secretValues($value, $isSecretValue)];
            }
            elseif ($isSecretValue && (is_string($value) || is_int($value))) {
                // The scheme of an Authorization header stays readable: "Bearer [hidden]"
                $values[] = (string) preg_replace('/^(Bearer|Basic) /i', '', (string) $value);
            }
        }

        return $values;
    }

    private function isSecretName(string $name): bool
    {
        return in_array($name, $this->secretNames, true)
            || preg_match(self::SECRET_NAME, $name) === 1;
    }

    private function hideEmailAddresses(string $report): string
    {
        // Nothing at all is better than a report that may have an address in it
        return preg_replace(self::EMAIL_ADDRESS, self::PLACEHOLDER, $report) ?? self::PLACEHOLDER;
    }

    /**
     * @param string[] $values
     */
    private function replace(string $report, array $values): string
    {
        $spellings = [];

        foreach ($values as $value) {
            if (strlen($value) >= self::MIN_LENGTH) {
                $spellings = [...$spellings, ...$this->spellings($value)];
            }
        }

        $spellings = array_unique($spellings);

        if ($spellings === []) {
            return $report;
        }

        // strtr() replaces the longest value first, and never looks in what it has put in place
        $report = strtr($report, array_fill_keys($spellings, self::PLACEHOLDER));

        foreach ($spellings as $spelling) {
            if (strlen($spelling) > self::RECOGNISABLE_LENGTH) {
                $report = $this->hideCutOff($report, $spelling);
            }
        }

        return $report;
    }

    /**
     * The value as it is, and as it looks in JSON, a URL and a form body
     *
     * @return string[]
     */
    private function spellings(string $value): array
    {
        $spellings = [$value, rawurlencode($value), urlencode($value)];

        $jsonFlags = [
            0,
            JSON_UNESCAPED_SLASHES,
            JSON_UNESCAPED_UNICODE,
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        ];

        foreach ($jsonFlags as $flags) {
            $json = json_encode($value, $flags);

            if ($json !== false) {
                $spellings[] = substr($json, 1, -1);
            }
        }

        return array_unique($spellings);
    }

    private function hideCutOff(string $report, string $value): string
    {
        $start = preg_quote(substr($value, 0, self::RECOGNISABLE_LENGTH), '/');

        // Only a piece of this very value: a secret may start like something harmless, such as a path or URL
        $hidden = preg_replace_callback(
            "/$start\S*+/",
            static fn(array $match): string
                => str_starts_with($value, rtrim($match[0], "….,;'\")]}"))
                    ? self::PLACEHOLDER
                    : $match[0],
            $report
        );

        // Nothing at all is better than a report with a secret in it
        return $hidden ?? self::PLACEHOLDER;
    }
}
