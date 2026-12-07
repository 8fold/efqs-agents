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
2. **Semantic Refreshes Are Human-Gated:** Token-spending semantic extraction runs only when the human directs it — never on the agent's own initiative, including on documentation edits. An agent may recommend a semantic refresh when it notices drift indicators (seams or discrepancies between the graph and the source of truth); the human decides. When a semantic refresh runs, it covers the local corpus without file-category exemptions: synced and derived files extract like any other local content, once per content change.
