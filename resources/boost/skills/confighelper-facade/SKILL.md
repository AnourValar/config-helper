---
name: config-helper
description: Use this skill whenever you encounter the static \ConfigHelper class (facade) in the codebase.
---

# Config Helper: ConfigHelper class


## When to use this skill

Use this skill whenever you encounter the static \ConfigHelper class (facade) in the codebase.


## Features

- ConfigHelper::keys($config, $conditions) returns config keys filtered by $conditions.

- ConfigHelper::key($config, $conditions) returns a single key matching $conditions.

- ConfigHelper::value($config, $conditions) returns a single value matching $conditions.
