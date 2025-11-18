# Documentation

Welcome to the MarkdownCodeValidator documentation!

## Getting Started

New to MarkdownCodeValidator? Start here:

- [Getting Started Guide](getting-started.md) - Installation, first validation, and basic usage
- [Examples](examples.md) - Comprehensive examples for various use cases

## Guides

### Usage Guides

- [Integration Guide](../INTEGRATION_GUIDE.md) - CI/CD integration, GitHub Actions, GitLab CI
- [Best Practices](../BEST_PRACTICES.md) - Recommended patterns for Laminas, Mezzio, and general use
- [Quick Reference](../QUICK_REFERENCE.md) - Command cheat sheet and quick lookup

### Framework-Specific

This tool was designed for Laminas and Mezzio documentation, but works with any PHP project.

#### Laminas MVC

Examples of validating Laminas MVC documentation:

- Controllers and actions
- Service managers and factories
- Forms and input filters
- Event managers
- Module configuration

See [examples.md](examples.md#laminas-mvc-examples) for detailed examples.

#### Mezzio

Examples of validating Mezzio documentation:

- Middleware handlers
- Request/response handling
- Dependency injection containers
- Pipeline configuration
- PSR-7/PSR-15 patterns

See [examples.md](examples.md#mezzio-framework-examples) for detailed examples.

## Features

### Validation Pipeline

1. **Markdown Parsing** - Robust parsing with `league/commonmark`
2. **Code Extraction** - Extracts PHP code blocks from fenced code
3. **Syntax Linting** - `php -l` checks for parse errors
4. **Static Analysis** - PHPStan type checking (optional)
5. **Code Execution** - Runs code marked with `@test` (optional)
6. **Output Verification** - Compares output with `@expect:` marker

### Code Markers

Control validation with inline markers:

```php
// @skip - Skip this code block
// @test - Execute this block (requires --execute)
// @expect: OUTPUT - Verify output matches
```

### CLI Options

```bash
# Basic linting
validate-docs.php docs/

# Full validation with execution
validate-docs.php docs/ --execute

# Custom PHPStan level
validate-docs.php docs/ --phpstan-level=6

# JSON output for CI
validate-docs.php docs/ --json

# Verbose debugging
validate-docs.php docs/ --verbose
```

## Common Workflows

### Documentation Development

```bash
# Check syntax while writing
validate-docs.php docs/new-feature.md

# Validate with execution
validate-docs.php docs/new-feature.md --execute
```

### Pre-Commit Validation

```bash
# Add to git hooks
validate-docs.php docs/
```

### CI/CD Integration

```yaml
# GitHub Actions
- name: Validate documentation
  run: php vendor/bin/validate-docs.php docs/ --execute
```

## Troubleshooting

### Common Issues

**PHPStan not found**
```bash
composer require --dev phpstan/phpstan
# Or disable: --no-phpstan
```

**Execution failures**
```bash
# Debug with:
validate-docs.php docs/ --execute --verbose --preserve-temp
```

**Too strict validation**
```bash
# Lower PHPStan level:
validate-docs.php docs/ --phpstan-level=5

# Or skip specific blocks:
// @skip
```

## Architecture

### Core Components

- **MarkdownCodeValidator** - Main validation engine
- **CodeBlockResult** - Result for individual code block
- **ValidationResult** - Result for single file
- **ValidationResultCollection** - Aggregated results

### Workflow

```
Markdown File(s)
    ↓
Parse with league/commonmark
    ↓
Extract PHP code blocks
    ↓
For each block:
    - Check @skip marker
    - Lint with php -l
    - Analyze with PHPStan
    - Execute if @test present
    - Verify @expect: output
    ↓
Generate Report
```

## Use Cases

### Framework Documentation

- **Laminas MVC** - Controllers, services, modules
- **Mezzio** - Middleware, handlers, pipelines
- **Laminas Components** - Individual library docs

### API Documentation

- REST API examples
- SDK usage examples
- Integration guides

### Tutorial Content

- Blog posts with code
- Step-by-step guides
- README examples

## Best Practices

1. **Mark setup code** - Use `@skip` for code requiring external dependencies
2. **Test critical examples** - Use `@test` for important use cases
3. **Verify outputs** - Use `@expect:` to ensure correct results
4. **Run in CI** - Catch breaking changes early
5. **Keep examples minimal** - Focus on one concept per example

## Contributing

Found a bug or want to contribute? See the main [README](../README.md#contributing) for guidelines.

## Resources

- [Main README](../README.md) - Project overview
- [Getting Started](getting-started.md) - Installation and first steps
- [Examples](examples.md) - Comprehensive code examples
- [Integration Guide](../INTEGRATION_GUIDE.md) - CI/CD setup
- [Best Practices](../BEST_PRACTICES.md) - Advanced usage
- [Quick Reference](../QUICK_REFERENCE.md) - Command cheat sheet

## Support

- **GitHub Issues** - Report bugs or request features
- **Discussions** - Ask questions and share ideas
- **Documentation** - Check these guides first

---

Happy documenting! 📚
