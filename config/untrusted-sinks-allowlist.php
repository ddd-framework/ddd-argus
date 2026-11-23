<?php

declare(strict_types=1);

/**
 * Raw sink calls of this package that are fine, each with its reason (Core skill ddd-untrusted-input-specialist).
 * Checked by tests/UntrustedSinkScanTest.php.
 */
return [
    ['file' => 'src/Domain/Base/Repo/Argus/Utils/ArgusApiOperations.php', 'sink' => 'http-client', 'reason' => 'the Argus transport: base URLs from configuration and absolute URLs of external APIs chosen by package or application code; a URL from outside must pass GuardedHttpFetchService before it becomes an Argus call'],
];
