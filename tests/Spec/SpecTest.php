<?php

declare(strict_types=1);

namespace Survos\CiteProc\Tests\Spec;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * The official CSL processor test suite (run `composer fetch-test-suite` first).
 *
 * Fixtures listed in tests/Spec/passing.txt must pass: that is the ratchet `composer test` enforces.
 * The full suite, with failures, runs with `vendor/bin/phpunit --group spec-all` or `composer spec`.
 */
final class SpecTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function passing(): iterable
    {
        $all = Fixture::all();
        if ([] === $all) {
            yield 'test suite missing' => [''];
        }
        foreach (self::passingList() as $name) {
            if (isset($all[$name])) {
                yield $name => [$all[$name]];
            }
        }
    }

    /** @return iterable<string, array{string}> */
    public static function all(): iterable
    {
        $all = Fixture::all();
        if ([] === $all) {
            yield 'test suite missing' => [''];
        }
        foreach ($all as $name => $path) {
            yield $name => [$path];
        }
    }

    #[DataProvider('passing')]
    public function testPassingFixture(string $path): void
    {
        $this->check($path);
    }

    #[DataProvider('all')]
    #[Group('spec-all')]
    public function testFixture(string $path): void
    {
        $this->check($path);
    }

    private function check(string $path): void
    {
        if ('' === $path) {
            $this->markTestSkipped('Run `composer fetch-test-suite` first.');
        }
        $fixture = Fixture::load($path);
        if (($why = $fixture->unsupported()) !== null) {
            $this->markTestSkipped($why);
        }
        $this->assertSame($fixture->expected(), $fixture->run(), $fixture->name);
    }

    /** @return list<string> */
    public static function passingList(): array
    {
        $file = __DIR__.'/passing.txt';

        return is_file($file) ? array_values(array_filter(array_map('trim', file($file)))) : [];
    }
}
