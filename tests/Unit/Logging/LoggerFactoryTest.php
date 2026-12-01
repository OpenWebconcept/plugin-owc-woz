<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Logging;

use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\NullHandler;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use OWC\Woz\GravityForms\GravityFormsSettings;
use OWC\Woz\Logging\LoggerFactory;
use OWC\Woz\Logging\PiiRedactionProcessor;
use OWC\Woz\Tests\TestCase;
use WP_Mock;

final class LoggerFactoryTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir();
    }

    public function test_rotating_json_file_when_logging_and_debug_are_enabled(): void
    {
        $this->mockFilters($this->directory, 7);

        $handler = $this->onlyHandler($this->factory(true, true)->create());

        $this->assertInstanceOf(RotatingFileHandler::class, $handler);
        $this->assertStringStartsWith($this->directory . '/owc-woz-log', $handler->getUrl() ?? '');
        $this->assertInstanceOf(JsonFormatter::class, $handler->getFormatter());
    }

    /**
     * @dataProvider disabledProvider
     */
    public function test_null_handler_when_disabled(bool $logging, bool $debug): void
    {
        $this->mockFilters($this->directory, 7);

        $this->assertInstanceOf(NullHandler::class, $this->onlyHandler($this->factory($logging, $debug)->create()));
    }

    public static function disabledProvider(): array
    {
        return [
            'logging off' => [false, true],
            'debug off' => [true, false],
        ];
    }

    public function test_null_handler_for_missing_directory(): void
    {
        $this->mockFilters('/does/not/exist', 7);

        $this->assertInstanceOf(NullHandler::class, $this->onlyHandler($this->factory(true, true)->create()));
    }

    /**
     * @dataProvider invalidMaxFilesProvider
     */
    public function test_invalid_max_files_falls_back_to_default(mixed $maxFiles): void
    {
        $this->mockFilters($this->directory, $maxFiles);

        $handler = $this->onlyHandler($this->factory(true, true)->create());

        $this->assertInstanceOf(RotatingFileHandler::class, $handler);
        $this->assertSame(7, $this->invokeProperty($handler, 'maxFiles'));
    }

    public static function invalidMaxFilesProvider(): array
    {
        return [
            'string' => ['abc'],
            'zero' => [0],
        ];
    }

    public function test_redaction_processor_is_always_present_and_runs_last(): void
    {
        $this->mockFilters($this->directory, 7);

        $processors = $this->factory(false, false)->create()->getProcessors();

        $this->assertInstanceOf(PiiRedactionProcessor::class, end($processors));
    }

    private function factory(bool $logging, bool $debug): LoggerFactory
    {
        $settings = GravityFormsSettings::fromArray(['owc-woz-logging-enabled' => $logging ? '1' : '0']);

        return new class($settings, $debug) extends LoggerFactory {
            public function __construct(GravityFormsSettings $settings, private bool $debug)
            {
                parent::__construct($settings);
            }

            protected function debugEnabled(): bool
            {
                return $this->debug;
            }
        };
    }

    private function mockFilters(string $directory, mixed $maxFiles): void
    {
        WP_Mock::onFilter('owcwoz::logger/log_directory')->with(rtrim(ABSPATH, '/') . '/../../storage/logs')->reply($directory);
        WP_Mock::onFilter('owcwoz::logger/rotating_file_handler_max_files')->with(OWC_WOZ_LOGGER_DEFAULT_MAX_FILES)->reply($maxFiles);
    }

    private function onlyHandler(Logger $logger): object
    {
        $handlers = $logger->getHandlers();
        $this->assertCount(1, $handlers);

        return $handlers[0];
    }

    private function invokeProperty(object $object, string $property): mixed
    {
        $reflection = new \ReflectionProperty($object, $property);

        return $reflection->getValue($object);
    }
}
