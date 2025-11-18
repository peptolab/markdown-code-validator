# Quick Reference

Quick lookup for MarkdownCodeValidator commands, markers, and common patterns.

## Command Line

### Basic Usage

```bash
# Lint documentation (syntax only)
validate-docs.php docs/

# Lint specific files
validate-docs.php docs/guide.md docs/api.md

# Lint with execution
validate-docs.php docs/ --execute

# Verbose output
validate-docs.php docs/ --verbose
```

### Common Options

| Option | Short | Description |
|--------|-------|-------------|
| `--execute` | `-e` | Execute code blocks marked with `@test` |
| `--verbose` | `-v` | Show detailed output |
| `--json` | | Output JSON format |
| `--help` | `-h` | Show help message |
| `--version` | | Show version |
| `--no-phpstan` | | Disable PHPStan analysis |
| `--preserve-temp` | | Keep temporary files |

### PHPStan Options

```bash
# Custom PHPStan level (0-9 or max)
validate-docs.php docs/ --phpstan-level=6

# Custom PHPStan config
validate-docs.php docs/ --phpstan-config=phpstan.neon

# Disable PHPStan
validate-docs.php docs/ --no-phpstan
```

### Output Formats

```bash
# Terminal output (default)
validate-docs.php docs/

# JSON output
validate-docs.php docs/ --json

# JSON to file
validate-docs.php docs/ --json > report.json
```

## Code Markers

### Available Markers

| Marker | Usage | Description |
|--------|-------|-------------|
| `// @skip` | `// @skip` | Skip validation entirely |
| `// @test` | `// @test` | Execute with `--execute` flag |
| `// @expect:` | `// @expect: value` | Verify output matches value |

### Marker Examples

**Skip validation:**
```php
<?php
$db = new PDO(/* ... */);
// @skip
```

**Execute code:**
```php
<?php
echo "Hello";
// @test
```

**Verify output:**
```php
<?php
echo 42;
// @test
// @expect: 42
```

**Combined markers:**
```php
<?php
$result = 2 + 2;
echo $result;
// @test
// @expect: 4
```

## Exit Codes

| Code | Meaning |
|------|---------|
| `0` | All validations passed |
| `1` | One or more validations failed |

## Composer Scripts

### Add to composer.json

```json
{
    "scripts": {
        "docs:lint": "validate-docs.php docs/",
        "docs:validate": "validate-docs.php docs/ --execute",
        "docs:json": "validate-docs.php docs/ --json"
    }
}
```

### Usage

```bash
composer docs:lint
composer docs:validate
composer docs:json
```

## Programmatic API

### Basic Usage

```php
<?php
use Documentation\MarkdownCodeValidator;

$validator = new MarkdownCodeValidator();
$results = $validator->validateFiles(['docs/']);

if ($results->isSuccess()) {
    echo "All passed!";
} else {
    echo "Failures: " . $results->getTotalFailures();
}
```

### Constructor Options

```php
<?php
$validator = new MarkdownCodeValidator([
    'phpstan_enabled' => true,         // Enable PHPStan
    'phpstan_level' => 'max',          // PHPStan level
    'phpstan_config' => 'config.neon', // PHPStan config path
    'execute_code' => false,           // Execute @test blocks
    'test_marker' => '@test',          // Test marker
    'expect_marker' => '@expect:',     // Expect marker
    'skip_marker' => '@skip',          // Skip marker
    'temp_dir' => sys_get_temp_dir(),  // Temp directory
    'preserve_temp_files' => false,    // Preserve temp files
    'verbose' => false,                // Verbose output
]);
```

### Result Methods

```php
<?php
// ValidationResultCollection
$results->isSuccess(): bool
$results->getTotalFiles(): int
$results->getTotalBlocks(): int
$results->getTotalFailures(): int
$results->getResults(): array
$results->toArray(): array

// ValidationResult
$result->getFilePath(): string
$result->getTotalBlocks(): int
$result->getFailureCount(): int
$result->isSuccess(): bool
$result->getBlockResults(): array
$result->toArray(): array

// CodeBlockResult
$block->isSuccess(): bool
$block->isSkipped(): bool
$block->getLineNumber(): int
$block->getCode(): string
$block->getErrors(): array
$block->getOutput(): ?string
$block->getExpectedOutput(): ?string
$block->toArray(): array
```

## CI/CD Quick Start

### GitHub Actions

