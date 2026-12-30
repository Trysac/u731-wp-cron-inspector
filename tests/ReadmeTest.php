<?php

declare(strict_types=1);

namespace Trysac\WpCronInspector\Tests {
    use PHPUnit\Framework\TestCase;

    /**
     * Runs the README example exactly as written, with test doubles for the WordPress functions.
     *
     * @internal
     */
    final class ReadmeTest extends TestCase
    {
        public function testUsageExamplePrintsTheOutputShownBelowIt(): void
        {
            $readme = file_get_contents(dirname(__DIR__) . '/README.md');
            self::assertIsString($readme);
            self::assertSame(1, preg_match('/```php\R(.*?)```.*?```text\R(.*?)```/s', $readme, $blocks));

            $due = time() - 3600;
            $later = $due + 100000;
            $event = ['schedule' => false, 'args' => []];
            \ReadmeOptions::$cron = [
                $due => ['mail_queue' => ['k' => $event], 'send_digest' => ['k' => $event]],
                $later => ['old_plugin_task' => ['k' => $event], 'sync' => ['k' => $event]],
                $later + 60 => ['sync' => ['k' => $event]],
                'version' => 2,
            ];
            \RegistryStubState::$hasActionResult = 10;
            \RegistryStubState::$hooksWithoutAction = ['old_plugin_task'];

            $file = tempnam(sys_get_temp_dir(), 'cron');
            self::assertIsString($file);
            try {
                file_put_contents($file, "<?php\n\ndeclare(strict_types=1);\n\n" . $blocks[1]);
                ob_start();
                try {
                    require $file;
                } finally {
                    $output = ob_get_clean();
                }
            } finally {
                unlink($file);
                \RegistryStubState::$hooksWithoutAction = [];
            }

            self::assertIsString($output);
            // The example reads the real clock, so a second may pass between the fixture and the run.
            self::assertSame(
                str_replace("\r\n", "\n", $blocks[2]),
                str_replace('1h 0m 1s', '1h 0m 0s', str_replace(PHP_EOL, "\n", $output)),
            );
        }
    }
}

namespace {
    final class ReadmeOptions
    {
        /** @var array<int|string, mixed> */
        public static array $cron = [];
    }

    if (!function_exists('get_option')) {
        function get_option(string $name): mixed
        {
            return $name === 'cron' ? \ReadmeOptions::$cron : false;
        }
    }
}
