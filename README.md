# medas-error-reporting

Part of the [Medas framework](https://github.com/tarantuli/medas-core).

## Description

Exception logging, exception email alerting, and debug variable logging. `ExceptionLogger` and `ExceptionMailer` implement `ExceptionHandler`, as does `CliExceptionPrinter`, so they can be registered as the framework's exception handlers. `VariableLogger` is called explicitly.

**Services:**

| Class                 | Purpose                                                                               |
|-----------------------|---------------------------------------------------------------------------------------|
| `ExceptionLogger`     | Writes formatted exception reports to timestamped files in `var/log/`                 |
| `ExceptionMailer`     | Sends exception reports via SMTP (PHPMailer)                                          |
| `VariableLogger`      | Appends variable dumps with caller location to `var/log/variables.log`                |
| `ThrowableNormalizer` | Converts a `\Throwable` to a plain array (used by `JsonHandler`)                      |
| `TraceNormalizer`     | Converts a stack trace to a plain array of `{file, line, function, arguments}` frames |
| `CliExceptionPrinter` | Prints an uncaught exception with its trace and arguments on the console              |
| `SuggestionFormatter` | Turns the suggestions of an exception that implements `Suggestions` into lines        |

The reports that `ExceptionLogger` and `ExceptionMailer` send, and the output of `CliExceptionPrinter`, include the suggestions of an exception that implements `Suggestions`, right after its message.

`ExceptionLogger` writes one file per exception, naming it via a configurable `{dateYmd}-{timeHi}_{message}.log` pattern. An exception that gets the same name as an earlier one, so in the same minute and with the same start of the message, replaces it. `BadRequestException`s (4xx HTTP errors) can be suppressed independently of other exceptions.

An exception class that implements `NotReported` is never logged or mailed, whatever the configuration says. Use it for exceptions that describe an expected situation rather than a fault, like a service that isn't running or an authorization that has to be renewed, so they don't bury the real errors.

**Secrets are hidden.** `SecretHider` replaces the passwords, tokens, codes and cookies of the current request, and the configured value of every option that implements `IsSensitive`, by `[hidden]`, wherever a report has them, also one printed by `CliExceptionPrinter`: the message, the trace, debug events, headers, query parameters, the body and the server values. For the request it goes by the name a value was sent under, like `password`, `token` or `Authorization`; add names of your own with `error-reporting.secret-names`. Values shorter than 4 characters are left alone. Secrets that are in neither, such as a password typed in the console, aren't recognised: mark the parameters that take those with `#[\SensitiveParameter]`.

Everything that looks like an e-mail address is hidden too, wherever it comes from, so also an address from the database in a "Duplicate entry" error. For other personal data in requests, such as names and phone numbers, add the field names to `error-reporting.secret-names`.

`ExceptionMailer` is only active when all SMTP fields are configured. It connects with implicit TLS, usually on port 465, and sends from the username when that's an e-mail address, and otherwise from the receiver's address. It clones the PHPMailer instance per sending so the service remains stateless between calls. Mailing failures are silently discarded to ensure that error handling itself never throws.

`VariableLogger` reads the source file at the call site to extract the actual argument expressions passed to `log()`, so the log file entry shows the variable name alongside its value rather than just a positional index. The global function `varlog()` does the same. Secrets are **not** hidden in this file.

## Configuration options

**Logging:**

| Option                                         | Default                            | Description                                                               |
|------------------------------------------------|------------------------------------|---------------------------------------------------------------------------|
| `error-reporting.log-exceptions`               | `true`                             | Write exception files to disk                                             |
| `error-reporting.log-bad-requests`             | `true`                             | Also log 4xx `BadRequestException` instances                              |
| `error-reporting.log-directory`                | `var/log`                          | Directory for log files                                                   |
| `error-reporting.file-name-pattern`            | `{dateYmd}-{timeHi}_{message}.log` | Log file name pattern                                                     |
| `error-reporting.file-name-message-max-length` | `32`                               | Maximum characters from the exception message in the file name            |
| `error-reporting.secret-names`                 | `[]`                               | Names of request fields to hide in reports, besides the usual ones        |
| `error-reporting.variables-log-file-name`      | `variables.log`                    | File name for `VariableLogger` output                                     |
| `core.trace-argument-max-length`               | `156`                              | Maximum length of a string argument in a trace; an option of `medas-core` |

**Email:**

| Option                                       | Default              | Description                                                                         |
|----------------------------------------------|----------------------|-------------------------------------------------------------------------------------|
| `error-reporting.e-mail-exceptions`          | `true`               | Send exception e-mails, once the fields below are set                               |
| `error-reporting.e-mail.e-mail-bad-requests` | `false`              | Also e-mail 4xx exceptions                                                          |
| `error-reporting.e-mail.host`                | none                 | SMTP host                                                                           |
| `error-reporting.e-mail.port`                | `465`                | SMTP port, for implicit TLS                                                         |
| `error-reporting.e-mail.username`            | none                 | SMTP username, and the sender when it's an e-mail address                           |
| `error-reporting.e-mail.password`            | none                 | SMTP password                                                                       |
| `error-reporting.e-mail.sender`              | none                 | Display name for the From field                                                     |
| `error-reporting.e-mail.receiver`            | none                 | Recipient e-mail address                                                            |
| `error-reporting.e-mail.subject-pattern`     | `{sender} {message}` | E-mail subject; supports `{sender}`, `{file-name}`, `{line-number}` and `{message}` |

## Usage

### Package developer context

Register the package and wire `ExceptionLogger` and `ExceptionMailer` as exception handlers:

```php
use Medas\ErrorReporting\ErrorReportingPackage;

ErrorReportingPackage::instance();
```

**Registering exception handlers:**

```php
use Medas\ErrorReporting\Logging\ExceptionLogger;
use Medas\ErrorReporting\Mailing\ExceptionMailer;

// In your ServiceConfig or bootstrap
$config->addExceptionHandlers(
    ExceptionLogger::class,
    ExceptionMailer::class,
);
```

Every registered handler gets every uncaught exception, also after another one has returned `true`. Only when none of them does is the exception written to `STDERR`.

**Debug variable logging:**

```php
use Medas\ErrorReporting\Logging\VariableLogger;
use Medas\Core\Attributes\Service;

#[Service]
readonly class InvoiceProcessor
{
    public function __construct(
        private VariableLogger $logger,
    ) {}

    public function process(Invoice $invoice, array $lines): void
    {
        // Logs both variables with their names extracted from source
        $this->logger->log($invoice, $lines);
        // Writes to var/log/variables.log:
        //   /path/to/InvoiceProcessor.php:18
        //   2026-05-22 14:30:00  -  $invoice
        //      Invoice { id: "...", status: "draft", ... }
        //
        //   2026-05-22 14:30:00  -  $lines
        //      array(2) { [0] => ... }
    }
}
```

**Normalising an exception for JSON responses:**

```php
use Medas\ErrorReporting\Normalizing\ThrowableNormalizer;
use Medas\Core\Attributes\Service;

#[Service]
readonly class ApiErrorHandler
{
    public function __construct(
        private ThrowableNormalizer $normalizer,
    ) {}

    public function toArray(\Throwable $e): array
    {
        // Returns: {message, code, fileName, lineNumber, trace: [{file, line, function, arguments}]}
        return $this->normalizer->normalize($e);
    }
}
```

**Custom `ExceptionHandler`** — implement the interface and register it the same way:

```php
use Medas\Core\Interfaces\ExceptionHandler;
use Medas\Core\Attributes\Service;

#[Service]
readonly class SlackExceptionNotifier implements ExceptionHandler
{
    public function handleException(\Throwable $exception): bool
    {
        $this->slack->notify($exception->getMessage());

        // Whether this counts as handled. When no handler does, the exception is also written to STDERR.
        return true;
    }
}
```

### Backend user context

**Configuring file logging:**

```yaml
error-reporting:
  log-exceptions: true
  log-bad-requests: false
  log-directory: var/log
  file-name-pattern: "{dateYmd}-{timeHi}_{message}.log"
  file-name-message-max-length: 32
```

Produces files like: `var/log/20260522-1430_invalid-invoice-amount.log`

**Configuring email alerts:**

```yaml
error-reporting:
  e-mail-exceptions: true
  e-mail:
    host: smtp.example.com
    port: 465
    username: alerts@example.com
    password: $env(SMTP_PASSWORD)
    sender: "My App"
    receiver: dev@example.com
    subject-pattern: "[{sender}] {file-name}:{line-number} — {message}"
    e-mail-bad-requests: false
```

All SMTP fields (`host`, `port`, `username`, `password`, `receiver`) must be set for email to activate. If any are missing, the mailer silently disables itself.

**`BadRequestException` suppression** — by default, routine client errors (404s, validation failures) are logged but not e-mailed. Set `log-bad-requests` to `false` when they flood the logs.

## License

Copyright (c) Patrick Morpey

This package is licensed under the [Mozilla Public License 2.0](https://mozilla.org/MPL/2.0/); see the `LICENSE` file.
In short: you may use it in any project, commercial or otherwise. If you distribute modified versions of these files,
those files must stay under the MPL 2.0 with their copyright notices intact.