```yaml
name: Validate Docs
on: [push, pull_request]
jobs:
  validate:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
      - run: composer install
      - run: php vendor/bin/validate-docs.php docs/
```

### GitLab CI

```yaml
validate-docs:
  image: php:8.3
  script:
    - curl -sS https://getcomposer.org/installer | php
    - php composer.phar install
    - php vendor/bin/validate-docs.php docs/
```

### Pre-commit Hook

```bash
#!/bin/bash
php vendor/bin/validate-docs.php docs/
if [ $? -ne 0 ]; then
    echo "❌ Documentation validation failed"
    exit 1
fi
```

## Common Patterns

### Skip External Dependencies

```php
<?php
// Database, API calls, file I/O
$pdo = new PDO(/* ... */);
// @skip
```

### Test Simple Calculations

```php
<?php
echo 2 + 2;
// @test
// @expect: 4
```

### Test Object Creation

```php
<?php
class User
{
    public function __construct(public string $name) {}
}

$user = new User('John');
echo $user->name;
// @test
// @expect: John
```

### Test Array Operations

```php
<?php
$sum = array_sum([1, 2, 3]);
echo $sum;
// @test
// @expect: 6
```

### Test String Operations

```php
<?php
echo strtoupper('hello');
// @test
// @expect: HELLO
```

### Skip Configuration Files

```php
<?php
return [
    'db' => [
        'host' => 'localhost',
    ],
];
// @skip - Configuration only
```

## Troubleshooting

### PHPStan Not Found

```bash
# Install PHPStan
composer require --dev phpstan/phpstan

# Or disable
validate-docs.php docs/ --no-phpstan
```

### Execution Failures

```bash
# Debug with verbose and preserve temp
validate-docs.php docs/ --execute --verbose --preserve-temp
```

### Too Many Errors

```bash
# Lower PHPStan strictness
validate-docs.php docs/ --phpstan-level=5

# Or disable PHPStan
validate-docs.php docs/ --no-phpstan
```

### Timeout Issues

```bash
# Validate specific directories
validate-docs.php docs/guide/

# Or increase PHP memory
php -d memory_limit=512M vendor/bin/validate-docs.php docs/
```

## File Structure

```
project/
├── vendor/
│   └── bin/
│       └── validate-docs.php       # CLI tool
├── docs/                           # Your documentation
│   ├── guide.md
│   └── api.md
├── composer.json                   # Dependencies
├── phpstan.neon                    # PHPStan config
└── .github/
    └── workflows/
        └── validate-docs.yml       # GitHub Actions
```

## Validation Levels

### Level 1: Syntax Only

```bash
validate-docs.php docs/ --no-phpstan
```

- ✅ Fast feedback
- ✅ Catches syntax errors
- ❌ No type checking
- ❌ No execution

### Level 2: Syntax + Static Analysis (Default)

```bash
validate-docs.php docs/
```

- ✅ Type safety
- ✅ Best practices
- ✅ No execution needed
- ⚠️ Slower than Level 1

### Level 3: Full Validation

```bash
validate-docs.php docs/ --execute
```

- ✅ Catches runtime errors
- ✅ Verifies outputs
- ✅ Complete validation
- ⚠️ Slowest option

## Recommended Workflows

### Development

```bash
# Quick check while writing
validate-docs.php docs/new-feature.md --no-phpstan

# Full check before commit
validate-docs.php docs/new-feature.md --execute
```

### CI/CD

```bash
# On every push: Lint only
validate-docs.php docs/

# On PR: Full validation
validate-docs.php docs/ --execute
```

### Maintenance

```bash
# Weekly comprehensive check
validate-docs.php docs/ --execute --verbose
```

## Resources

- [Getting Started](docs/getting-started.md)
- [Examples](docs/examples.md)
- [Integration Guide](INTEGRATION_GUIDE.md)
- [Best Practices](BEST_PRACTICES.md)
- [README](README.md)

## Cheat Sheet Summary

| Task | Command |
|------|---------|
| Basic lint | `validate-docs.php docs/` |
| Full validation | `validate-docs.php docs/ --execute` |
| JSON output | `validate-docs.php docs/ --json` |
| No PHPStan | `validate-docs.php docs/ --no-phpstan` |
| Verbose | `validate-docs.php docs/ --verbose` |
| Help | `validate-docs.php --help` |
| Skip block | `// @skip` |
| Test block | `// @test` |
| Expect output | `// @expect: value` |

---

**Need more details?** See the [full documentation](docs/README.md).
