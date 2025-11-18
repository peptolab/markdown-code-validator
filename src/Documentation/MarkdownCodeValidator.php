<?php

declare(strict_types=1);

namespace Documentation;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Query;
use League\CommonMark\Parser\MarkdownParser;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;

/**
 * Represents the validation result for a single code block
 */
class CodeBlockResult
{
    private bool $success;
    private int $lineNumber;
    private string $code;
    /** @var array<string> */
    private array $errors;
    private ?string $output;
    private ?string $expectedOutput;
    private bool $skipped;

    /**
     * @param array<string> $errors
     */
    public function __construct(
        bool $success,
        int $lineNumber,
        string $code,
        array $errors = [],
        ?string $output = null,
        ?string $expectedOutput = null,
        bool $skipped = false
    ) {
        $this->success = $success;
        $this->lineNumber = $lineNumber;
        $this->code = $code;
        $this->errors = $errors;
        $this->output = $output;
        $this->expectedOutput = $expectedOutput;
        $this->skipped = $skipped;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isSkipped(): bool
    {
        return $this->skipped;
    }

    public function getLineNumber(): int
    {
        return $this->lineNumber;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @return array<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getOutput(): ?string
    {
        return $this->output;
    }

    public function getExpectedOutput(): ?string
    {
        return $this->expectedOutput;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'success' => $this->success,
            'skipped' => $this->skipped,
            'line_number' => $this->lineNumber,
            'errors' => $this->errors,
            'output' => $this->output,
            'expected_output' => $this->expectedOutput,
        ];
    }
}

/**
 * Represents the validation result for a single Markdown file
 */
class ValidationResult
{
    private string $filePath;
    /** @var array<CodeBlockResult> */
    private array $blockResults;

    /**
     * @param array<CodeBlockResult> $blockResults
     */
    public function __construct(string $filePath, array $blockResults)
    {
        $this->filePath = $filePath;
        $this->blockResults = $blockResults;
    }

    public function getFilePath(): string
    {
        return $this->filePath;
    }

    /**
     * @return array<CodeBlockResult>
     */
    public function getBlockResults(): array
    {
        return $this->blockResults;
    }

    public function getTotalBlocks(): int
    {
        return count(array_filter($this->blockResults, fn($r) => !$r->isSkipped()));
    }

    public function getFailureCount(): int
    {
        return count(array_filter(
            $this->blockResults,
            fn($r) => !$r->isSuccess() && !$r->isSkipped()
        ));
    }

    public function isSuccess(): bool
    {
        return $this->getFailureCount() === 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'file' => $this->filePath,
            'success' => $this->isSuccess(),
            'total_blocks' => $this->getTotalBlocks(),
            'failures' => $this->getFailureCount(),
            'blocks' => array_map(fn($r) => $r->toArray(), $this->blockResults),
        ];
    }
}

/**
 * Represents a collection of validation results for multiple files
 */
class ValidationResultCollection
{
    /** @var array<ValidationResult> */
    private array $results;

    /**
     * @param array<ValidationResult> $results
     */
    public function __construct(array $results)
    {
        $this->results = $results;
    }

    /**
     * @return array<ValidationResult>
     */
    public function getResults(): array
    {
        return $this->results;
    }

    public function getTotalFiles(): int
    {
        return count($this->results);
    }

    public function getTotalBlocks(): int
    {
        return array_sum(array_map(fn($r) => $r->getTotalBlocks(), $this->results));
    }

    public function getTotalFailures(): int
    {
        return array_sum(array_map(fn($r) => $r->getFailureCount(), $this->results));
    }

    public function isSuccess(): bool
    {
        return $this->getTotalFailures() === 0;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'success' => $this->isSuccess(),
            'summary' => [
                'total_files' => $this->getTotalFiles(),
                'total_blocks' => $this->getTotalBlocks(),
                'total_failures' => $this->getTotalFailures(),
            ],
            'files' => array_map(fn($r) => $r->toArray(), $this->results),
        ];
    }
}

/**
 * Main validator class for validating PHP code blocks in Markdown documentation
 */
class MarkdownCodeValidator
{
    private bool $phpstanEnabled;
    private string $phpstanLevel;
    private ?string $phpstanConfig;
    private bool $executeCode;
    private string $testMarker;
    private string $expectMarker;
    private string $skipMarker;
    private string $tempDir;
    private bool $preserveTempFiles;
    private bool $verbose;

