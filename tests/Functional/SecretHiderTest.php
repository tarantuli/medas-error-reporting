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
    InformationCompilers\RequestCompiler,
    InformationCompilers\SecretHider,
    Printing\CliExceptionPrinter
};
use Medas\ErrorReportingTest\MockUps\FixedOptionController;
use PHPUnit\Framework\{Attributes\DataProvider, TestCase};

class SecretHiderTest extends TestCase
{
    private const string PASSWORD = 'Ka/as "é" 12';

    public static function emailAddresses(): array
    {
        return [
            'database error' => [
                "Duplicate entry '[hidden]' for key 'users.email'",
                "Duplicate entry 'jan.de-vries+x@mail.example.com' for key 'users.email'",
            ],
            'in JSON' => ['{"email":"[hidden]"}', '{"email":"Jan@Example.NL"}'],
            'in a URL' => ['/x?email=[hidden]&page=2', '/x?email=jan%40example.com&page=2'],
            'end of a sentence' => ['Sent to [hidden].', 'Sent to jan@example.com.'],
            'apostrophe' => ['<[hidden]>', "<o'brien@example.com>"],
            'accents' => ['to [hidden]', "to jos\u{e9}@caf\u{e9}.example.com"],
            'no address: version' => ['package@1.2.3', 'package@1.2.3'],
            'no address: attribute' => ['@class(Foo) @see Foo.php', '@class(Foo) @see Foo.php'],
        ];
    }

    private array $server;

    public function testASecretIsHiddenWhereverItIs(): void
    {
        $body = json_encode(['username' => 'jan', 'password' => self::PASSWORD, 'nested' => ['otpCode' => '482913']]);
        $report = "trace: " . self::PASSWORD . "\ncode: 482913\nat 13:06 by jan\n$body";
        $hidden = $this->hider()->hide($report, $body);

        self::assertSame(
            "trace: [hidden]\ncode: [hidden]\nat 13:06 by jan\n"
                . '{"username":"jan","password":"[hidden]","nested":{"otpCode":"[hidden]"}}',
            $hidden
        );
    }

    public function testATokenIsHiddenAlsoWhenItIsCutOff(): void
    {
        $token = 'eyJ0eXAiOiJKV1Qi.' . str_repeat('Ab9_', 80);
        $_SERVER['HTTP_AUTHORIZATION'] = "Bearer $token";

        self::assertSame(
            "Bearer [hidden]\nBearer [hidden]",
            $this->hider()->hide("Bearer $token\nBearer " . substr($token, 0, 193), '')
        );
    }

    public function testCookiesAndQueryParametersAreHidden(): void
    {
        $_COOKIE = ['sid' => 'cookie-123'];
        $_GET = ['token' => 'a b+c/d'];

        self::assertSame(
            'sid=[hidden] /x?token=[hidden]',
            $this->hider()->hide('sid=cookie-123 /x?token=a%20b%2Bc%2Fd', '')
        );
    }

    public function testABodyThatCannotBeReadIsHiddenWhole(): void
    {
        $body = '{"password": "half';

        self::assertSame('body: [hidden]', $this->hider()->hide("body: $body", $body));
    }

    public function testAnApplicationCanNameItsOwnSecrets(): void
    {
        $body = '{"value":"Correct-Horse-42"}';

        self::assertSame($body, $this->hider()->hide($body, $body));
        self::assertSame('{"value":"[hidden]"}', $this->hider(['value'])->hide($body, $body));
    }

    /**
     * Email\Password is an option of this package that implements IsSensitive
     */
    public function testTheValueOfASensitiveOptionIsHidden(): void
    {
        self::assertSame(
            'could not sign in with [hidden]',
            $this->hider(configured: 'smtp-password')->hide('could not sign in with smtp-password', '')
        );
    }

    public function testThePasswordInAConfiguredUrlIsHidden(): void
    {
        $hider = $this->hider(configured: 'smtps://jan:p%40ssword@mail.example.com:465');

        self::assertSame(
            'connecting to [hidden] with [hidden]',
            $hider->hide('connecting to smtps://jan:p%40ssword@mail.example.com:465 with p@ssword', '')
        );
    }

    public function testTextThatOnlyStartsLikeASecretStays(): void
    {
        self::assertSame('/home/overs8/account-backend/src/Foo.php', $this->hider(configured: '/home/overs8/account-backend/keys/private.pem')
            ->hide('/home/overs8/account-backend/src/Foo.php', ''));
    }

    public function testAReportIsMadeWhenTheConfigurationCannotBeRead(): void
    {
        self::assertSame(
            'report',
            $this->hider(configured: new \RuntimeException())->hide('report', '')
        );
    }

    public function testAShortValueIsLeftAlone(): void
    {
        $body = '{"password":"1"}';

        self::assertSame("13:11 $body", $this->hider()->hide("13:11 $body", $body));
    }

    #[DataProvider('emailAddresses')]
    public function testEmailAddressesAreHiddenWhereverTheyComeFrom(string $expected, string $report): void
    {
        self::assertSame($expected, $this->hider()->hide($report, ''));
    }

    public function testALongTextIsNoProblem(): void
    {
        $report = str_repeat('a1.', 300_000);

        self::assertSame($report, $this->hider()->hide($report, ''));
    }

    private function hider(array $secretNames = [], string|\Throwable|null $configured = null): SecretHider
    {
        return new SecretHider(new FixedOptionController($configured), $secretNames);
    }

    /**
     * The text of both the log file and the e-mail
     */
    public function testTheReportOfAnExceptionHasNoSecrets(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer secret-backend-token';
        $_GET = ['token' => 'secret-link-token'];

        try {
            $this->failWith('secret-backend-token');
        }
        catch (\RuntimeException $exception) {
            $report = service(ExceptionCompiler::class)->compile($exception);
        }

        self::assertStringContainsString('[hidden]', $report);
        self::assertStringNotContainsString('secret-backend-token', $report);
        self::assertStringNotContainsString('secret-link-token', $report);
    }

    private function failWith(string $argument): never
    {
        throw new \RuntimeException("refused $argument");
    }

    public function testTheOutputOnTheConsoleHasNoSecrets(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer secret-backend-token';

        ob_start();
        service(CliExceptionPrinter::class)
            ->handleException(new \RuntimeException('secret-backend-token refused for jan@example.com'));
        $output = (string) ob_get_clean();

        self::assertStringContainsString('[hidden] refused for [hidden]', $output);
        self::assertStringNotContainsString('secret-backend-token', $output);
    }

    public function testTheReportOfARequestHasNoSecrets(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer secret-backend-token';
        $report = service(RequestCompiler::class)->compile('GET', '/accounts', 500);

        self::assertStringContainsString('Bearer [hidden]', $report);
        self::assertStringNotContainsString('secret-backend-token', $report);
    }

    protected function setUp(): void
    {
        $this->server = $_SERVER;
        $_GET = [];
        $_POST = [];
        $_COOKIE = [];
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->server;
        $_GET = [];
        $_COOKIE = [];
    }
}
