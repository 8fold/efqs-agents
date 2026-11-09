---
applyTo: "**/*.php"
---

# Files MUST import class names

## Directive

- Import every dependency with a use declaration and reference it by its unqualified name; global (SPL) classes are not exempt (for example, `use DateTime;`).
- Do not write a fully qualified class name inline in a code body. Docblocks are exempt: a fully qualified name in a docblock may never be exercised by the file's code.

## Rationale

The use declarations at the top of a file declare everything the file depends on. Inline fully qualified names hide those dependencies in the body and are difficult to read.

## Examples

### PHP

```php
// Noncompliant
$rule = new \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

// Compliant
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;

$rule = new PHPStanRule();
```
