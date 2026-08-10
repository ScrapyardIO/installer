---
type: Orientation
title: Logic-path canvas
description: Interactive Cursor canvas for installer boot + NewApplicationFlow; excluded from Composer dist.
resource: docs/canvases/installer-logic-path.canvas.tsx
tags: [orientation, canvas, docs, flow]
generated: { by: cursor-grok-4.5, at: "2026-08-10T19:40:00Z" }
status: draft
sources:
  - id: canvas-file
    resource: docs/canvases/installer-logic-path.canvas.tsx
    title: installer-logic-path.canvas.tsx
  - id: readme
    resource: README.md
    title: README Logic path section
---

# Role

Document the installer control flow for humans and agents without shipping heavy UI into Packagist dist tarballs.

# Placement

| Artifact | Path | Dist? |
|----------|------|-------|
| Interactive Cursor canvas | [`docs/canvases/installer-logic-path.canvas.tsx`](../../docs/canvases/installer-logic-path.canvas.tsx) | No — `/docs/canvases` is `export-ignore` |
| Mermaid overview | [`README.md`](../../README.md) “Logic path” | Yes — README ships with dist |

# How to view

1. **GitHub / Packagist / any markdown viewer:** expand the mermaid `<details>` block in the README.
2. **Cursor (git checkout):** open `docs/canvases/installer-logic-path.canvas.tsx` (views: boot, NewApplicationFlow DAG, providers, execute; filter by Tubes provider).

# Related

- [Node orchestration](../core/node-orchestration.md)
- [Release-channel watcher](../core/release-channel-watcher.md)
- [Console entrypoint](console-entrypoint.md)