    /** @var array<string> */
    private array $tempFiles = [];

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(array $options = [])
    {
        $this->phpstanEnabled = $options['phpstan_enabled'] ?? true;
        $this->phpstanLevel = $options['phpstan_level'] ?? 'max';
        $this->phpstanConfig = $options['phpstan_config'] ?? null;
        $this->executeCode = $options['execute_code'] ?? false;
        $this->testMarker = $options['test_marker'] ?? '@test';
        $this->expectMarker = $options['expect_marker'] ?? '@expect:';
        $this->skipMarker = $options['skip_marker'] ?? '@skip';
        $this->tempDir = $options['temp_dir'] ?? sys_get_temp_dir();
        $this->preserveTempFiles = $options['preserve_temp_files'] ?? false;
        $this->verbose = $options['verbose'] ?? false;
    }

    /**
     * Clean up temporary files on destruction
     */
    public function __destruct()
    {
        if (!$this->preserveTempFiles) {
            foreach ($this->tempFiles as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }
        }
    }

    /**
     * Validate a single Markdown file
     */
    public function validateFile(string $filePath): ValidationResult
    {
        if (!file_exists($filePath)) {
            throw new \InvalidArgumentException("File not found: {$filePath}");
        }

        $markdown = file_get_contents($filePath);
        if ($markdown === false) {
            throw new \RuntimeException("Failed to read file: {$filePath}");
        }

        $codeBlocks = $this->extractPhpCodeBlocks($markdown);
        $blockResults = [];

        foreach ($codeBlocks as $block) {
            $blockResults[] = $this->validateCodeBlock(
                $block['code'],
                $block['line']
            );
        }

        return new ValidationResult($filePath, $blockResults);
    }

    /**
     * Validate multiple Markdown files (can be files or directories)
     *
     * @param array<string> $paths
     */
    public function validateFiles(array $paths): ValidationResultCollection
    {
        $files = $this->collectMarkdownFiles($paths);
        $results = [];

        foreach ($files as $file) {
            $results[] = $this->validateFile($file);
        }

        return new ValidationResultCollection($results);
    }

    /**
     * Collect all Markdown files from given paths (files or directories)
     *
     * @param array<string> $paths
     * @return array<string>
     */
    private function collectMarkdownFiles(array $paths): array
    {
        $files = [];

        foreach ($paths as $path) {
            if (is_file($path)) {
                $files[] = $path;
            } elseif (is_dir($path)) {
                $iterator = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($path)
                );
                foreach ($iterator as $file) {
                    if ($file->isFile() && preg_match('/\.md$/i', $file->getPathname())) {
                        $files[] = $file->getPathname();
                    }
                }
            }
        }

