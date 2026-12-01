<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Services;

use OWC\Woz\Models\WozObject;
use OWC\Woz\Services\Result;
use OWC\Woz\Tests\TestCase;
use stdClass;
use WP_Mock;

final class ResultTest extends TestCase
{
    public function test_ok_with_valid_objects_only(): void
    {
        $object = WozObject::fromArray(['identificatie' => '800000000001']);
        $result = Result::fromObjects([$object, WozObject::fromArray([]), new stdClass()], 'bsn');

        $this->assertSame('ok', $result->status());
        $this->assertTrue($result->isOk());
        $this->assertSame([$object], $result->objects());
        $this->assertSame('', $result->message());
        $this->assertSame('bsn', $result->identityType());
    }

    public function test_empty_for_organisation(): void
    {
        $result = Result::fromObjects([], 'kvk');

        $this->assertSame('empty', $result->status());
        $this->assertStringContainsString('op naam van de organisatie', $result->message());
        $this->assertSame([], $result->objects());
    }

    public function test_messages_are_distinct(): void
    {
        $messages = [
            Result::unauthenticated()->message(),
            Result::unavailable()->message(),
            Result::error()->message(),
            Result::fromObjects([], 'bsn')->message(),
        ];

        $this->assertCount(4, array_unique($messages));
        $this->assertNotContains('', $messages);
        $this->assertNotSame(Result::error()->message(), Result::fromObjects([], 'kvk')->message());
    }

    public function test_message_filter(): void
    {
        WP_Mock::onFilter('owcwoz::result/message')
            ->with('WOZ-gegevens zijn op dit moment niet beschikbaar.', 'unavailable', null)
            ->reply('X');

        $this->assertSame('X', Result::unavailable()->message());
    }

    public function test_partial_result(): void
    {
        $object = WozObject::fromArray(['identificatie' => '800000000001']);

        $partial = Result::fromObjects([$object], 'bsn', true);
        $this->assertSame('ok', $partial->status());
        $this->assertTrue($partial->isPartial());
        $this->assertNotSame('', $partial->partialMessage());

        $failed = Result::fromObjects([], 'bsn', true);
        $this->assertSame('error', $failed->status());
        $this->assertFalse($failed->isPartial());

        $this->assertSame('', Result::fromObjects([$object], 'bsn')->partialMessage());
    }
}
