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
            [PHP_BINARY, '-r', 'echo file_get_contents("/proc/self/limits");'], '', 5, 8192);
        $this->assertMatchesRegularExpression('/Max address space\s+536870912\s+536870912/', $output);
        $this->assertMatchesRegularExpression('/Max core file size\s+0\s+0/', $output);
        $this->assertMatchesRegularExpression('/Max open files\s+64\s+64/', $output);
    }
}