        return $files;
    }

    /**
     * Extract PHP code blocks from Markdown content
     *
     * @return array<array{code: string, line: int}>
     */
    private function extractPhpCodeBlocks(string $markdown): array
    {
        $environment = new Environment([]);
        $environment->addExtension(new CommonMarkCoreExtension());

        $parser = new MarkdownParser($environment);
        $document = $parser->parse($markdown);

        $query = new Query();
        $query->where(Query::type(FencedCode::class));
        $codeNodes = $query->findAll($document);

        $blocks = [];
        foreach ($codeNodes as $node) {
            if (!$node instanceof FencedCode) {
                continue;
            }

            $info = $node->getInfo();
            if ($info === null) {
                continue;
            }

            $language = strtolower(trim(explode(' ', $info)[0]));
            if ($language !== 'php') {
                continue;
            }

            $code = $node->getLiteral();
            $line = $node->getStartLine();

            $blocks[] = [
                'code' => $code,
                'line' => $line,
            ];
        }

        return $blocks;
    }

    /**
     * Validate a single code block
     */
    private function validateCodeBlock(string $code, int $lineNumber): CodeBlockResult
    {
        // Check for skip marker
        if ($this->hasMarker($code, $this->skipMarker)) {
            return new CodeBlockResult(
                success: true,
                lineNumber: $lineNumber,
                code: $code,
                skipped: true
            );
        }

        $errors = [];

        // Step 1: Syntax linting
        $lintErrors = $this->lintCode($code);
        if (!empty($lintErrors)) {
            $errors = array_merge($errors, $lintErrors);
        }

        // Step 2: Static analysis with PHPStan
        if ($this->phpstanEnabled && empty($lintErrors)) {
            $phpstanErrors = $this->analyzeWithPhpstan($code);
            if (!empty($phpstanErrors)) {
                $errors = array_merge($errors, $phpstanErrors);
            }
        }

        // Step 3: Code execution (if enabled)
        $output = null;
        $expectedOutput = null;

        if ($this->executeCode && $this->hasMarker($code, $this->testMarker)) {
            $expectedOutput = $this->extractExpectedOutput($code);

            try {
                $output = $this->executeCode($code);

                if ($expectedOutput !== null && trim($output) !== trim($expectedOutput)) {
                    $errors[] = sprintf(
                        "Expected output: %s\nGot: %s",
                        $expectedOutput,
                        $output
                    );
                }
            } catch (\Throwable $e) {
                $errors[] = "Execution error: " . $e->getMessage();
            }
        }

        return new CodeBlockResult(
            success: empty($errors),
            lineNumber: $lineNumber,
            code: $code,
            errors: $errors,
            output: $output,
            expectedOutput: $expectedOutput
        );
    }

    /**
     * Check if code contains a specific marker
     */
    private function hasMarker(string $code, string $marker): bool
    {
        return str_contains($code, '//' . $marker) || str_contains($code, '# ' . $marker);
    }

    /**
     * Extract expected output from @expect: marker
     */
    private function extractExpectedOutput(string $code): ?string
    {
        $pattern = '/' . preg_quote('//' . $this->expectMarker, '/') . '\s*(.+?)$/m';
        if (preg_match($pattern, $code, $matches)) {
            return trim($matches[1]);
        }

        $pattern = '/' . preg_quote('# ' . $this->expectMarker, '/') . '\s*(.+?)$/m';
        if (preg_match($pattern, $code, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    /**
     * Lint PHP code for syntax errors
     *
     * @return array<string>
     */
    private function lintCode(string $code): array
    {
        $tempFile = $this->createTempFile($code);

        $output = [];
        $returnCode = 0;
        exec("php -l " . escapeshellarg($tempFile) . " 2>&1", $output, $returnCode);

        if ($returnCode !== 0) {
            // Clean up the output to remove temp file references
            $errors = array_map(function ($line) use ($tempFile) {
                return str_replace($tempFile, '<code>', $line);
            }, $output);

            return array_filter($errors, fn($line) => !str_contains($line, 'No syntax errors'));
        }

        return [];
    }

    /**
     * Analyze code with PHPStan
     *
     * @return array<string>
     */
    private function analyzeWithPhpstan(string $code): array
    {
        // Check if PHPStan is available
        $phpstanPath = $this->findPhpstan();
        if ($phpstanPath === null) {
            if ($this->verbose) {
                return ["PHPStan not found, skipping static analysis"];
            }
            return [];
        }

        $tempFile = $this->createTempFile($code);

        $command = sprintf(
            "%s analyse %s --level=%s --error-format=raw --no-progress 2>&1",
            escapeshellarg($phpstanPath),
            escapeshellarg($tempFile),
            escapeshellarg($this->phpstanLevel)
        );

        if ($this->phpstanConfig !== null) {
            $command .= " -c " . escapeshellarg($this->phpstanConfig);
        }

        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);

        if ($returnCode !== 0 && !empty($output)) {
            // Parse PHPStan output and clean up temp file references
            $errors = array_map(function ($line) use ($tempFile) {
                return str_replace($tempFile, '<code>', $line);
            }, $output);

            return array_filter($errors, fn($line) => trim($line) !== '');
        }

        return [];
    }

    /**
     * Find PHPStan executable
     */
    private function findPhpstan(): ?string
    {
        // Try vendor/bin/phpstan first
        $vendorPath = __DIR__ . '/../../vendor/bin/phpstan';
        if (file_exists($vendorPath)) {
            return $vendorPath;
        }

        // Try global phpstan
        $output = [];
        $returnCode = 0;
        exec('which phpstan 2>&1', $output, $returnCode);

        if ($returnCode === 0 && !empty($output)) {
            return trim($output[0]);
        }

        return null;
    }

    /**
     * Execute PHP code and capture output
     */
    private function executeCode(string $code): string
    {
        $tempFile = $this->createTempFile($code);

        $output = [];
        $returnCode = 0;
        exec("php " . escapeshellarg($tempFile) . " 2>&1", $output, $returnCode);

        if ($returnCode !== 0) {
            throw new \RuntimeException("Code execution failed with code {$returnCode}");
        }

        return implode("\n", $output);
    }

    /**
     * Create a temporary file with PHP code
     */
    private function createTempFile(string $code): string
    {
        $tempFile = tempnam($this->tempDir, 'php_validate_');
        if ($tempFile === false) {
            throw new \RuntimeException("Failed to create temporary file");
        }

        // Ensure .php extension
        $phpFile = $tempFile . '.php';
        rename($tempFile, $phpFile);

        // Ensure code starts with <?php
        if (!str_starts_with(ltrim($code), '<?php')) {
            $code = "<?php\n" . $code;
        }

        if (file_put_contents($phpFile, $code) === false) {
            throw new \RuntimeException("Failed to write to temporary file");
        }

        $this->tempFiles[] = $phpFile;

        return $phpFile;
    }
}
