<?php

declare(strict_types=1);

namespace App\Services\Infrastructure;

use RuntimeException;

/**
 * Unwired Linux CLI child supervisor. Executable and entrypoint are trusted
 * deployment inputs, never request fields. The child must not spawn descendants.
 * No capacity policy, process group/container limit, or route is supplied here.
 */
final class ProjectionWorkerSupervisor
{
    // Structural bounds, not approved deployment budgets.
    private const MAX_INPUT = 65536;
    private const MAX_OUTPUT = 4194304;
    private const MAX_TIMEOUT_MS = 60000;

    public function __construct(
        private readonly string $phpCli,
        private readonly string $entrypoint,
        private readonly ?array $environment = null,
        private readonly ?string $launcher = null,
    ) {}

    public function run(string $input, int $timeoutMs, int $outputLimit, $slot = null): string
    {
        if (PHP_OS_FAMILY !== 'Linux' || ! function_exists('proc_open')
            || ! str_starts_with($this->phpCli, '/') || ! is_file($this->phpCli)
            || ! is_executable($this->phpCli) || ! str_starts_with($this->entrypoint, '/')
            || ! is_file($this->entrypoint) || strlen($input) > self::MAX_INPUT
            || $timeoutMs < 1 || $timeoutMs > self::MAX_TIMEOUT_MS
            || $outputLimit < 1 || $outputLimit > self::MAX_OUTPUT) {
            throw new RuntimeException('Invalid projection worker context.');
        }

        $deadline = hrtime(true) + $timeoutMs * 1000000;
        // Array command: no shell, no request-derived arguments or environment.
        // The native route path retains the same slot through process reaping.
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $command = [$this->phpCli, $this->entrypoint];
        if ($this->launcher !== null) {
            if (! is_resource($slot) || $this->environment === null
                || realpath($this->launcher) !== $this->launcher || ! is_executable($this->launcher)) {
                throw new RuntimeException('Invalid projection launcher context.');
            }
            $descriptors[3] = $slot;
            $command = [$this->launcher, (string) getmypid(), (string) $timeoutMs, $this->phpCli, $this->entrypoint];
        } elseif ($slot !== null) {
            throw new RuntimeException('Projection slot requires native launcher.');
        }
        $process = @proc_open($command, $descriptors, $pipes, dirname($this->entrypoint), $this->environment, ['bypass_shell' => true]);
        if (! is_resource($process)) {
            throw new RuntimeException('Projection worker start failed.');
        }

        $result = '';
        $offset = 0;
        $status = null;
        try {
            foreach ($pipes as $pipe) {
                if (! stream_set_blocking($pipe, false)) {
                    throw new RuntimeException('Projection worker pipe failed.');
                }
            }

            while (true) {
                if (hrtime(true) >= $deadline) {
                    throw new RuntimeException('Projection worker deadline exceeded.');
                }
                $status = proc_get_status($process);
                if (isset($pipes[0])) {
                    if ($offset === strlen($input)) {
                        fclose($pipes[0]);
                        unset($pipes[0]);
                    } elseif ($status['running']) {
                        $written = @fwrite($pipes[0], substr($input, $offset, 8192));
                        if ($written === false) {
                            throw new RuntimeException('Projection worker input failed.');
                        }
                        $offset += $written;
                    }
                }

                // At most a bounded chunk from each pipe per iteration. Never
                // expose child stderr or accumulate unbounded diagnostics.
                $chunk = fread($pipes[1], min(8192, $outputLimit - strlen($result) + 1));
                $error = fread($pipes[2], 8192);
                if ($chunk === false || $error === false || $error !== '') {
                    throw new RuntimeException('Projection worker output failed.');
                }
                $result .= $chunk;
                if (strlen($result) > $outputLimit) {
                    throw new RuntimeException('Projection worker output exceeded limit.');
                }

                if (! $status['running'] && feof($pipes[1]) && feof($pipes[2])) {
                    if ($status['exitcode'] !== 0 || $offset !== strlen($input) || $result === '') {
                        throw new RuntimeException('Projection worker failed.');
                    }
                    break;
                }
                // Yield on empty pipes, without delaying a large response by
                // a fixed sleep for every chunk.
                if ($chunk === '') {
                    usleep(1000);
                }
            }
        } finally {
            // Kill before closing pipes or reaping; partial/late output cannot
            // escape this method. The OS may delay uninterruptible process exit.
            if (proc_get_status($process)['running']) {
                proc_terminate($process, 9);
            }
            foreach ($pipes as $pipe) {
                fclose($pipe);
            }
            proc_close($process);
        }

        if (hrtime(true) >= $deadline) {
            throw new RuntimeException('Projection worker deadline exceeded.');
        }
        // Transport only. A typed, authenticated projection result protocol
        // and database admission inside the child must be verified separately.
        return $result;
    }
}
