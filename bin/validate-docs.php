#!/usr/bin/env php
<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Documentation\MarkdownCodeValidator;

/**
 * CLI tool for validating PHP code blocks in Markdown documentation
 */
class ValidateDocsCLI
{
    private const VERSION = '1.0.0';

    /** @var array<string> */
    private array $paths = [];
    private bool $execute = false;
    private string $phpstanLevel = 'max';
    private ?string $phpstanConfig = null;
    private bool $json = false;
    private bool $verbose = false;
    private bool $noPhpstan = false;
    private bool $preserveTemp = false;
    private bool $help = false;

    /**
     * @param array<string> $argv
     */
    public function __construct(array $argv)
    {
        $this->parseArguments($argv);
    }

    public function run(): int
    {
        if ($this->help) {
            $this->showHelp();
            return 0;
        }

        if (empty($this->paths)) {
            $this->error("Error: No files or directories specified\n");
            $this->showUsage();
            return 1;
        }

        try {
            $validator = new MarkdownCodeValidator([
                'phpstan_enabled' => !$this->noPhpstan,
                'phpstan_level' => $this->phpstanLevel,
                'phpstan_config' => $this->phpstanConfig,
                'execute_code' => $this->execute,
                'preserve_temp_files' => $this->preserveTemp,
                'verbose' => $this->verbose,
            ]);

            $results = $validator->validateFiles($this->paths);

            if ($this->json) {
                $this->outputJson($results);
            } else {
                $this->outputTerminal($results);
            }

            return $results->isSuccess() ? 0 : 1;
        } catch (\Throwable $e) {
            $this->error("Fatal error: " . $e->getMessage() . "\n");
            if ($this->verbose) {
                $this->error($e->getTraceAsString() . "\n");
            }
            return 1;
        }
    }

    /**
     * @param array<string> $argv
     */
    private function parseArguments(array $argv): void
    {
        // Skip script name
        array_shift($argv);

        for ($i = 0; $i < count($argv); $i++) {
            $arg = $argv[$i];

            switch ($arg) {
                case '--execute':
                case '-e':
                    $this->execute = true;
                    break;

                case '--phpstan-level':
                    if (!isset($argv[$i + 1])) {
                        throw new \InvalidArgumentException("--phpstan-level requires a value");
                    }
                    $this->phpstanLevel = $argv[++$i];
                    break;

                case '--phpstan-config':
                    if (!isset($argv[$i + 1])) {
                        throw new \InvalidArgumentException("--phpstan-config requires a value");
                    }
                    $this->phpstanConfig = $argv[++$i];
                    break;

                case '--json':
                    $this->json = true;
                    break;

                case '--verbose':
                case '-v':
                    $this->verbose = true;
                    break;

                case '--no-phpstan':
                    $this->noPhpstan = true;
                    break;

                case '--preserve-temp':
                    $this->preserveTemp = true;
                    break;

                case '--help':
                case '-h':
                    $this->help = true;
                    break;

                case '--version':
                    echo "validate-docs version " . self::VERSION . "\n";
                    exit(0);

                default:
                    if (str_starts_with($arg, '-')) {
                        throw new \InvalidArgumentException("Unknown option: {$arg}");
                    }
                    $this->paths[] = $arg;
                    break;
            }
        }
    }

    private function showUsage(): void
    {
        echo "Usage: validate-docs.php [options] <files or directories>\n";
        echo "Try 'validate-docs.php --help' for more information.\n";
    }

    private function showHelp(): void
    {
        echo <<<'HELP'
MarkdownCodeValidator - Validate PHP code examples in Markdown documentation

USAGE:
    validate-docs.php [options] <files or directories>

ARGUMENTS:
    <files or directories>    One or more Markdown files or directories to validate

OPTIONS:
    -e, --execute            Execute code blocks marked with @test
    --phpstan-level LEVEL    PHPStan analysis level (default: max)
    --phpstan-config FILE    Path to PHPStan configuration file
    --json                   Output results in JSON format
    -v, --verbose            Enable verbose output
    --no-phpstan             Disable PHPStan static analysis
    --preserve-temp          Preserve temporary files for debugging
    -h, --help               Show this help message
    --version                Show version information

CODE BLOCK MARKERS:
    // @skip                 Skip validation for this block
    // @test                 Execute this block (requires --execute flag)
    // @expect: OUTPUT       Expected output when executed

EXAMPLES:
    # Lint all documentation
    validate-docs.php docs/

    # Lint and execute test blocks
    validate-docs.php docs/ --execute

    # Use custom PHPStan config
    validate-docs.php docs/ --phpstan-config=phpstan.neon

    # JSON output for CI/CD
    validate-docs.php docs/ --json

    # Verbose debugging
    validate-docs.php docs/ --verbose

EXIT CODES:
    0    All code blocks passed validation
    1    One or more code blocks failed validation

For more information, visit: https://github.com/yourusername/MarkdownCodeValidator

HELP;
    }

    private function outputJson(\Documentation\ValidationResultCollection $results): void
    {
        echo json_encode($results->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
    }

    private function outputTerminal(\Documentation\ValidationResultCollection $results): void
    {
        echo "\n";
        echo "Documentation Validation Report\n";
        echo str_repeat("=", 80) . "\n";
        echo sprintf(
            "Files: %d | Total blocks: %d | Failures: %d\n\n",
            $results->getTotalFiles(),
            $results->getTotalBlocks(),
            $results->getTotalFailures()
        );

        foreach ($results->getResults() as $fileResult) {
            $icon = $fileResult->isSuccess() ? '✅' : '❌';
            echo sprintf(
                "%s %s (%d failures)\n",
                $icon,
                $fileResult->getFilePath(),
                $fileResult->getFailureCount()
            );

            if (!$fileResult->isSuccess() || $this->verbose) {
                foreach ($fileResult->getBlockResults() as $blockResult) {
                    if ($blockResult->isSkipped()) {
                        if ($this->verbose) {
                            echo sprintf(
                                "   ⏭️  Line %d: Skipped\n",
                                $blockResult->getLineNumber()
                            );
                        }
                        continue;
                    }

                    if (!$blockResult->isSuccess()) {
                        echo sprintf(
                            "   Line %d:\n",
                            $blockResult->getLineNumber()
                        );
                        foreach ($blockResult->getErrors() as $error) {
                            echo "      " . $error . "\n";
                        }
                    } elseif ($this->verbose) {
                        echo sprintf(
                            "   ✓  Line %d: Passed\n",
                            $blockResult->getLineNumber()
                        );
                    }
                }
            }

            echo "\n";
        }

        if ($results->isSuccess()) {
            echo "🎉 All validations passed!\n\n";
        } else {
            echo "❌ Validation failed with " . $results->getTotalFailures() . " error(s)\n\n";
        }
    }

    private function error(string $message): void
    {
        fwrite(STDERR, $message);
    }
}

// Run the CLI
try {
    $cli = new ValidateDocsCLI($argv);
    exit($cli->run());
} catch (\Throwable $e) {
    fwrite(STDERR, "Error: " . $e->getMessage() . "\n");
    exit(1);
}
