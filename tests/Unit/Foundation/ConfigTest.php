<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Foundation;

use OWC\Woz\Foundation\Config;
use OWC\Woz\Tests\TestCase;

final class ConfigTest extends TestCase
{
    private Config $config;

    protected function setUp(): void
    {
        parent::setUp();
        $this->config = new Config(dirname(__DIR__, 2) . '/Fixtures/config', ['container']);
    }

    public function test_missing_deep_key_returns_default_without_warning(): void
    {
        $this->assertSame('d', $this->config->get('core.missing.deep', 'd'));
        $this->assertSame('d', $this->config->get('core.flag.deeper', 'd'));
        $this->assertNull($this->config->get('unknown'));
    }

    public function test_falsy_values_are_preserved(): void
    {
        $this->assertFalse($this->config->get('core.flag', 'default'));
        $this->assertSame(0, $this->config->get('core.zero', 'default'));
    }

    public function test_nested_values_and_other_files(): void
    {
        $this->assertSame('x', $this->config->get('core.nested.deep.value'));
        $this->assertSame('value', $this->config->get('other.key'));
    }

    public function test_excluded_files_are_not_config_entries(): void
    {
        $this->assertArrayNotHasKey('container', $this->config->all());
        $this->assertSame(['core', 'other'], array_keys($this->config->all()));
    }

    public function test_empty_key_returns_everything(): void
    {
        $this->assertSame($this->config->all(), $this->config->get());
    }

    public function test_set_values(): void
    {
        $this->config->set('core.nested.deep.value', 'y');
        $this->config->set(['new.node' => 1, 'other.key' => 'changed']);

        $this->assertSame('y', $this->config->get('core.nested.deep.value'));
        $this->assertSame(1, $this->config->get('new.node'));
        $this->assertSame('changed', $this->config->get('other.key'));
    }

    public function test_protected_nodes_cannot_be_changed(): void
    {
        $this->config->setProtectedNodes(['core']);

        $this->config->set('core.providers', []);
        $this->config->set('core', []);
        $this->config->set(['core.zero' => 5]);
        $this->config->set('other.key', 'allowed');

        $this->assertSame(['a'], $this->config->get('core.providers'));
        $this->assertSame(0, $this->config->get('core.zero'));
        $this->assertSame('allowed', $this->config->get('other.key'));
    }

    public function test_missing_directory_gives_empty_config(): void
    {
        $this->assertSame([], (new Config('/does/not/exist'))->all());
    }
}
