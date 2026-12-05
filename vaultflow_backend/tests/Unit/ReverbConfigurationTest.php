<?php

namespace Tests\Unit;

use Illuminate\Support\Env;
use PHPUnit\Framework\TestCase;

class ReverbConfigurationTest extends TestCase
{
    public function test_origins_are_explicit_and_wildcards_are_rejected(): void
    {
        $repository = Env::getRepository();
        $previous = $repository->get('REVERB_ALLOWED_ORIGINS');

        try {
            $repository->set('REVERB_ALLOWED_ORIGINS', ' example.test, *, *.example.test, example.test, , app.example.test ');
            $config = require __DIR__.'/../../config/reverb.php';

            $this->assertSame(
                ['example.test', 'app.example.test'],
                $config['apps']['apps'][0]['allowed_origins'],
            );

            $repository->set('REVERB_ALLOWED_ORIGINS', '');
            $config = require __DIR__.'/../../config/reverb.php';

            $this->assertSame([], $config['apps']['apps'][0]['allowed_origins']);
        } finally {
            if ($previous === null) {
                $repository->clear('REVERB_ALLOWED_ORIGINS');
            } else {
                $repository->set('REVERB_ALLOWED_ORIGINS', $previous);
            }
        }
    }
}
