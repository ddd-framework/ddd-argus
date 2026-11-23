<?php

declare(strict_types=1);

namespace DDD\Tests\Argus;

use DDD\Domain\Base\Repo\Argus\Utils\ArgusApiOperation;
use PHPUnit\Framework\TestCase;

/**
 * A path parameter is one encoded path segment: it cannot add segments, a query or a fragment to the endpoint, and an
 * already encoded value is not encoded twice.
 */
class ArgusPathParameterEncodingTest extends TestCase
{
    public function testPathParametersCannotLeaveTheirSegment(): void
    {
        $expectedEndpointsByValue = [
            'google' => 'GET:/sites/google/x',
            '../../admin' => 'GET:/sites/..%2F..%2Fadmin/x',
            'a/b?c#d' => 'GET:/sites/a%2Fb%3Fc%23d/x',
            '..' => 'GET:/sites/%2E%2E/x',
            'sc-domain:example.test' => 'GET:/sites/sc-domain%3Aexample.test/x',
            'https%3A%2F%2Fexample.test%2F' => 'GET:/sites/https%3A%2F%2Fexample.test%2F/x',
        ];
        foreach ($expectedEndpointsByValue as $pathParameterValue => $expectedEndpoint) {
            $payload = ['path' => ['siteId' => $pathParameterValue]];
            $this->assertSame($expectedEndpoint, ArgusApiOperation::getEndpointWithPathParametersApplied('GET:/sites/{siteId}/x', $payload));
        }
    }
}
