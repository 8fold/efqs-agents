---
applyTo: "**/*"
---
# Knowledge Graph Navigation & Maintenance

These rules apply only when the repository maintains a knowledge graph at `graphify-out/` (graphify). When `graphify-out/graph.json` is absent, no rule in this file applies and no graph command should be run.

## Query & Navigation Rules
1. **Graph-First Discovery:** For codebase questions, first run `graphify query "<question>"` when `graphify-out/graph.json` exists.
2. **Relationships & Concepts:** Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts.
3. **Wiki & Summary Docs:**
   - If `graphify-out/wiki/index.md` exists, use it for broad navigation instead of raw source browsing.
   - Read `graphify-out/GRAPH_REPORT.md` only for broad architecture review or when query/path/explain do not surface enough context.

## Graph Maintenance

1. **Post-Edit Update:** After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
2. **Two-Track Refresh:** AST-only refreshes ride with code changes (no API cost). Token-spending semantic refreshes run as explicit, batched updates — not on every documentation edit.
3. **Derived-Content Exemption:** Files carrying a first-line sync header (`Synced from <package> vX (sha256:…)`) under `.github/instructions/` auto-load into agent context, so semantic extraction adds no retrieval value; skip them during doc-node refreshes. Synced docs (for example `docs/8fold/`) do not auto-load — the graph is their discovery path, and extraction is a legitimate one-time cost per content change.
