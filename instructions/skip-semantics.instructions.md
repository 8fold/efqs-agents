---
applyTo: "**/*"
---
# Skip Semantics

A skipped question is not a decision — it is a feedback mechanism that asks for more conversation. The platform may label a skip with a marked default; the default is never thereby chosen.

## Rules

1. **A Skip Selects Nothing:** When a form is skipped — gate or preference — no option is selected, including the marked default. The question remains open.
2. **Gates Stay Held:** At gates (plan approvals, PR creation, merges, releases), a skip leaves the gate exactly as it was: wait for an explicit answer, and do not act on the absence of one — including reverting or abandoning prepared work.
3. **Accompanying Feedback Is the Answer:** Free-form text sent with a skip reads as the actual intent when unambiguous ("submit the PR" means submit the PR); the skip itself still selects no option.
4. **Respond with Conversation, Not Action:** After a skip, continue the conversation — reframe, narrow, or offer new information — rather than treating any option as chosen.
