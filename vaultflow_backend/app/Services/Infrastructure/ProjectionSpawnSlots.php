<?php

declare(strict_types=1);

namespace App\Services\Infrastructure;

use RuntimeException;

/**
 * Synthetic single-host admission. Slots are fixed existing inodes in one
 * private directory, never created, resized, unlinked or unlocked by a request.
 * The native launcher inherits the open file description until child exit.
 * A host/replica-wide production resource envelope is NOT established here.
 */
final readonly class ProjectionSpawnSlots
{
    public function __construct(private string $directory, private int $slots) {}

    /** @return resource|null */
    public function tryAcquire()
    {
        if (PHP_OS_FAMILY !== 'Linux' || $this->slots < 1 || $this->slots > 256
            || realpath($this->directory) !== $this->directory) {
            throw new RuntimeException('Invalid projection spawn slots.');
        }
        $dir = lstat($this->directory);
        if ($dir === false || ($dir['mode'] & 0170777) !== 0040700) {
            throw new RuntimeException('Invalid projection slot directory.');
        }
        for ($i = 0; $i < $this->slots; $i++) {
            $path = $this->directory.'/slot-'.$i;
            clearstatcache(true, $path);
            $before = lstat($path);
            if ($before === false || ($before['mode'] & 0170777) !== 0100600
                || $before['uid'] !== $dir['uid'] || $before['nlink'] !== 1) {
                throw new RuntimeException('Invalid projection slot inode.');
            }
            $handle = fopen($path, 'r+');
            if ($handle === false) {
                throw new RuntimeException('Projection slot open failed.');
            }
            $actual = fstat($handle);
            if ($actual === false || $actual['dev'] !== $before['dev']
                || $actual['ino'] !== $before['ino']) {
                fclose($handle);
                throw new RuntimeException('Projection slot changed.');
            }
            $busy = 0;
            if (flock($handle, LOCK_EX | LOCK_NB, $busy)) {
                return $handle;
            }
            fclose($handle);
            if ($busy !== 1) {
                throw new RuntimeException('Projection slot lock failed.');
            }
        }
        return null;
    }
}
