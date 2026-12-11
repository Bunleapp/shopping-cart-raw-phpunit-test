<?php

/**
 * A tiny unit-testing "framework" written in raw PHP.
 * No PHPUnit, no Composer – just functions and exceptions.
 *
 *   test()         – register and run one test
 *   assertSame()   – strict equality (===)
 *   assertTrue()   – value must be true
 *   assertFalse()  – value must be false
 *   assertThrows() – code must throw a given exception class
 */

declare(strict_types=1);

/** Thrown when an assertion fails. Remembers the test file + line that failed. */
final class AssertionFailed extends Exception
{
    public string $where = '';

    public function __construct(string $message)
    {
        parent::__construct($message);

        // Find the first stack frame outside this file = the line in the test.
        foreach ($this->getTrace() as $frame) {
            if (isset($frame['file']) && $frame['file'] !== __FILE__) {
                $this->where = basename($frame['file']) . ':' . $frame['line'];
                break;
            }
        }
    }
}

/** @var list<array{group: string, name: string, passed: bool, message: string, where: string, ms: float}> */
$results = [];

/** Run one test and record whether it passed. */
function test(string $group, string $name, callable $fn): void
{
    global $results;

    $start = microtime(true);
    $passed = true;
    $message = '';
    $where = '';

    try {
        $fn();
    } catch (AssertionFailed $e) {
        $passed = false;
        $message = $e->getMessage();
        $where = $e->where;
    } catch (Throwable $e) {
        // Any other exception = the code under test crashed.
        $passed = false;
        $message = get_class($e) . ': ' . $e->getMessage();
        $where = basename($e->getFile()) . ':' . $e->getLine();
    }

    $results[] = [
        'group'   => $group,
        'name'    => $name,
        'passed'  => $passed,
        'message' => $message,
        'where'   => $where,
        'ms'      => (microtime(true) - $start) * 1000,
    ];
}

function assertSame(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new AssertionFailed(
            'Expected ' . var_export($expected, true)
            . ' but got ' . var_export($actual, true)
        );
    }
}

function assertTrue(mixed $actual): void
{
    if ($actual !== true) {
        throw new AssertionFailed('Expected true but got ' . var_export($actual, true));
    }
}

function assertFalse(mixed $actual): void
{
    if ($actual !== false) {
        throw new AssertionFailed('Expected false but got ' . var_export($actual, true));
    }
}

/** @param class-string<Throwable> $exceptionClass */
function assertThrows(string $exceptionClass, callable $fn, ?string $message = null): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if (!$e instanceof $exceptionClass) {
            throw new AssertionFailed("Expected $exceptionClass but got " . get_class($e));
        }
        if ($message !== null && $e->getMessage() !== $message) {
            throw new AssertionFailed("Expected message '$message' but got '{$e->getMessage()}'");
        }
        return; // correct exception was thrown
    }

    throw new AssertionFailed("Expected $exceptionClass but nothing was thrown");
}
