---
applyTo: "**/*.php"
---

# Files MUST import class names

## Directive

- Import every dependency with a use declaration and reference it by its unqualified name; global (SPL) classes are not exempt (for example, `use DateTime;`).
- Qualified and fully qualified class names belong only in use declarations. Code bodies must reference imported, unqualified names. Docblocks are exempt: a qualified name in a docblock may never be exercised by the file's code.
- A name anchored to the current namespace by the namespace operator (`namespace\…`) is an undeclared dependency like any other qualified name. Forbidding the operator itself is a distinct defect governed elsewhere; both may be reported for the same reference, and each is fixed independently.

## Rationale

The use declarations at the top of a file declare everything the file depends on. Inline qualified names hide those dependencies in the body and are difficult to read.

## Examples

### PHP

```php
// Noncompliant
$rule = new \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

// Compliant
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;

$rule = new PHPStanRule();
```
