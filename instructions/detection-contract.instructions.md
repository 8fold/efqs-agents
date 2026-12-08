---
applyTo: "**/*.php"
---
# Detection Contract

Detection is the analyzers' job; hand-interpretation is not. Do not audit code against conventions by searching and reasoning preemptively — interpretive passes cost more than the check chain and catch less.

## Rules

1. **Writing new code (re-engineering + tests):** Write naturally, then run the project's check chain (PHPStan, PHPCS, PHPUnit) and fix what fires.
2. **Adopting a convention (refactoring existing code):** The natural code already exists — run the check chain and fix what fires; do not pre-interpret the convention's scope by hand.
3. **Convention instructions are context, not checklists:** Read them to understand a violation the analyzers reported, not to pre-audit code that has not fired.
