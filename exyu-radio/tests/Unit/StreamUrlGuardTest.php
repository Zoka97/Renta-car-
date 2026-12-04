<?php

namespace Tests\Unit;

use App\Services\StreamService;
use PHPUnit\Framework\TestCase;

/** Audit 2.5.0, BUG-11: stream test / metadata fetch refuse link-local (cloud metadata) and non-http URLs. */
class StreamUrlGuardTest extends TestCase
{
    public function test_local_and_lan_stream_servers_are_allowed(): void
    {
        foreach (['http://127.0.0.1:8000/live', 'http://10.0.0.5/status-json.xsl', 'https://192.168.1.20:8443/stream', 'http://[::1]:8000/live'] as $url) {
            StreamService::assertFetchableUrl($url);
        }
        $this->addToAssertionCount(4);
    }

    public function test_metadata_services_and_other_schemes_are_refused(): void
    {
        foreach (['http://169.254.169.254/latest/meta-data/', 'http://0.0.0.0:80/', 'http://224.0.0.1/', 'http://[fe80::1]/', 'file:///etc/passwd', 'ftp://example.com/x', 'gopher://127.0.0.1/'] as $url) {
            try {
                StreamService::assertFetchableUrl($url);
                $this->fail("$url must be refused");
            } catch (\RuntimeException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
