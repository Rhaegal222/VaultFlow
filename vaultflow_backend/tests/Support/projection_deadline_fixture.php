<?php

declare(strict_types=1);

// Synthetic CLI only, no application or database.
$input = stream_get_contents(STDIN);
switch ($input) {
    case 'normal':
        echo '{"synthetic":true}';
        break;
    case 'busy':
        echo 'partial';
        fflush(STDOUT);
        while (true) {
            hash('sha256', 'synthetic');
        }
    case 'oversized':
        echo str_repeat('x', 8192);
        break;
    case 'stderr':
        fwrite(STDERR, 'synthetic diagnostic');
        echo 'must not escape';
        break;
    case 'failed':
        echo 'partial';
        exit(7);
    case 'empty':
        break;
    default:
        echo hash('sha256', $input);
}
