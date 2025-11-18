# Getting Started with MarkdownCodeValidator

This guide will walk you through installing and using MarkdownCodeValidator to validate PHP code examples in your Markdown documentation.

## Installation

### Via Composer (Recommended)

Install as a development dependency in your project:

```bash
composer require --dev yourusername/markdown-code-validator
```

### Global Installation

Install globally to use across multiple projects:

```bash
composer global require yourusername/markdown-code-validator
```

## Your First Validation

### 1. Create Sample Documentation

Create a file `docs/example.md`:

````markdown
# Calculator Example

## Basic Addition

```php
<?php
$result = 2 + 2;
echo $result;
// @test
// @expect: 4
```
````

### 2. Run the Validator

```bash
php vendor/bin/validate-docs.php docs/
```

You should see output like:

```
Documentation Validation Report
================================
Files: 1 | Total blocks: 1 | Failures: 0

✅ docs/example.md (0 failures)

🎉 All validations passed!
```

## Understanding Code Markers

### @skip - Skip Validation

Use when code requires external dependencies:

```php
<?php
// This needs database connection
$pdo = new PDO('mysql:host=localhost', 'user', 'pass');
// @skip
```

### @test - Execute Code

Mark blocks that should be executed:

```php
<?php
$value = 42;
echo $value;
// @test
// @expect: 42
```

### @expect: - Verify Output

Specify expected output:

```php
<?php
echo "Hello, World!";
// @test
// @expect: Hello, World!
```

## Validation Modes

### Lint Only (Default)

Checks syntax with `php -l`:

```bash
php vendor/bin/validate-docs.php docs/
```

### With Static Analysis

Uses PHPStan for type checking:

```bash
php vendor/bin/validate-docs.php docs/ --phpstan-level=max
```

### Full Validation

Executes code marked with `@test`:

```bash
php vendor/bin/validate-docs.php docs/ --execute
```

## Common Use Cases

### 1. API Documentation

Validate API usage examples:

````markdown
## User Authentication

```php
<?php
use App\Auth\Authenticator;

$auth = new Authenticator();
$result = $auth->authenticate('user@example.com', 'password');
echo $result ? 'Success' : 'Failed';
// @test
// @expect: Success
```
````

### 2. Library Usage

Ensure library examples work:

````markdown
## Date Formatting

```php
<?php
$date = new DateTime('2025-01-01');
echo $date->format('Y-m-d');
// @test
// @expect: 2025-01-01
```
````

### 3. Configuration Examples

Skip validation for config that needs setup:

````markdown
## Database Configuration

```php
<?php
return [
    'driver' => 'mysql',
    'host' => 'localhost',
    'database' => 'myapp',
];
// @skip - Configuration example only
```
````

## Integration with Development Workflow

### 1. Pre-commit Hook

Add to `.git/hooks/pre-commit`:

```bash
#!/bin/bash
php vendor/bin/validate-docs.php docs/
if [ $? -ne 0 ]; then
    echo "Documentation validation failed"
    exit 1
fi
```

### 2. Composer Script

Add to `composer.json`:

```json
{
    "scripts": {
        "validate-docs": "validate-docs.php docs/",
        "validate-docs-full": "validate-docs.php docs/ --execute"
    }
}
```

Run with:

```bash
composer validate-docs
```

### 3. CI/CD Pipeline

See [INTEGRATION_GUIDE.md](../INTEGRATION_GUIDE.md) for GitHub Actions, GitLab CI, and other platforms.

## Configuration

### PHPStan Configuration

Create `phpstan.neon`:

```neon
parameters:
    level: 6
    paths:
        - docs/temp
    ignoreErrors:
        - '#Call to undefined method#'
```

Use with:

```bash
php vendor/bin/validate-docs.php docs/ --phpstan-config=phpstan.neon
```

### Programmatic Usage

```php
<?php

use Documentation\MarkdownCodeValidator;

$validator = new MarkdownCodeValidator([
    'phpstan_enabled' => true,
    'phpstan_level' => 'max',
    'execute_code' => true,
    'verbose' => true,
]);

$results = $validator->validateFiles(['docs/']);

foreach ($results->getResults() as $result) {
    echo $result->getFilePath() . ": ";
    echo $result->isSuccess() ? "PASS" : "FAIL";
    echo "\n";
}
```

## Troubleshooting

### PHPStan Not Found

If PHPStan is not installed:

```bash
composer require --dev phpstan/phpstan
```

Or disable PHPStan:

```bash
php vendor/bin/validate-docs.php docs/ --no-phpstan
```

### Execution Errors

For debugging failed executions:

```bash
php vendor/bin/validate-docs.php docs/ --execute --verbose --preserve-temp
```

This shows detailed errors and preserves temporary files for inspection.

### False Positives

If a code block triggers false positives:

1. Add `// @skip` to skip validation
2. Adjust PHPStan level: `--phpstan-level=5`
3. Use custom PHPStan config to ignore specific errors

## Next Steps

- Read [Best Practices](../BEST_PRACTICES.md) for advanced usage
- See [Integration Guide](../INTEGRATION_GUIDE.md) for CI/CD setup
- Check [Quick Reference](../QUICK_REFERENCE.md) for command cheat sheet

## Examples

See [examples.md](examples.md) for comprehensive examples covering:
- Basic validation
- Laminas MVC patterns
- Mezzio framework usage
- Common edge cases
