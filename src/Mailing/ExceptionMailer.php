<?php

/*
 * Copyright (c) Patrick Morpey
 *
 * This Source Code Form is subject to the terms of the Mozilla Public
 * License, v. 2.0. If a copy of the MPL was not distributed with this
 * file, You can obtain one at https://mozilla.org/MPL/2.0/.
 */
declare(strict_types=1);

namespace Medas\ErrorReporting\Mailing;

use Medas\Core\{
    Attributes\ConfigValue,
    Attributes\Service,
    Interfaces\BadRequestException,
    Interfaces\ExceptionHandler
};
use Medas\ErrorReporting\{
    ConfigOptions,
    InformationCompilers\ExceptionCompiler,
    InformationCompilers\SecretHider,
    NotReported
};
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Mails every uncaught exception. Register it as an exception handler. It does nothing until the host, username,
 * password and receiver are configured.
 *
 * Exceptions that implement `NotReported` are skipped, and a `BadRequestException` too unless that's configured.
 *
 * @performance The request waits until the mail server has answered. An error that keeps occurring sends a mail every
 *              time.
 * @see ExceptionCompiler
 */
#[Service]
readonly class ExceptionMailer implements ExceptionHandler
{
    private PHPMailer $mailer;

    public function __construct(
        private ExceptionCompiler $exceptionCompiler,
        private SecretHider       $secretHider,

        #[ConfigValue(ConfigOptions\EmailExceptions::class)]
        private bool              $emailExceptions,

        #[ConfigValue(ConfigOptions\Email\EmailBadRequests::class)]
        private bool              $emailBadRequests,

        #[ConfigValue(ConfigOptions\Email\SubjectPattern::class)]
        private string|null       $subjectPattern,

        #[ConfigValue(ConfigOptions\Email\Sender::class)]
        private string|null       $sender,

        #[ConfigValue(ConfigOptions\Email\Port::class)]
        int|null                  $port,

        #[ConfigValue(ConfigOptions\Email\Host::class)]
        string|null               $host,

        #[ConfigValue(ConfigOptions\Email\Username::class)]
        string|null               $username,

        #[ConfigValue(ConfigOptions\Email\Password::class)]
        string|null               $password,

        #[ConfigValue(ConfigOptions\Email\Receiver::class)]
        string|null               $receiver,
    )
    {
        if ($this->emailExceptions
                && $host !== null
                && $port !== null
                && $username !== null
                && $password !== null
                && $receiver !== null) {
            $this->mailer = new PHPMailer(true);

            $this->mailer->isSMTP();

            $this->mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $this->mailer->Host = $host;
            $this->mailer->Port = $port;
            $this->mailer->SMTPAuth = true;
            $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $this->mailer->Username = $username;
            $this->mailer->Password = $password;

            // Most servers refuse a mail without a sender's address, or with one that isn't the account's own
            $this->mailer->From = PHPMailer::validateAddress($username) ? $username : $receiver;

            if ($sender !== null) {
                $this->mailer->FromName = $sender;
            }

            $this->mailer->addAddress($receiver);
        }
    }

    /**
     * Returns whether the mail was sent. When the server refuses it or can't be reached, the reason is lost, so use
     * `ExceptionLogger` as well.
     */
    public function handleException(\Throwable $exception): bool
    {
        if (!$this->emailExceptions || !isset($this->mailer) || $exception instanceof NotReported) {
            return false;
        }

        if (!$this->emailBadRequests && $exception instanceof BadRequestException) {
            return false;
        }

        $mailer = clone $this->mailer;

        $mailer->Subject = $this->getSubject($exception);
        $mailer->Body = $this->exceptionCompiler->compile($exception);

        try {
            return $mailer->send();
        }
        catch (\Throwable) {
            // Silently discard mailing failures — error handling must never itself throw
            return false;
        }
    }

    private function getSubject(\Throwable $exception): string
    {
        $replacements = [
            '{sender}' => $this->sender ?? 'medas',
            '{file-name}' => basename($exception->getFile()),
            '{line-number}' => $exception->getLine(),
            '{message}' => mb_substr($this->secretHider->hide($exception->getMessage()), 0, 100),
        ];

        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $this->subjectPattern ?? '{sender} {message}'
        );
    }
}
