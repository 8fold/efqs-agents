---
applyTo: "**/*.php"
---

# Files MUST import class names

## Directive

- Import every class reference with a use declaration and reference it by its unqualified name, including classes declared in the file's own namespace; global (SPL) classes are not exempt (for example, `use DateTime;`).
- Qualified and fully qualified class names belong only in use declarations. Code bodies must reference imported, unqualified names. Docblocks are exempt: a qualified name in a docblock may never be exercised by the file's code.

## Rationale

The use declarations at the top of a file are the complete dependency list. Inline qualified names and implicit same-namespace references hide dependencies in the body and are difficult to read.

## Examples

### PHP

```php
// Noncompliant
$rule = new \Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule();

// Compliant
use Eightfold\EfqsRules\LogicalOperandsMustBeInParentheses\PHPStanRule;

$rule = new PHPStanRule();
```
