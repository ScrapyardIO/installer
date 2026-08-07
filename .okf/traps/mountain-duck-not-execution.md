---
type: Trap
title: Mountain Duck is not execution
description: Remote mounts (Mountain Duck / SFTP) are for reading and writing files — not for running scrapyard-io, composer, pie, or apt.
tags: [trap, mountain-duck, sbc, execution]
generated: { by: okf-documentation-generator/cursor, at: "2026-08-06T17:06:53Z" }
status: draft
sources:
  - id: agents
    resource: AGENTS.md
    title: Agent house rule — mounts are not execution environments
  - id: readme
    resource: README.md
    title: Installer runs create-project and post-setup on the host invoking the CLI
---

# Symptom

An agent or developer tries to run `scrapyard-io new`, `composer`, `pie`, `apt-get`, or `brew` against a path that is only a **remote mount** of an SBC or other host (for example Mountain Duck). Commands fail oddly, install to the wrong machine, or cannot use sudo/pkg-config on the target.

# Reality

This installer is a **host-side CLI**. Native libs, PIE extensions, and Composer requires must execute on the machine that will run the ScrapyardIO app.[^readme]

Remote mounts are fine for editing source after the fact. They are not an execution environment.[^agents]

# Do

- Run `composer global require scrapyard-io/installer` and `scrapyard-io new …` **on the target machine** (SSH session, local shell, etc.)
- Ask Angel how to execute utilities on an SBC when the workspace is mount-only

# Do not

- Treat a Mountain Duck / SFTP workspace as “the Pi”
- Suggest fixing mount-side failures by installing Homebrew/apt on the Mac host “for” the Pi project path

[^agents]: Agent house rule — mounts are not execution environments
[^readme]: Installer runs create-project and post-setup on the host invoking the CLI
