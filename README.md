# MarkdownCodeValidator

**Professional PHP tool for validating code examples in Markdown documentation**

[![PHP Version](https://img.shields.io/badge/php-%5E8.1-blue)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-green)](LICENSE)

## The Problem It Solves

Documentation examples get outdated and break. Developers copy examples that don't actually work. Code changes break old examples and nobody notices. **MarkdownCodeValidator** prevents that by treating documentation examples as code - validating them on every commit.

## What It Does

The validator parses Markdown files, extracts PHP code blocks, and validates them through a comprehensive pipeline:

- **Syntax Linting** - Catches parse errors with `php -l`
- **Static Analysis** - PHPStan checks types and best practices
- **Code Execution** (optional) - Actually runs examples to catch runtime errors
- **Output Verification** - Confirms output matches expected values

Developers mark examples with simple comments:

```php
// @skip - Skip validation (for examples requiring external setup)
// @test - Execute only with --execute flag
// @expect: value - Verify output matches this
```

## Features

- Robust Markdown parsing with `league/commonmark`
- PHP syntax linting for all code blocks
- Optional PHPStan static analysis (fully configurable)
- Optional code execution in isolated environment
- Output verification with `@expect:` markers
- Human-readable terminal reports
- JSON output for CI/CD integration
- Full CLI tool with extensive options

## Requirements

- PHP 8.1 or higher
- Composer

## Installation

```bash
composer require yourusername/markdown-code-validator --dev
```

Or install globally:

```bash
composer global require yourusername/markdown-code-validator
```

## Quick Start

### Basic Usage

```bash
# Lint all documentation
php vendor/bin/validate-docs.php docs/

# Lint and execute test blocks
php vendor/bin/validate-docs.php docs/ --execute

# Use custom PHPStan config
php vendor/bin/validate-docs.php docs/ --phpstan-config=phpstan.neon

# JSON output for CI/CD
php vendor/bin/validate-docs.php docs/ --json
```

### Example Markdown

````markdown
# API Documentation

## Basic Example

```php
<?php
$calculator = new Calculator();
$result = $calculator->add(2, 3);
echo $result;
// @test
// @expect: 5
```

## Advanced Example (Skip Validation)

```php
<?php
// This requires external database connection
$db = new PDO(/* ... */);
// @skip
```
````

## Command Line Options

```
USAGE:
    validate-docs.php [options] <files or directories>

OPTIONS:
    -e, --execute            Execute code blocks marked with @test
    --phpstan-level LEVEL    PHPStan analysis level (default: max)
    --phpstan-config FILE    Path to PHPStan configuration file
    --json                   Output results in JSON format
    -v, --verbose            Enable verbose output
    --no-phpstan             Disable PHPStan static analysis
    --preserve-temp          Preserve temporary files for debugging
    -h, --help               Show help message
    --version                Show version information
```

## Code Block Markers

Control validation behavior with inline markers:

| Marker | Description |
|--------|-------------|
| `// @skip` | Skip validation entirely |
| `// @test` | Execute code (requires `--execute` flag) |
| `// @expect: OUTPUT` | Verify output matches expected value |

## Output Formats

### Terminal Report

```
Documentation Validation Report
================================
Files: 5 | Total blocks: 28 | Failures: 2

❌ docs/guide.md (2 failures)
   Line 45: Expected output: 42
   Got: 41

✅ docs/api.md (0 failures)

🎉 All validations passed!
```

### JSON Report

```json
{
  "success": false,
  "summary": {
    "total_files": 5,
    "total_blocks": 28,
    "total_failures": 2
  },
  "files": [...]
}
```

## Programmatic Usage

```php
<?php

use Documentation\MarkdownCodeValidator;

$validator = new MarkdownCodeValidator([
    'phpstan_enabled' => true,
    'phpstan_level' => 'max',
    'execute_code' => true,
]);

$results = $validator->validateFiles(['docs/']);

if (!$results->isSuccess()) {
    echo "Validation failed with " . $results->getTotalFailures() . " errors\n";
    exit(1);
}
```

## Configuration

### PHPStan Configuration

Create a `phpstan.neon` file:

```neon
parameters:
    level: max
    paths:
        - src
    checkMissingIterableValueType: true
```

Use with:

```bash
php vendor/bin/validate-docs.php docs/ --phpstan-config=phpstan.neon
```

### Constructor Options

```php
$validator = new MarkdownCodeValidator([
    'phpstan_enabled' => true,        // Enable PHPStan analysis
    'phpstan_level' => 'max',         // PHPStan level (0-9 or max)
    'phpstan_config' => 'path.neon',  // Path to PHPStan config
    'execute_code' => false,          // Execute @test blocks
    'test_marker' => '@test',         // Marker for executable blocks
    'expect_marker' => '@expect:',    // Marker for expected output
    'skip_marker' => '@skip',         // Marker to skip blocks
    'temp_dir' => sys_get_temp_dir(), // Temp directory for execution
    'preserve_temp_files' => false,   // Keep temp files for debugging
    'verbose' => false,               // Verbose output
]);
```

## GitHub Actions Integration

```yaml
name: Validate Documentation

on: [push, pull_request]

jobs:
  validate-docs:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php-version: ['8.1', '8.2', '8.3']

    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php-version }}

      - name: Install dependencies
        run: composer install

      - name: Validate documentation
        run: php vendor/bin/validate-docs.php docs/ --execute
```

## Use Cases

### Framework Documentation

Perfect for validating examples in:
- Laminas MVC documentation
- Mezzio framework guides
- Any PHP library or framework docs

### API Documentation

Ensure your API examples actually work:

```php
<?php
$client = new ApiClient();
$response = $client->get('/users');
echo $response->getStatusCode();
// @test
// @expect: 200
```

### Tutorial Content

Keep tutorial code up-to-date:
- Blog posts with code examples
- Documentation tutorials
- README examples

## Best Practices

1. **Mark setup code with `@skip`** - Database connections, external APIs
2. **Use `@test` for critical examples** - Core functionality, common use cases
3. **Verify outputs with `@expect:`** - Ensure examples produce correct results
4. **Run in CI/CD** - Catch breaking changes before they reach users
5. **Use appropriate PHPStan level** - Balance strictness with practicality

## Documentation

- [Getting Started Guide](docs/getting-started.md)
- [Integration Guide](INTEGRATION_GUIDE.md)
- [Best Practices](BEST_PRACTICES.md)
- [Quick Reference](QUICK_REFERENCE.md)

## Architecture

### Core Components

- **MarkdownCodeValidator** - Main validator class
- **CodeBlockResult** - Result for individual code block
- **ValidationResult** - Result for single file
- **ValidationResultCollection** - Result for multiple files

### Validation Pipeline

1. Parse Markdown with `league/commonmark`
2. Extract PHP code blocks (fenced with `php` language)
3. For each block:
   - Check for `@skip` marker
   - Lint with `php -l`
   - Analyze with PHPStan (if enabled)
   - Execute (if `--execute` and `@test` present)
   - Verify output against `@expect:` marker
4. Generate report

## Contributing

Contributions are welcome! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Add tests if applicable
5. Submit a pull request

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Credits

Created for validating Laminas and Mezzio framework documentation, but works with any PHP project.

## Support

- **Issues**: [GitHub Issues](https://github.com/yourusername/MarkdownCodeValidator/issues)
- **Discussions**: [GitHub Discussions](https://github.com/yourusername/MarkdownCodeValidator/discussions)

---

Made with ❤️ for better documentation
