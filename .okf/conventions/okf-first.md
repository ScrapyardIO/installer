---
type: Convention
title: OKF before code changes
description: Agents must read .okf/index.md first and open only needed concepts before changing installer code.
resource: AGENTS.md
tags: [convention, okf, agents]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: agents
    resource: AGENTS.md
    title: Root agent guidelines
  - id: index
    resource: .okf/index.md
    title: Bundle root index
---

# Rule

Before changing installer code or advising on create/setup behavior:[^agents]

1. Read [`.okf/index.md`](../index.md) (progressive disclosure).
2. Open only the linked concepts needed for the task.
3. Prefer `status: stable`; treat `deprecated` as historical; leave new/changed concepts `status: draft` until a human verifies them.
4. When you learn something durable about **this package**, update the affected concept(s) and append [`log.md`](../log.md).
5. Keep the bundle at the **package root** only — never nest `.okf` under `src/` or `tests/`.

# Dist packaging

`.okf/` and `AGENTS.md` are `export-ignore` so `composer global require scrapyard-io/installer` dist archives do not ship the knowledge bundle.[^agents]

[^agents]: Root agent guidelines
[^index]: Bundle root index
