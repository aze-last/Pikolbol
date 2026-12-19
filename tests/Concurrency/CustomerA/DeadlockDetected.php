<?php

namespace Tests\Concurrency\CustomerA;

use RuntimeException;

/**
 * Thrown by the harness when a worker surfaces a MySQL deadlock
 * (SQLSTATE 40001 / driver error 1213). The iteration is retried instead of
 * being treated as an application-level race failure.
 */
class DeadlockDetected extends RuntimeException {}
