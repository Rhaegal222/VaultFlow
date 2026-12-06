<?php

declare(strict_types=1);

// Synthetic standalone parent with one owned slot, intentionally killed by its test.
require __DIR__.'/../../app/Services/Infrastructure/ProjectionSpawnSlots.php';
$slots = new \App\Services\Infrastructure\ProjectionSpawnSlots($argv[1], 1);
$slot = $slots->tryAcquire();
if (!is_resource($slot)) exit(2);
$process = proc_open(['/usr/local/bin/vaultflow-projection-test-launcher',(string)getmypid(),'20000',PHP_BINARY,__DIR__.'/projection_deadline_fixture.php'],
    [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w'],3=>$slot],$pipes,__DIR__,[],['bypass_shell'=>true]);
if (!is_resource($process)) exit(3);
fwrite($pipes[0],'busy');
fclose($pipes[0]);
$pid = proc_get_status($process)['pid'];
stream_set_timeout($pipes[1],5);
if (fread($pipes[1],7) !== 'partial') exit(4);
echo "READY=$pid\n";
fflush(STDOUT);
while (true) { usleep(10000); }
