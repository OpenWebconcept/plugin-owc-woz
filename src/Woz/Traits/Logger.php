<?php

declare(strict_types=1);

namespace OWC\Woz\Traits;

use function OWC\Woz\Foundation\Helpers\resolve;
use Psr\Log\LoggerInterface;

use Throwable;

/**
 * Logging helpers that never throw. Personal data is removed by the PiiRedactionProcessor.
 */
trait Logger
{
    /**
     * @param array<string, mixed> $context
     */
    public function logException(Throwable $exception, array $context = []): void
    {
        $level = $this->logLevelFor($exception);

        /**
         * Intercept exceptions for further processing, e.g. reporting to Sentry. Fires even when logging is disabled.
         *
         * @param Throwable $exception
         * @param string    $level PSR-3 log level ('warning' or 'error').
         */
        do_action('owcwoz::exception/intercept', $exception, $level);

        $this->writeLog($level, $exception->getMessage(), $context + [
            'exception_class' => $exception::class,
            'code' => $exception->getCode(),
        ]);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function logWarning(string $message, array $context = []): void
    {
        $this->writeLog('warning', $message, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function logInfo(string $message, array $context = []): void
    {
        $this->writeLog('info', $message, $context);
    }

    /**
     * Client errors (4xx) and configuration errors are warnings; everything else is an error.
     */
    protected function logLevelFor(Throwable $exception): string
    {
        foreach (['OWC\Woz\Http\Errors\ClientError', 'OWC\Woz\Http\Errors\ConfigurationError'] as $warningClass) {
            if (is_a($exception, $warningClass)) {
                return 'warning';
            }
        }

        return 'error';
    }

    /**
     * @param array<string, mixed> $context
     */
    private function writeLog(string $level, string $message, array $context): void
    {
        try {
            $logger = resolve('logger');

            if ($logger instanceof LoggerInterface) {
                $logger->log($level, $message, $context);
            }
        } catch (Throwable) {
            // Logging must never break the page.
        }
    }
}
