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
        // Linux resource limits apply before the native parser starts. Fail closed
        // if prlimit is unavailable; no unbounded fallback.
        $limited = array_merge(['/usr/local/bin/vaultflow-document-sandbox', 'prlimit', '--as=536870912', '--cpu='.($timeout + 2),
            '--fsize=16777216', '--nofile=64', '--core=0', '--'], $command);
        // env -i clears inherited credentials and application configuration before
        // native tools start. No shell is involved; PATH is fixed, not inherited.
        $limited = array_merge(['/usr/bin/env', '-i', 'PATH=/usr/local/bin:/usr/bin:/bin',
            'OMP_THREAD_LIMIT=1', 'LC_ALL=C', 'HOME=/nonexistent', 'TMPDIR=/tmp'], $limited);
        $process = new Process($limited, '/tmp', null, $input, $timeout);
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
