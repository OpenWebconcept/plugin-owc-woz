<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Traits;

use Monolog\Handler\TestHandler;
use Monolog\Logger as Monolog;
use OWC\Woz\Foundation\Plugin;
use OWC\Woz\Http\Errors\ConfigurationError;
use OWC\Woz\Http\Errors\ForbiddenError;
use OWC\Woz\Http\Errors\ServerError;
use OWC\Woz\Logging\PiiRedactionProcessor;
use OWC\Woz\Tests\TestCase;
use OWC\Woz\Traits\Logger;
use RuntimeException;
use WP_Mock;
use WP_Mock\Functions;

final class LoggerTest extends TestCase
{
    private TestHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();

        $this->handler = new TestHandler();
        $monolog = new Monolog('owcwoz', [$this->handler], [new PiiRedactionProcessor()]);
        Plugin::getInstance(dirname(__DIR__, 2) . '/Stubs')->getContainer()->set('logger', $monolog);
    }

    public function test_log_exception_redacts_context(): void
    {
        WP_Mock::expectAction('owcwoz::exception/intercept', Functions::type(RuntimeException::class), 'error');

        $this->subject()->logException(new RuntimeException('x'), ['postcode' => '1234AB']);

        $records = $this->handler->getRecords();
        $this->assertCount(1, $records);
        $this->assertSame('ERROR', $records[0]->level->getName());
        $this->assertSame('[redacted]', $records[0]->context['postcode']);
        $this->assertSame(RuntimeException::class, $records[0]->context['exception_class']);
    }

    public function test_intercept_fires_when_logger_is_unavailable_and_nothing_propagates(): void
    {
        Plugin::getInstance()->getContainer()->set('logger', static function (): never {
            throw new RuntimeException('logger broken');
        });

        WP_Mock::expectAction('owcwoz::exception/intercept', Functions::type(RuntimeException::class), 'error');

        $this->subject()->logException(new RuntimeException('x'));
        $this->subject()->logWarning('warning');
        $this->subject()->logInfo('info');

        $this->addToAssertionCount(1);
    }

    public function test_warning_and_info(): void
    {
        $this->subject()->logWarning('Pagina 50 bereikt', ['pages' => 50]);
        $this->subject()->logInfo('Klaar');

        $this->assertTrue($this->handler->hasWarningThatContains('Pagina 50 bereikt'));
        $this->assertTrue($this->handler->hasInfoThatContains('Klaar'));
    }

    public function test_log_levels(): void
    {
        $subject = $this->subject();

        $this->assertSame('warning', $subject->levelFor(new ForbiddenError('x')));
        $this->assertSame('warning', $subject->levelFor(new ConfigurationError('x')));
        $this->assertSame('error', $subject->levelFor(new ServerError('x')));
        $this->assertSame('error', $subject->levelFor(new RuntimeException('x')));
    }

    private function subject(): object
    {
        return new class() {
            use Logger;

            public function levelFor(\Throwable $e): string
            {
                return $this->logLevelFor($e);
            }
        };
    }
}
