<?php

declare(strict_types=1);

namespace OWC\Woz\Tests\Unit\Http;

use OWC\Woz\Http\ProblemDetails;
use OWC\Woz\Http\Response;
use OWC\Woz\Tests\TestCase;

final class ResponseTest extends TestCase
{
    public function test_headers_are_case_insensitive(): void
    {
        $response = new Response(200, ['Content-Type' => 'application/problem+json; charset=utf-8'], '{}', '/x');

        $this->assertSame('application/problem+json; charset=utf-8', $response->header('content-type'));
        $this->assertSame('application/problem+json; charset=utf-8', $response->contentType());
        $this->assertNull($response->header('x-missing'));
    }

    public function test_json(): void
    {
        $this->assertSame(['a' => 1], (new Response(200, [], '{"a":1}', '/x'))->json());
        $this->assertSame([], (new Response(200, [], 'nope', '/x'))->json());
        $this->assertFalse((new Response(200, [], '"string"', '/x'))->isValidJson());
    }

    public function test_problem_title_is_sanitized_and_truncated(): void
    {
        $body = json_encode(['title' => "Fout\n\tmet\x07tekens " . str_repeat('a', 300), 'status' => 400]);
        $problem = ProblemDetails::fromResponse(new Response(400, ['Content-Type' => 'application/problem+json'], (string) $body, '/x'));

        $this->assertNotNull($problem);
        $this->assertStringStartsWith('Fout met tekens', $problem->title());
        $this->assertSame(200, mb_strlen($problem->title()));
        $this->assertSame(400, $problem->status());
    }

    public function test_no_problem_details_for_non_json(): void
    {
        $this->assertNull(ProblemDetails::fromResponse(new Response(500, ['Content-Type' => 'text/html'], '<html>', '/x')));
    }
}
