<?php
declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Documents\BoundedDocumentProcess;
use PHPUnit\Framework\TestCase;

final class DocumentProcessResourceTest extends TestCase
{
    public function test_linux_resource_limits_are_applied_to_child(): void
    {
        $output = (new BoundedDocumentProcess())->run(
            [PHP_BINARY, '-r', 'echo json_encode([posix_getrlimit(), @file_get_contents("/proc/self/limits")], JSON_THROW_ON_ERROR);'], '', 5, 8192);
        [$limits, $proc] = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        foreach (['totalmem' => 536870912, 'core' => 0, 'openfiles' => 64] as $resource => $expected) {
            $this->assertSame($expected, $limits['soft '.$resource]);
            $this->assertSame($expected, $limits['hard '.$resource]);
        }
        $this->assertFalse($proc, 'Sandbox must not expose procfs.');
    }
}
