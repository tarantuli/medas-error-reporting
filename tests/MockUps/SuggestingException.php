<?php

declare(strict_types=1);

namespace Medas\ErrorReportingTest\MockUps;

use Medas\Core\Exceptions\Suggestions;

class SuggestingException extends \Exception implements Suggestions
{
    public function __construct(
        private readonly array $suggestions,
    )
    {
        parent::__construct('something went wrong');
    }

    public function suggestions(): array
    {
        return $this->suggestions;
    }
}
