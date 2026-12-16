<?php

declare(strict_types=1);

namespace Medas\ErrorReporting\ConfigOptions;

use Medas\Core\{Attributes\Service, Interfaces\ConfigGroup, Interfaces\ConfigOption};

#[Service]
readonly class SecretNames implements ConfigOption
{
    public function __construct(
        private ErrorReportingGroup $group,
    )
    {
    }

    public function group(): ConfigGroup
    {
        return $this->group;
    }

    public function name(): string
    {
        return 'secret-names';
    }

    public function description(): string
    {
        return 'Names of request fields whose value is hidden in reports, besides the usual ones like "password"';
    }

    public function hasDefault(): bool
    {
        return true;
    }

    public function default(): array
    {
        return [];
    }
}
