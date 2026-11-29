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
            ['/usr/local/bin/vaultflow-document-resource-probe'], '', 5, 8192);
        $limits = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame([536870912, 536870912, 0, 0, 64, 64, true], $limits);
    }
}
