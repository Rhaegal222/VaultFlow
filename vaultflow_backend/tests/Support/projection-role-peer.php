<?php

declare(strict_types=1);

// Trusted synthetic provisioning peer, not the projection runtime or a service.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Tests\Support\SyntheticPostgresDatabase as Lease;
use Tests\Support\ProjectionSyntheticRole;

function emit(string $kind,array $witness): void {
    fwrite(STDOUT,json_encode(['kind'=>$kind,'witness'=>$witness],JSON_THROW_ON_ERROR)."\n");
    fflush(STDOUT);
}

try {
    $ready = null;
    Lease::run(static function () use (&$ready): void {
        Lease::requireCleanupConfirmation();
        $lease = Lease::current();
        if (\Illuminate\Support\Facades\Artisan::call('migrate',['--force'=>true]) !== 0) throw new RuntimeException('Peer migration failed.');
        $role = ProjectionSyntheticRole::create($lease,config('database.connections.pgsql'));
        try {
            $role->installPublicCanary();
            $role->assertRestrictedOperationsDenied();
            $role->assertNoOtherDatabaseConnections();
            $ready = $role->canaryWitness();
            emit('ready',$ready);
            while (($raw = fgets(STDIN,1025)) !== false) {
                if (strlen($raw)>1024 || !str_ends_with($raw,"\n")) throw new RuntimeException('Invalid peer command.');
                $cmd = json_decode($raw,true,8,JSON_THROW_ON_ERROR);
                if (($cmd['kind']??null)==='stop' && array_keys($cmd)===['kind']) break;
                if (($cmd['kind']??null)==='cross' && array_keys($cmd)===['kind','role_oid']) {
                    $role->assertCanaryPublicTo($cmd['role_oid']);
                    $role->assertNoOtherDatabaseConnections();
                    emit('cross',$role->canaryWitness());
                } elseif (($cmd['kind']??null)==='witness' && array_keys($cmd)===['kind']) {
                    $role->assertNoOtherDatabaseConnections();
                    emit('witness',$role->canaryWitness());
                } else {
                    throw new RuntimeException('Invalid peer command.');
                }
            }
        } finally {
            $role->destroy();
        }
        Lease::confirmCleanup();
    });
    emit('done',$ready);
} catch (Throwable) {
    fwrite(STDERR,"Synthetic projection peer failed; no diagnostic payload.\n");
    exit(1);
}
