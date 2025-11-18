# Integration Guide

This guide covers integrating MarkdownCodeValidator into your CI/CD pipelines and development workflows.

## Table of Contents

- [GitHub Actions](#github-actions)
- [GitLab CI](#gitlab-ci)
- [Bitbucket Pipelines](#bitbucket-pipelines)
- [Travis CI](#travis-ci)
- [Pre-commit Hooks](#pre-commit-hooks)
- [Composer Scripts](#composer-scripts)
- [Docker Integration](#docker-integration)

## GitHub Actions

### Basic Workflow

Create `.github/workflows/validate-docs.yml`:

```yaml
name: Validate Documentation

on:
  push:
    branches: [ main, develop ]
  pull_request:
    branches: [ main, develop ]

jobs:
  validate-docs:
    runs-on: ubuntu-latest

    steps:
      - uses: actions/checkout@v4

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'

      - name: Install dependencies
        run: composer install --prefer-dist

      - name: Validate documentation
        run: php vendor/bin/validate-docs.php docs/
```

### Matrix Testing

Test across multiple PHP versions:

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
      - uses: actions/checkout@v4

      - name: Setup PHP ${{ matrix.php-version }}
        uses: shivammathur/setup-php@v2
        with:
          php-version: ${{ matrix.php-version }}
          extensions: mbstring, json

      - name: Install dependencies
        run: composer install

      - name: Lint documentation
        run: php vendor/bin/validate-docs.php docs/

      - name: Full validation (PR only)
        if: github.event_name == 'pull_request'
        run: php vendor/bin/validate-docs.php docs/ --execute
```

### With Caching

Speed up workflows with caching:

```yaml
- name: Get Composer cache directory
  id: composer-cache
  run: echo "dir=$(composer config cache-files-dir)" >> $GITHUB_OUTPUT

- name: Cache dependencies
  uses: actions/cache@v3
  with:
    path: ${{ steps.composer-cache.outputs.dir }}
    key: ${{ runner.os }}-composer-${{ hashFiles('**/composer.lock') }}
    restore-keys: ${{ runner.os }}-composer-

- name: Install dependencies
  run: composer install --prefer-dist
```

### Generate Reports

Upload validation reports as artifacts:

```yaml
- name: Validate and generate report
  run: php vendor/bin/validate-docs.php docs/ --execute --json > report.json

- name: Upload report
  uses: actions/upload-artifact@v3
  if: always()
  with:
    name: validation-report
    path: report.json
```

## GitLab CI

### Basic Configuration

Create `.gitlab-ci.yml`:

```yaml
image: php:8.3

stages:
  - validate

before_script:
  - apt-get update -qq
  - apt-get install -y -qq git zip unzip
  - curl -sS https://getcomposer.org/installer | php
  - php composer.phar install

validate-docs:
  stage: validate
  script:
    - php vendor/bin/validate-docs.php docs/
  only:
    - branches
```

### With Execution and Caching

```yaml
image: php:8.3

cache:
  paths:
    - vendor/

stages:
  - lint
  - validate

before_script:
  - apt-get update -qq && apt-get install -y -qq git zip unzip
  - curl -sS https://getcomposer.org/installer | php
  - php composer.phar install --prefer-dist --no-progress

lint-docs:
  stage: lint
  script:
    - php vendor/bin/validate-docs.php docs/

validate-docs-full:
  stage: validate
  script:
    - php vendor/bin/validate-docs.php docs/ --execute
  only:
    - merge_requests
  artifacts:
    reports:
      junit: validation-report.json
    expire_in: 1 week
```

## Bitbucket Pipelines

Create `bitbucket-pipelines.yml`:

```yaml
image: php:8.3

pipelines:
  default:
    - step:
        name: Validate Documentation
        caches:
          - composer
        script:
          - apt-get update && apt-get install -y git zip unzip
          - curl -sS https://getcomposer.org/installer | php
          - php composer.phar install
          - php vendor/bin/validate-docs.php docs/

  pull-requests:
    '**':
      - step:
          name: Full Validation
          caches:
            - composer
          script:
            - apt-get update && apt-get install -y git zip unzip
            - curl -sS https://getcomposer.org/installer | php
            - php composer.phar install
            - php vendor/bin/validate-docs.php docs/ --execute

definitions:
  caches:
    composer: ~/.composer/cache
```

## Travis CI

Create `.travis.yml`:

```yaml
language: php

php:
  - 8.1
  - 8.2
  - 8.3

cache:
  directories:
    - $HOME/.composer/cache

before_install:
  - composer self-update

install:
  - composer install --prefer-dist

script:
  - php vendor/bin/validate-docs.php docs/

jobs:
  include:
    - stage: full-validation
      if: type = pull_request
      script:
        - php vendor/bin/validate-docs.php docs/ --execute
```

## Pre-commit Hooks

### Git Hooks

Create `.git/hooks/pre-commit`:

```bash
#!/bin/bash

echo "Validating documentation..."

php vendor/bin/validate-docs.php docs/

if [ $? -ne 0 ]; then
    echo "❌ Documentation validation failed"
    echo "Fix errors or use 'git commit --no-verify' to skip"
    exit 1
fi

echo "✅ Documentation validation passed"
exit 0
```

Make it executable:

```bash
chmod +x .git/hooks/pre-commit
```

### Using Husky (Node.js Projects)

Install husky:

```bash
npm install --save-dev husky
npx husky install
```

Add pre-commit hook:

```bash
npx husky add .git/hooks/pre-commit "php vendor/bin/validate-docs.php docs/"
```

### Using Pre-commit Framework

Create `.pre-commit-config.yaml`:

```yaml
repos:
  - repo: local
    hooks:
      - id: validate-docs
        name: Validate Documentation
        entry: php vendor/bin/validate-docs.php docs/
        language: system
        pass_filenames: false
```

## Composer Scripts

Add to `composer.json`:

```json
{
    "scripts": {
        "docs:lint": "validate-docs.php docs/",
        "docs:validate": "validate-docs.php docs/ --execute",
        "docs:json": "validate-docs.php docs/ --json",
        "ci": [
            "@docs:lint",
            "@phpstan",
            "@test"
        ]
    },
    "scripts-descriptions": {
        "docs:lint": "Lint documentation code blocks",
        "docs:validate": "Full validation with code execution",
        "docs:json": "Generate JSON validation report",
        "ci": "Run all CI checks"
    }
}
```

Usage:

```bash
composer docs:lint
composer docs:validate
composer ci
```

## Docker Integration

### Dockerfile

```dockerfile
FROM php:8.3-cli

# Install dependencies
RUN apt-get update && apt-get install -y \
    git \
    zip \
    unzip \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /app

# Copy composer files
COPY composer.json composer.lock ./

# Install dependencies
RUN composer install --no-dev --prefer-dist

# Copy application
COPY . .

# Run validation
CMD ["php", "vendor/bin/validate-docs.php", "docs/", "--execute"]
```

### Docker Compose

Create `docker-compose.yml`:

```yaml
version: '3.8'

services:
  validator:
    build: .
    volumes:
      - ./docs:/app/docs
    command: php vendor/bin/validate-docs.php docs/
```

Run:

```bash
docker-compose run validator
```

### CI with Docker

```yaml
# GitHub Actions with Docker
validate-docs:
  runs-on: ubuntu-latest
  container:
    image: php:8.3-cli

  steps:
    - uses: actions/checkout@v4

    - name: Install Composer
      run: |
        curl -sS https://getcomposer.org/installer | php
        mv composer.phar /usr/local/bin/composer

    - name: Install dependencies
      run: composer install

    - name: Validate docs
      run: php vendor/bin/validate-docs.php docs/
```

## Advanced Configurations

### Separate Lint and Execute

```yaml
# GitHub Actions
jobs:
  lint:
    name: Lint Documentation
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
      - run: composer install
      - run: php vendor/bin/validate-docs.php docs/

  execute:
    name: Execute Examples
    runs-on: ubuntu-latest
    if: github.event_name == 'pull_request'
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
      - run: composer install
      - run: php vendor/bin/validate-docs.php docs/ --execute
```

### Conditional Execution

Only validate changed docs:

```bash
#!/bin/bash
# pre-commit hook

# Get changed markdown files
CHANGED_DOCS=$(git diff --cached --name-only --diff-filter=ACM | grep '\.md$')

if [ -z "$CHANGED_DOCS" ]; then
    echo "No documentation changes"
    exit 0
fi

# Validate only changed files
php vendor/bin/validate-docs.php $CHANGED_DOCS

if [ $? -ne 0 ]; then
    echo "❌ Documentation validation failed"
    exit 1
fi
```

### Custom PHPStan Config for CI

Create `phpstan-ci.neon`:

```neon
includes:
    - phpstan.neon

parameters:
    level: 8
    reportUnmatchedIgnoredErrors: false
```

Use in CI:

```bash
php vendor/bin/validate-docs.php docs/ --phpstan-config=phpstan-ci.neon
```

## Monitoring and Reporting

### Parse JSON in CI

```bash
#!/bin/bash

# Generate JSON report
php vendor/bin/validate-docs.php docs/ --json > report.json

# Parse results
FAILURES=$(jq '.summary.total_failures' report.json)

if [ "$FAILURES" -gt 0 ]; then
    echo "❌ $FAILURES validation failures"
    jq '.files[] | select(.success == false)' report.json
    exit 1
fi

echo "✅ All validations passed"
```

### Slack Notifications

```yaml
# GitHub Actions
- name: Validate docs
  id: validate
  run: php vendor/bin/validate-docs.php docs/ --json > report.json
  continue-on-error: true

- name: Send Slack notification
  if: failure()
  uses: slackapi/slack-github-action@v1
  with:
    payload: |
      {
        "text": "Documentation validation failed on ${{ github.repository }}"
      }
  env:
    SLACK_WEBHOOK_URL: ${{ secrets.SLACK_WEBHOOK_URL }}
```

## Best Practices

1. **Run lint on every push** - Catch syntax errors early
2. **Full validation on PR** - Execute examples before merging
3. **Cache dependencies** - Speed up CI runs
4. **Matrix testing** - Test across PHP versions
5. **Generate reports** - Keep validation artifacts
6. **Fail fast** - Stop on first error in pre-commit hooks
7. **Use --verbose in CI** - Better debugging information

## Troubleshooting

### CI Timeout

If validation takes too long:

```bash
# Disable PHPStan in basic lint
php vendor/bin/validate-docs.php docs/ --no-phpstan

# Run full validation separately
php vendor/bin/validate-docs.php docs/ --execute --phpstan-level=6
```

### Memory Issues

Increase PHP memory limit:

```bash
php -d memory_limit=512M vendor/bin/validate-docs.php docs/
```

### Permission Issues

Ensure temp directory is writable:

```yaml
- name: Setup temp directory
  run: |
    mkdir -p /tmp/php-validate
    chmod 777 /tmp/php-validate
```

## Next Steps

- [Best Practices](BEST_PRACTICES.md) - Optimize validation patterns
- [Quick Reference](QUICK_REFERENCE.md) - Command cheat sheet
- [Examples](docs/examples.md) - Sample code patterns
