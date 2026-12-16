<?php

declare(strict_types=1);

namespace Medas\ErrorReportingTest\MockUps;

use Medas\Core\Interfaces\{ConfigOption, ConfigOptionController};

/**
 * Has the same value for every option, or fails for every option
 */
readonly class FixedOptionController implements ConfigOptionController
{
    public function __construct(
        private string|\Throwable|null $value,
    )
    {
    }

    public function getValue(ConfigOption $option): mixed
    {
        return $this->value instanceof \Throwable ? throw $this->value : $this->value;
    }

    public function hasValue(ConfigOption $option): bool
    {
        return $this->value !== null;
    }
}
