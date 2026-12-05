<?php

declare(strict_types=1);

use App\Data\Accounting\CaptureConfirmationCommand;
use App\Data\AI\CaptureDraftFields;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\AI\CaptureDraftRegistry;
use App\Services\AI\CaptureDraftReview;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// This worker accepts only a disposable synthetic schema. The generated
// test bearer arrives via stdin, never argv, stdout or a persistent file.
$schema = $argv[1] ?? '';
$database = \Tests\Support\SyntheticPostgresDatabase::workerDatabase();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || $database === null
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p3_capture_race_[0-9a-f]{24}$/D', $schema)) {
    exit(2);
}
try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $identity = DB::selectOne('SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid');
    if ($identity->db !== $database || $identity->schema !== $schema) {
        exit(2);
    }
    $connection = DB::connection();
    $pdo = $connection->getPdo();
    $input = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
    $owner = User::findOrFail((int) $input['owner_id']);
    $bearer = $input['bearer'];
    $token = PersonalAccessToken::findToken($bearer);
    if ($token === null) {
        throw new AuthenticationException();
    }
    $owner->withAccessToken($token);
    $draftId = $input['draft_id'];
    $digest = $input['digest'];
    $gate = $input['gate'];
    $action = $input['action'];
    fwrite(STDOUT, 'READY PID='.$identity->pid."\n");
    fflush(STDOUT);
    try {
        $result = DB::transaction(function () use ($owner, $bearer, $draftId, $digest, $gate, $action, $input): array {
            $result = match ($action) {
                'confirm' => (static function () use ($owner, $bearer, $draftId, $digest): array {
                    $receipt = app(LedgerJournal::class)->confirmCapture($owner, $bearer,
                        new CaptureConfirmationCommand($draftId, 1, $digest, true));
                    return ['outcome' => 'ok', 'posting_id' => $receipt->postingId, 'replayed' => $receipt->replayed];
                })(),
                'revoke' => (static function () use ($owner, $bearer, $draftId, $digest): array {
                    app(CaptureDraftReview::class)->revokeConsent($owner, $bearer, $draftId, 1, $digest);
                    return ['outcome' => 'ok'];
                })(),
                'revise' => (static function () use ($owner, $draftId, $input): array {
                    $revision = app(CaptureDraftRegistry::class)->revise($owner, $draftId, 1,
                        CaptureDraftFields::fromFields($input['fields']), true);
                    return ['outcome' => 'ok', 'revision' => $revision['draft_revision']];
                })(),
                default => throw new LogicException('Unsupported synthetic capture action.'),
            };
            if ($gate !== null) {
                // All application mutations have completed but remain
                // uncommitted. Parent observes a genuine waiting peer.
                fwrite(STDOUT, "LOCKED\n");
                fflush(STDOUT);
                DB::select('SELECT pg_advisory_xact_lock_shared(?)', [$gate]);
            }
            return $result;
        });
    } catch (ValidationException|AuthenticationException) {
        $result = ['outcome' => 'rejected'];
    }
    $end = DB::selectOne('SELECT current_database() AS db, current_schema() AS schema, pg_backend_pid() AS pid');
    if (DB::connection() !== $connection || $connection->getPdo() !== $pdo
        || $end->db !== $database || $end->schema !== $schema || (int) $end->pid !== (int) $identity->pid
        || DB::transactionLevel() !== 0 || $pdo->inTransaction()
        || \Tests\Support\SyntheticPostgresDatabase::workerDatabase() !== $database) {
        throw new LogicException('Synthetic worker connection identity changed.');
    }
    fwrite(STDOUT, 'RESULT='.json_encode($result, JSON_THROW_ON_ERROR)."\n");
} catch (Throwable) {
    // Do not print exception arguments, SQL bindings or bearer.
    fwrite(STDERR, "Independent synthetic capture worker failed.\n");
    exit(1);
}
