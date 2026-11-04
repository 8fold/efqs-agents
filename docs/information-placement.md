# Information placement

Choose the home by purpose, using this order as a default from more volatile to less volatile information:

1. **Readable operational implementation and executable configuration** that performs a system or operator goal. Names, boundaries, imports, structures, and attributes make local reasoning and navigation straightforward. This implementation defines what the system currently does; it does not by itself establish that the behavior is correct.
2. **Colocated operational explanation** for a decision, constraint, or step that the implementation cannot express: concise comments, inline notes, or sample data near the material they explain. Keep samples and references in nearby files when embedding them would make the primary implementation harder to understand.
3. **Readable executable verification**: automated tests, assertions, and checks that exercise behavior or enforce a contract. They are executable specifications and evidence of intended behavior, but they can be stale or inaccurate; a failure calls for checking both the requirement and observed behavior rather than automatically treating the check as authoritative.
4. **Colocated verification explanation and setup** for the rationale, boundary cases, or fixtures that verification logic cannot express clearly. Keep setup data near its owning checks, using a separate fixture file when inlining it would obscure either the check or the data.
5. **Standalone prose** for information that cannot reasonably live in earlier homes: shared philosophy, core definitions, timeless guidance, and procedures spanning multiple systems or audiences. Choose the primary document and link to it where another audience needs to find it.

Use one maintained home for each fact or procedure: put it in the first suitable home and link to it rather than paraphrasing it elsewhere. A home is suitable when it can explain the information without obscuring its purpose: component-specific setup belongs with that component, while shared philosophy, definitions, and cross-system procedures belong in prose. Discoverability and different audience needs justify links, not duplicate copies.

Update information when its meaning or contract changes, not to mirror incidental implementation details. Cross-layer edits during a pure refactoring indicate coupling or duplication; a behavior change can legitimately require updates to verification and operational procedures. Volatility is a heuristic, not an absolute ranking. These placements are defaults: explain why an earlier home is unsuitable when making an exception, and propose a better placement rather than silently moving established information.

Manual verification protocols remain a specific exception: human-executed procedures for behavior that automated checks cannot yet reach live in dedicated, documented locations. They are tracked, reviewed, kept current, and removed once automated verification can cover the behavior.
