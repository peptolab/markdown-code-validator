# Best Practices

This guide covers recommended patterns and practices for using MarkdownCodeValidator effectively in your documentation workflow.

## Table of Contents

- [Writing Documentation](#writing-documentation)
- [Using Markers](#using-markers)
- [Laminas MVC Patterns](#laminas-mvc-patterns)
- [Mezzio Patterns](#mezzio-patterns)
- [PHPStan Configuration](#phpstan-configuration)
- [Testing Strategies](#testing-strategies)
- [Common Pitfalls](#common-pitfalls)
- [Performance Optimization](#performance-optimization)

## Writing Documentation

### Keep Examples Minimal

**Good**: Focused, single-purpose example

```php
<?php
$calculator = new Calculator();
echo $calculator->add(2, 3);
// @test
// @expect: 5
```

**Bad**: Too much unrelated code

```php
<?php
// Initializing logger
$logger = new Logger();
$logger->info('Starting calculation');

// Creating calculator
$calculator = new Calculator();
$calculator->setLogger($logger);
$result = $calculator->add(2, 3);

// Logging result
$logger->info('Result: ' . $result);
echo $result;
// @test
// @expect: 5
```

### Make Examples Self-Contained

**Good**: All dependencies defined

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

**Bad**: Missing dependencies

```php
<?php
// Where does User come from?
$user = new User('John');
echo $user->name;
// @test
// @expect: John
```

### Use Realistic Examples

**Good**: Real-world usage

```php
<?php
use Laminas\Validator\EmailAddress;

$validator = new EmailAddress();
$result = $validator->isValid('user@example.com');
echo $result ? 'valid' : 'invalid';
// @test
// @expect: valid
```

**Bad**: Contrived example

```php
<?php
$x = new X();
$y = $x->doThing();
echo $y;
```

## Using Markers

### When to Use @skip

Use `@skip` for:

1. **External Dependencies**

```php
<?php
// Requires database connection
$pdo = new PDO('mysql:host=localhost', 'user', 'pass');
// @skip
```

2. **Configuration Examples**

```php
<?php
return [
    'db' => [
        'driver' => 'pdo_mysql',
        'host' => 'localhost',
    ],
];
// @skip - Configuration example only
```

3. **Incomplete Code Snippets**

```php
<?php
// ... previous code ...
$result = $service->process($data);
// ... more code ...
// @skip - Partial example
```

### When to Use @test

Use `@test` for:

1. **Critical Examples**

```php
<?php
// Core functionality that must work
$router = new Router();
$router->addRoute('/home', 'HomeController');
echo $router->match('/home');
// @test
// @expect: HomeController
```

2. **Examples with Verifiable Output**

```php
<?php
$date = new DateTime('2025-01-01');
echo $date->format('Y-m-d');
// @test
// @expect: 2025-01-01
```

3. **Common Use Cases**

```php
<?php
$validator = new EmailAddress();
echo $validator->isValid('test@example.com') ? 'valid' : 'invalid';
// @test
// @expect: valid
```

### When to Use @expect

Use `@expect:` when:

1. **Output is Predictable**

```php
<?php
echo json_encode(['status' => 'ok']);
// @test
// @expect: {"status":"ok"}
```

2. **Testing Calculations**

```php
<?php
echo array_sum([1, 2, 3, 4, 5]);
// @test
// @expect: 15
```

**Don't use** when:

- Output includes timestamps
- Output is non-deterministic
- Output includes system-specific paths

## Laminas MVC Patterns

### Controllers

**Pattern**: Skip full controller examples, test specific methods

```php
<?php
namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class IndexController extends AbstractActionController
{
    public function indexAction(): ViewModel
    {
        return new ViewModel(['message' => 'Welcome']);
    }
}
// @skip - Requires MVC setup
```

For testable parts:

```php
<?php
// Testing view model creation
use Laminas\View\Model\ViewModel;

$view = new ViewModel(['title' => 'Home']);
echo $view->getVariable('title');
// @test
// @expect: Home
```

### Service Factories

**Pattern**: Skip factory, test service logic

```php
<?php
// Factory definition
use Psr\Container\ContainerInterface;

class UserServiceFactory
{
    public function __invoke(ContainerInterface $container): UserService
    {
        return new UserService($container->get('db'));
    }
}
// @skip - Requires container
```

```php
<?php
// Testable service logic
class UserService
{
    public function formatUsername(string $email): string
    {
        return explode('@', $email)[0];
    }
}

$service = new UserService();
echo $service->formatUsername('john@example.com');
// @test
// @expect: john
```

### Form Validation

**Pattern**: Test validation logic separately

```php
<?php
use Laminas\Validator\StringLength;

$validator = new StringLength(['min' => 3, 'max' => 10]);
$result = $validator->isValid('hello');
echo $result ? 'valid' : 'invalid';
// @test
// @expect: valid
```

### Event Manager

**Pattern**: Show complete event flow

```php
<?php
use Laminas\EventManager\EventManager;
use Laminas\EventManager\Event;

$events = new EventManager();
$events->attach('render', function (Event $e) {
    echo 'Event triggered';
});
$events->trigger('render');
// @test
// @expect: Event triggered
```

## Mezzio Patterns

### Middleware Handlers

**Pattern**: Skip handler class, test core logic

```php
<?php
namespace App\Handler;

use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Laminas\Diactoros\Response\JsonResponse;

class ApiHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return new JsonResponse(['status' => 'ok']);
    }
}
// @skip - Requires PSR-15 setup
```

Test response creation:

```php
<?php
use Laminas\Diactoros\Response\JsonResponse;

$response = new JsonResponse(['status' => 'success']);
echo $response->getStatusCode();
// @test
// @expect: 200
```

### Request Handling

**Pattern**: Test request attribute extraction

```php
<?php
use Laminas\Diactoros\ServerRequest;

$request = new ServerRequest(
    [],
    [],
    'http://example.com/users/123',
    'GET'
);

$request = $request->withAttribute('id', '123');
echo $request->getAttribute('id');
// @test
// @expect: 123
```

### Dependency Injection

**Pattern**: Show factory pattern, skip container

```php
<?php
class LoggerFactory
{
    public static function create(string $name): Logger
    {
        return new Logger($name);
    }
}

class Logger
{
    public function __construct(private string $name) {}

    public function getName(): string
    {
        return $this->name;
    }
}

$logger = LoggerFactory::create('app');
echo $logger->getName();
// @test
// @expect: app
```

## PHPStan Configuration

### Project-Wide Config

For your main project (`phpstan.neon`):

```neon
parameters:
    level: max
    paths:
        - src
    excludePaths:
        - vendor
```

### Documentation-Specific Config

For validation (`phpstan-docs.neon`):

```neon
parameters:
    level: 6  # More lenient for examples
    paths:
        - /tmp  # Temp files from validator

    # Ignore common doc patterns
    ignoreErrors:
        - '#Unsafe usage of new static#'
        - '#has no return type#'
```

Use with:

```bash
php vendor/bin/validate-docs.php docs/ --phpstan-config=phpstan-docs.neon
```

### Suppressing False Positives

**In code blocks**:

```php
<?php
// Example showing dynamic behavior
$class = 'DateTime';
$obj = new $class(); // @phpstan-ignore-line
echo get_class($obj);
// @test
// @expect: DateTime
```

**In config**:

```neon
parameters:
    ignoreErrors:
        - '#Dynamic class instantiation#'
```

## Testing Strategies

### Layered Approach

1. **Always Lint**: Run on every commit

```bash
php vendor/bin/validate-docs.php docs/
```

2. **Execute on PR**: Full validation before merge

```bash
php vendor/bin/validate-docs.php docs/ --execute
```

3. **Periodic Full Check**: Weekly comprehensive validation

```bash
php vendor/bin/validate-docs.php docs/ --execute --phpstan-level=max
```

### Test Coverage Strategy

Mark these for execution (`@test`):

- ✅ Core API examples
- ✅ Common use cases
- ✅ Examples in Getting Started guides
- ✅ Code with expected outputs

Skip these:

- ❌ Configuration files
- ❌ Partial code snippets
- ❌ Examples requiring external services
- ❌ Framework boilerplate

### Progressive Enhancement

Start simple, add validation gradually:

1. **Phase 1**: Syntax linting only

```php
<?php
$result = someFunction();
```

2. **Phase 2**: Add execution

```php
<?php
function someFunction(): int
{
    return 42;
}
$result = someFunction();
echo $result;
// @test
// @expect: 42
```

3. **Phase 3**: Add type hints for PHPStan

```php
<?php
declare(strict_types=1);

function someFunction(): int
{
    return 42;
}

$result = someFunction();
echo $result;
// @test
// @expect: 42
```

## Common Pitfalls

### 1. Missing <?php Tag

**Wrong**:

````markdown
```php
echo "Hello";
```
````

**Right**:

````markdown
```php
<?php
echo "Hello";
```
````

### 2. External Dependencies Not Skipped

**Wrong**:

```php
<?php
$db = new PDO(/* ... */);
$stmt = $db->query('SELECT * FROM users');
// Will fail without @skip
```

**Right**:

```php
<?php
$db = new PDO(/* ... */);
$stmt = $db->query('SELECT * FROM users');
// @skip - Requires database
```

### 3. Non-Deterministic Output

**Wrong**:

```php
<?php
echo time();
// @test
// @expect: 1234567890  // Will fail!
```

**Right**:

```php
<?php
$timestamp = 1234567890;
echo date('Y-m-d', $timestamp);
// @test
// @expect: 2009-02-13
```

### 4. Incomplete Examples

**Wrong**:

```php
<?php
// ... earlier code ...
$result = $calculator->compute();
echo $result;
// @test - Will fail, $calculator undefined
```

**Right**:

```php
<?php
class Calculator
{
    public function compute(): int { return 42; }
}

$calculator = new Calculator();
$result = $calculator->compute();
echo $result;
// @test
// @expect: 42
```

### 5. Whitespace in @expect

**Wrong**:

```php
<?php
echo "Hello";
// @expect:Hello  // No space after colon
```

**Right**:

```php
<?php
echo "Hello";
// @expect: Hello  // Space after colon
```

## Performance Optimization

### 1. Skip Heavy Static Analysis

For quick feedback:

```bash
php vendor/bin/validate-docs.php docs/ --no-phpstan
```

### 2. Validate Only Changed Files

```bash
#!/bin/bash
CHANGED=$(git diff --name-only HEAD~1..HEAD | grep '\.md$')
if [ -n "$CHANGED" ]; then
    php vendor/bin/validate-docs.php $CHANGED
fi
```

### 3. Parallel Validation

Split docs into chunks:

```bash
# Terminal 1
php vendor/bin/validate-docs.php docs/guide/

# Terminal 2
php vendor/bin/validate-docs.php docs/api/
```

### 4. Cache PHPStan Results

Use PHPStan result cache:

```neon
parameters:
    tmpDir: var/phpstan
```

## Documentation Workflow

### 1. Writing Phase

```bash
# Quick syntax check while writing
php vendor/bin/validate-docs.php docs/new-feature.md --no-phpstan
```

### 2. Review Phase

```bash
# Full validation before committing
php vendor/bin/validate-docs.php docs/new-feature.md --execute
```

### 3. Maintenance Phase

```bash
# Regular checks for entire docs
php vendor/bin/validate-docs.php docs/ --execute --verbose
```

## Summary

### Do's

- ✅ Keep examples minimal and focused
- ✅ Make code self-contained
- ✅ Use `@skip` for external dependencies
- ✅ Use `@test` for critical examples
- ✅ Verify outputs with `@expect:`
- ✅ Run linting on every commit
- ✅ Full validation on PR
- ✅ Use appropriate PHPStan levels

### Don'ts

- ❌ Don't include large code blocks
- ❌ Don't test non-deterministic output
- ❌ Don't forget `<?php` tags
- ❌ Don't skip critical examples
- ❌ Don't use `@test` without `@expect:`
- ❌ Don't over-engineer examples
- ❌ Don't ignore validation failures

## Next Steps

- [Integration Guide](INTEGRATION_GUIDE.md) - CI/CD setup
- [Quick Reference](QUICK_REFERENCE.md) - Command cheat sheet
- [Examples](docs/examples.md) - Comprehensive examples
