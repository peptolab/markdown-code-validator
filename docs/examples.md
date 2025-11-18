# MarkdownCodeValidator Examples

This document provides comprehensive examples of using MarkdownCodeValidator with various code patterns.

## Basic Examples

### Simple Syntax Validation

This code block will be linted for syntax errors:

```php
<?php
function add(int $a, int $b): int
{
    return $a + $b;
}

$result = add(5, 10);
echo $result;
```

### Execution with Output Verification

```php
<?php
$numbers = [1, 2, 3, 4, 5];
$sum = array_sum($numbers);
echo $sum;
// @test
// @expect: 15
```

### Skipping External Dependencies

```php
<?php
// This requires a database connection
$pdo = new PDO('mysql:host=localhost;dbname=test', 'user', 'password');
$stmt = $pdo->prepare('SELECT * FROM users');
// @skip
```

## Laminas MVC Examples

### Controller Action

```php
<?php
namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;

class IndexController extends AbstractActionController
{
    public function indexAction()
    {
        return new ViewModel([
            'message' => 'Welcome to Laminas MVC'
        ]);
    }
}
// @skip - Requires Laminas framework
```

### Service Factory

```php
<?php
namespace Application\Service;

use Psr\Container\ContainerInterface;

class UserServiceFactory
{
    public function __invoke(ContainerInterface $container): UserService
    {
        $db = $container->get('db');
        return new UserService($db);
    }
}
// @skip - Requires container setup
```

### Form Example

```php
<?php
use Laminas\Form\Form;
use Laminas\Form\Element;

$form = new Form('user-form');
$form->add([
    'name' => 'username',
    'type' => Element\Text::class,
    'options' => [
        'label' => 'Username',
    ],
]);

echo $form->get('username')->getLabel();
// @test
// @expect: Username
```

## Mezzio Framework Examples

### Middleware Handler

```php
<?php
namespace App\Handler;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Laminas\Diactoros\Response\JsonResponse;

class PingHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return new JsonResponse(['status' => 'ok']);
    }
}
// @skip - Requires Mezzio setup
```

### Configuration Example

```php
<?php
return [
    'dependencies' => [
        'invokables' => [
            'App\Service\Logger' => 'App\Service\Logger',
        ],
    ],
];
// @skip - Configuration file
```

## Type Hints and Return Types

### Strict Types

```php
<?php
declare(strict_types=1);

function multiply(int $a, int $b): int
{
    return $a * $b;
}

$result = multiply(6, 7);
echo $result;
// @test
// @expect: 42
```

### Nullable Types

```php
<?php
function greet(?string $name): string
{
    return $name !== null ? "Hello, {$name}!" : "Hello, Guest!";
}

echo greet(null);
// @test
// @expect: Hello, Guest!
```

### Union Types (PHP 8.0+)

```php
<?php
function processValue(int|string $value): string
{
    return is_int($value) ? "Number: {$value}" : "String: {$value}";
}

echo processValue(42);
// @test
// @expect: Number: 42
```

## Array Operations

### Array Mapping

```php
<?php
$numbers = [1, 2, 3, 4, 5];
$squared = array_map(fn($n) => $n * $n, $numbers);
echo implode(', ', $squared);
// @test
// @expect: 1, 4, 9, 16, 25
```

### Array Filtering

```php
<?php
$numbers = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];
$evens = array_filter($numbers, fn($n) => $n % 2 === 0);
echo implode(', ', $evens);
// @test
// @expect: 2, 4, 6, 8, 10
```

## Object-Oriented Programming

### Class Definition

```php
<?php
class Calculator
{
    private int $result = 0;

    public function add(int $value): self
    {
        $this->result += $value;
        return $this;
    }

    public function multiply(int $value): self
    {
        $this->result *= $value;
        return $this;
    }

    public function getResult(): int
    {
        return $this->result;
    }
}

$calc = new Calculator();
echo $calc->add(5)->multiply(3)->getResult();
// @test
// @expect: 15
```

### Interface Implementation

```php
<?php
interface LoggerInterface
{
    public function log(string $message): void;
}

class ConsoleLogger implements LoggerInterface
{
    public function log(string $message): void
    {
        echo $message;
    }
}

$logger = new ConsoleLogger();
$logger->log('Test message');
// @test
// @expect: Test message
```

## Error Handling

### Try-Catch Example

```php
<?php
function divide(int $a, int $b): float
{
    if ($b === 0) {
        throw new InvalidArgumentException('Division by zero');
    }
    return $a / $b;
}

try {
    echo divide(10, 2);
} catch (InvalidArgumentException $e) {
    echo 'Error: ' . $e->getMessage();
}
// @test
// @expect: 5
```

### Custom Exception

