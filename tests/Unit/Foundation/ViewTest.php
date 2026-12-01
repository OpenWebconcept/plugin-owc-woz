<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Foundation;

use OWC\Woz\Foundation\View;
use OWC\Woz\Tests\TestCase;
use RuntimeException;

final class ViewTest extends TestCase
{
    private View $view;

    protected function setUp(): void
    {
        parent::setUp();
        $this->view = new View(dirname(__DIR__, 2) . '/Fixtures/views');
    }

    public function test_renders_template_with_variables(): void
    {
        $this->assertTrue($this->view->exists('hello.php'));
        $this->assertSame('Hallo x', $this->view->render('hello.php', ['name' => 'x']));
    }

    public function test_path_traversal_is_blocked(): void
    {
        $this->assertFalse($this->view->exists('../../../owc-woz.php'));
        $this->assertSame('', $this->view->render('../../../owc-woz.php'));
        $this->assertSame('', $this->view->render('../owc-woz.php'));
    }

    public function test_missing_template_renders_empty_string(): void
    {
        $this->assertFalse($this->view->exists('missing.php'));
        $this->assertSame('', $this->view->render('missing.php'));
    }

    public function test_throwing_template_restores_output_buffer_level(): void
    {
        $level = ob_get_level();

        try {
            $this->view->render('throws.php');
            $this->fail('Expected the template exception.');
        } catch (RuntimeException $e) {
            $this->assertSame('Template fout', $e->getMessage());
        }

        $this->assertSame($level, ob_get_level());
    }
}
