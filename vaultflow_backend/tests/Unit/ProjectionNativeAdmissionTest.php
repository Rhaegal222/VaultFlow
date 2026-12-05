<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Infrastructure\ProjectionSpawnSlots;
use App\Services\Infrastructure\ProjectionWorkerSupervisor;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Process\Process;

final class ProjectionNativeAdmissionTest extends TestCase
{
    private const LAUNCHER = '/usr/local/bin/vaultflow-projection-test-launcher';
    private string $directory;
    private ProjectionSpawnSlots $slots;

    protected function setUp(): void
    {
        parent::setUp();
        self::assertSame('Linux',PHP_OS_FAMILY);
        self::assertTrue(is_executable(self::LAUNCHER));
        $this->directory = sys_get_temp_dir().'/vf-projection-native-'.bin2hex(random_bytes(12));
        self::assertTrue(mkdir($this->directory,0700));
        self::assertSame(0,file_put_contents($this->directory.'/slot-0',''));
        self::assertTrue(chmod($this->directory.'/slot-0',0600));
        $this->slots = new ProjectionSpawnSlots($this->directory,1);
    }

    protected function tearDown(): void
    {
        // Never unlink an inode while a worker still owns its open description.
        $slot = $this->slots->tryAcquire();
        self::assertIsResource($slot);
        unlink($this->directory.'/slot-0');
        fclose($slot);
        rmdir($this->directory);
        parent::tearDown();
    }

    private function runWorker(string $input,int $timeout=5000,int $output=64): string
    {
        $slot = $this->slots->tryAcquire();
        self::assertIsResource($slot);
        try {
            return (new ProjectionWorkerSupervisor(PHP_BINARY,__DIR__.'/../Support/projection_deadline_fixture.php',[],self::LAUNCHER))
                ->run($input,$timeout,$output,$slot);
        } finally {
            fclose($slot);
        }
    }

    public function test_fixed_slot_saturates_across_independent_processes_and_recovers(): void
    {
        $slot = $this->slots->tryAcquire();
        self::assertIsResource($slot);
        $source = realpath(__DIR__.'/../../app/Services/Infrastructure/ProjectionSpawnSlots.php');
        $code = 'require $argv[1]; $s=new \App\Services\Infrastructure\ProjectionSpawnSlots($argv[2],1); $h=$s->tryAcquire(); echo is_resource($h)?"admitted":"busy";';
        try {
            self::assertNull($this->slots->tryAcquire());
            $peer = new Process([PHP_BINARY,'-r',$code,$source,$this->directory]);
            $peer->setTimeout(5);
            self::assertSame(0,$peer->run());
            self::assertSame('busy',$peer->getOutput());
        } finally {
            fclose($slot);
        }
        $peer = new Process([PHP_BINARY,'-r',$code,$source,$this->directory]);
        $peer->setTimeout(5);
        self::assertSame(0,$peer->run());
        self::assertSame('admitted',$peer->getOutput());
    }

    public function test_native_launcher_blocks_descendants_and_sets_address_space_limit(): void
    {
        self::assertSame('descendant-denied',$this->runWorker('descendant'));
        self::assertSame('address-space-bounded',$this->runWorker('address-space'));
        self::assertSame('{"synthetic":true}',$this->runWorker('normal'));
    }

    public function test_timeout_output_and_supervisor_errors_never_return_partial_success(): void
    {
        foreach ([['busy',250,64],['oversized',5000,32],['stderr',5000,64],['failed',5000,64]] as [$input,$timeout,$cap]) {
            $before = hrtime(true);
            try {
                $this->runWorker($input,$timeout,$cap);
                self::fail('Unsuccessful child result accepted.');
            } catch (RuntimeException $error) {
                self::assertStringStartsWith('Projection worker', $error->getMessage());
            }
            self::assertLessThan(5_000_000_000,hrtime(true)-$before);
            self::assertSame('{"synthetic":true}',$this->runWorker('normal'));
        }
    }

    public function test_supervisor_death_kills_child_and_releases_inherited_slot(): void
    {
        $parent = new Process([PHP_BINARY,__DIR__.'/../Support/projection-parent-death-fixture.php',$this->directory]);
        $parent->setTimeout(25);
        $parent->start();
        $out = '';
        try {
            self::assertTrue($parent->waitUntil(static function ($type,$chunk) use (&$out): bool {
                if ($type === Process::OUT) $out .= $chunk;
                return preg_match('/READY=([1-9][0-9]*)\n/',$out) === 1;
            }));
            self::assertSame(1,preg_match('/READY=([1-9][0-9]*)\n/',$out,$match));
            $pid = (int) $match[1];
            self::assertNull($this->slots->tryAcquire());
            $parent->signal(9);
            // wait() can throw ProcessSignaledException on expected SIGKILL.
            try { $parent->wait(); } catch (\Symfony\Component\Process\Exception\ProcessSignaledException) {}
            self::assertFalse($parent->isRunning());
            $deadline = hrtime(true)+5_000_000_000;
            do {
                $slot = $this->slots->tryAcquire();
                $acquired = is_resource($slot);
                if ($acquired) fclose($slot);
                clearstatcache(true,'/proc/'.$pid);
                $gone = !file_exists('/proc/'.$pid);
                if ($gone && $acquired) break;
                usleep(10000);
            } while (hrtime(true)<$deadline);
            self::assertTrue($gone,'Native child still present after parent death.');
            $released = $this->slots->tryAcquire();
            self::assertIsResource($released);
            fclose($released);
        } finally {
            if ($parent->isRunning()) $parent->stop(0,9);
        }
        self::assertSame('{"synthetic":true}',$this->runWorker('normal'));
    }
}
