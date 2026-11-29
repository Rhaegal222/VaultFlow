<?php
declare(strict_types=1);

namespace App\Services\Documents;

use RuntimeException;
use Symfony\Component\Process\Process;

final class BoundedDocumentProcess
{
    /** Fixed argument arrays only; no shell, user-supplied executable or filename. */
    public function run(array $command, string $input, int $timeout, int $maxOutput): string
    {
        $process = new Process($command, null, ['OMP_THREAD_LIMIT' => '1'], $input, $timeout);
        $output = '';
        $stderrBytes = 0;
        try {
            $process->run(static function (string $type, string $chunk) use (&$output, &$stderrBytes, $maxOutput): void {
                if ($type === Process::ERR) {
                    $stderrBytes += strlen($chunk);
                    if ($stderrBytes > 65536) {
                        throw new RuntimeException('Document process error limit.');
                    }
                    return;
                }
                if (strlen($output) + strlen($chunk) > $maxOutput) {
                    throw new RuntimeException('Document process output limit.');
                }
                $output .= $chunk;
            });
            if (! $process->isSuccessful()) {
                throw new RuntimeException('Document process failed.');
            }
            return $output;
        } catch (\Throwable) {
            // Never chain process exceptions; their messages can expose document content.
            throw new RuntimeException('Local document processing failed or exceeded limits.');
        } finally {
            if ($process->isRunning()) {
                $process->stop(0);
            }
        }
    }
}
