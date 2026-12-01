<?php

declare(strict_types=1);

namespace OWC\Woz\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\NullHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Level;
use Monolog\Logger;
use Monolog\Processor\IntrospectionProcessor;
use function OWC\Woz\Foundation\Helpers\storage_path;

use OWC\Woz\GravityForms\GravityFormsSettings;

/**
 * Builds the plugin logger. Records are only written when logging is enabled in the settings and WP_DEBUG is on.
 */
class LoggerFactory
{
    public const CHANNEL = 'owcwoz';
    public const FILE_NAME = 'owc-woz-log.json';

    public function __construct(private GravityFormsSettings $settings)
    {
    }

    public function create(): Logger
    {
        $logger = new Logger(self::CHANNEL);
        // Monolog runs the last pushed processor first; redaction is pushed first so it runs last and covers everything.
        $logger->pushProcessor(new PiiRedactionProcessor());
        $logger->pushProcessor(new IntrospectionProcessor());

        $directory = $this->settings->loggingEnabled() && $this->debugEnabled() ? $this->logDirectory() : null;

        if (null === $directory) {
            $logger->pushHandler(new NullHandler());

            return $logger;
        }

        $handler = new RotatingFileHandler($directory . '/' . self::FILE_NAME, $this->maxFiles(), Level::Debug);
        $handler->setFormatter(new JsonFormatter());
        $logger->pushHandler($handler);

        return $logger;
    }

    protected function debugEnabled(): bool
    {
        return defined('WP_DEBUG') && true === constant('WP_DEBUG');
    }

    /**
     * OWC_WOZ_LOG_DIR or the logs directory in the project storage (outside the webroot), filterable;
     * null when it does not exist or is not writable. dirname(ABSPATH) is deliberately not used: in a
     * Bedrock setup that is the public webroot.
     */
    protected function logDirectory(): ?string
    {
        $default = storage_path('logs');
        $constant = defined('OWC_WOZ_LOG_DIR') ? constant('OWC_WOZ_LOG_DIR') : null;
        $directory = apply_filters('owcwoz::logger/log_directory', is_string($constant) && '' !== $constant ? $constant : $default);

        if (! is_string($directory) || '' === $directory || ! is_dir($directory) || ! is_writable($directory)) {
            return null;
        }

        return rtrim($directory, '/');
    }

    private function maxFiles(): int
    {
        $maxFiles = apply_filters('owcwoz::logger/rotating_file_handler_max_files', OWC_WOZ_LOGGER_DEFAULT_MAX_FILES);

        return is_int($maxFiles) && 0 < $maxFiles ? $maxFiles : OWC_WOZ_LOGGER_DEFAULT_MAX_FILES;
    }
}