```php
<?php
class ValidationException extends Exception {}

function validateAge(int $age): void
{
    if ($age < 0) {
        throw new ValidationException('Age cannot be negative');
    }
}

try {
    validateAge(25);
    echo 'Valid';
} catch (ValidationException $e) {
    echo 'Invalid';
}
// @test
// @expect: Valid
```

## String Manipulation

### String Formatting

```php
<?php
$name = 'John';
$age = 30;
echo sprintf('Name: %s, Age: %d', $name, $age);
// @test
// @expect: Name: John, Age: 30
```

### String Replacement

```php
<?php
$text = 'Hello, {name}!';
$result = str_replace('{name}', 'World', $text);
echo $result;
// @test
// @expect: Hello, World!
```

## Date and Time

### DateTime Operations

```php
<?php
$date = new DateTime('2025-01-01 12:00:00');
echo $date->format('Y-m-d');
// @test
// @expect: 2025-01-01
```

### Date Arithmetic

```php
<?php
$date = new DateTime('2025-01-01');
$date->modify('+7 days');
echo $date->format('Y-m-d');
// @test
// @expect: 2025-01-08
```

## JSON Operations

### JSON Encoding

```php
<?php
$data = [
    'name' => 'John',
    'age' => 30,
    'active' => true
];
echo json_encode($data);
// @test
// @expect: {"name":"John","age":30,"active":true}
```

### JSON Decoding

```php
<?php
$json = '{"status":"success","code":200}';
$data = json_decode($json, true);
echo $data['status'];
// @test
// @expect: success
```

## Advanced Patterns

### Dependency Injection

```php
<?php
class Database
{
    public function query(string $sql): array
    {
        return ['id' => 1, 'name' => 'Test'];
    }
}

class UserRepository
{
    public function __construct(private Database $db) {}

    public function find(int $id): array
    {
        return $this->db->query("SELECT * FROM users WHERE id = {$id}");
    }
}

$db = new Database();
$repo = new UserRepository($db);
$user = $repo->find(1);
echo $user['name'];
// @test
// @expect: Test
```

### Factory Pattern

```php
<?php
interface ShapeInterface
{
    public function getArea(): float;
}

class Circle implements ShapeInterface
{
    public function __construct(private float $radius) {}

    public function getArea(): float
    {
        return pi() * $this->radius ** 2;
    }
}

class ShapeFactory
{
    public static function createCircle(float $radius): ShapeInterface
    {
        return new Circle($radius);
    }
}

$circle = ShapeFactory::createCircle(5);
echo round($circle->getArea(), 2);
// @test
// @expect: 78.54
```

## Edge Cases

### Empty Output

```php
<?php
// Code that produces no output
$value = 42;
// @test
// @expect:
```

### Multiline Output

```php
<?php
echo "Line 1\nLine 2\nLine 3";
// @test
// @expect: Line 1
Line 2
Line 3
```

### Syntax Error Example (Should Fail)

This example demonstrates a syntax error that will be caught:

```php
<?php
// Missing semicolon
$value = 42
echo $value;
```

## Framework-Specific Examples

### Laminas EventManager

```php
<?php
use Laminas\EventManager\EventManager;
use Laminas\EventManager\Event;

$events = new EventManager();

$events->attach('test.event', function (Event $e) {
    echo 'Event triggered!';
});

$events->trigger('test.event');
// @test
// @expect: Event triggered!
```

### PSR-7 Request/Response

```php
<?php
use Laminas\Diactoros\ServerRequest;
use Laminas\Diactoros\Response\JsonResponse;

$request = new ServerRequest(
    serverParams: [],
    uploadedFiles: [],
    uri: 'http://example.com/api',
    method: 'GET'
);

$response = new JsonResponse(['message' => 'Hello']);
echo $response->getStatusCode();
// @test
// @expect: 200
```

## Testing Best Practices

### Minimal Examples

Keep examples focused and minimal:

```php
<?php
// Good: Focused example
$sum = array_sum([1, 2, 3]);
echo $sum;
// @test
// @expect: 6
```

### Self-Contained Code

Ensure code is self-contained:

```php
<?php
// All dependencies defined
class Point
{
    public function __construct(
        public int $x,
        public int $y
    ) {}
}

$point = new Point(3, 4);
echo $point->x + $point->y;
// @test
// @expect: 7
```

## Summary

These examples demonstrate:
- ✅ Basic validation patterns
- ✅ Framework-specific usage (Laminas, Mezzio)
- ✅ Modern PHP features (PHP 8+)
- ✅ Common programming patterns
- ✅ Proper use of markers (@skip, @test, @expect)
- ✅ Edge cases and error handling

For more information, see:
- [Getting Started Guide](getting-started.md)
- [Best Practices](../BEST_PRACTICES.md)
- [Quick Reference](../QUICK_REFERENCE.md)
