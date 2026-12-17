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

use Medas\ErrorReporting\{
    InformationCompilers\ExceptionCompiler,
    InformationCompilers\SecretHider,
    Mailing\ExceptionMailer
};
use PHPMailer\PHPMailer\PHPMailer;
use PHPUnit\Framework\TestCase;

class ExceptionMailerTest extends TestCase
{
    public function testTheAccountIsTheSender(): void
    {
        self::assertSame('alerts@example.com', $this->fromAddress('alerts@example.com'));
    }

    public function testTheReceiverIsTheSenderWhenTheAccountHasNoAddress(): void
    {
        self::assertSame('dev@example.com', $this->fromAddress('alerts'));
    }

    private function fromAddress(string $username): string
    {
        $exceptionMailer = new ExceptionMailer(
            service(ExceptionCompiler::class),
            service(SecretHider::class),
            true,
            false,
            null,
            'My App',
            465,
            'smtp.example.com',
            $username,
            'secret',
            'dev@example.com'
        );

        /** @var PHPMailer $mailer */
        $mailer = new \ReflectionProperty($exceptionMailer, 'mailer')->getValue($exceptionMailer);

        return $mailer->From;
    }
}
