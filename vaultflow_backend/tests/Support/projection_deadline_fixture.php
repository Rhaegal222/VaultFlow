<?php

declare(strict_types=1);

// Synthetic CLI only, no application or database.
$input = stream_get_contents(STDIN);
switch ($input) {
    case 'address-space':
        // Read actual kernel limits, not the PHP heap limit.
        $limits = file_get_contents('/proc/self/limits');
        if (!is_string($limits) || !preg_match('/^Max address space\s+536870912\s+536870912\s+bytes/m', $limits)) {
            exit(8);
        }
        echo 'address-space-bounded';
        break;
    case 'descendant':
        $process = @proc_open([PHP_BINARY, '-r', 'echo "unexpected";'], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
        if (is_resource($process)) {
            foreach ($pipes as $pipe) fclose($pipe);
            proc_close($process);
            exit(9);
        }
        echo 'descendant-denied';
        break;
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
