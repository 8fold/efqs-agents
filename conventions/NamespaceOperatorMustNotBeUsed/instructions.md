---
applyTo: "**/*.php"
---

# Namespace operator MUST NOT be used

## Directive

- Never write the namespace operator (`namespace\…`) in a name reference; this applies to every name kind: class, function, and constant.
- Import the name instead: `use` for classes, `use function` for functions, `use const` for constants. Use `as` to alias when the imported name would collide.
- An operator-anchored class name also lacks a use declaration; that missing import is a distinct defect governed elsewhere, and both may be reported for the same reference — fixing one does not fix the other.

## Rationale

For classes the operator is a style harm: `namespace\Transport\Send` and an imported `Send` resolve identically, but the inline form hides the dependency from the use declarations at the top of the file. For functions and constants the harm is semantic: the operator pins resolution to the current namespace and disables PHP's fallback to the global namespace, so `namespace\strlen()` is a fatal error and a local definition silently shadows a global one. Every legitimate use has an import rewrite.

## Examples

### PHP

```php
namespace Eightfold\App\Http;

// Noncompliant
$response = namespace\Transport\Send::json($payload);

// Compliant
use Eightfold\App\Http\Transport\Send;

$response = Send::json($payload);
```
