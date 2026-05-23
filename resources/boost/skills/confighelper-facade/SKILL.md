---
name: config-helper
description: Use this skill whenever you encounter the static \ConfigHelper class (facade) in the codebase.
---

# Config Helper: ConfigHelper class


## When to use this skill

Use this skill whenever you encounter the static `\ConfigHelper` class (facade) in the codebase.

The facade is auto-registered by `AnourValar\ConfigHelper\Providers\ConfigHelperServiceProvider`
and is backed by `AnourValar\ConfigHelper\ConfigHelper`. It is intended for ergonomic, read-only
work with Laravel `config(...)` arrays whose items are themselves associative arrays describing
some enumerated set (roles, statuses, types, …).


## Conditions (used by most methods)

Many methods accept a `$conditions` argument. It can be:

- `null` or `[]` — no filtering, every item passes.
- `callable` — receives `(mixed $item, mixed $key)` and must return a boolean. Total control.
- `array` of `field => expected` pairs (all must pass, logical AND):
    - `field` may be a dot-path into the item, e.g. `'meta.type'`.
    - `field` may also be numeric (`[0 => 'admin']` or `['admin']`) — in that case the config
      key itself is compared instead of an item field.
    - `expected === true` — passes when the resolved value is truthy.
    - `expected === false` — passes when the resolved value is `false`, `null`, missing,
      or an empty array.
    - `expected === null` — passes only when the field is unset.
    - any other scalar/array — passes when the resolved value (or one of its keys, if it is
      an array) is contained in `(array) $expected` using strict comparison.


## Features

- `\ConfigHelper::keys($config, $conditions = [])` — returns config keys filtered by `$conditions`.
  `$config` may be either a dot-path string passed to Laravel's `config(...)` helper or a raw
  array. Returns a re-indexed array of matching keys.

- `\ConfigHelper::key($config, $conditions = [], $strict = true)` — returns the single key
  matching `$conditions`. In strict mode throws `\LogicException` when zero or more than one
  key matches; with `$strict = false` returns the first match or `null`.

- `\ConfigHelper::firstKey($config, $conditions = [])` — shortcut for `key(..., false)`.
  Returns the first matching key or `null`. Never throws.

- `\ConfigHelper::randomKey($config, $conditions = [])` — returns a random key from the set
  of matches. Requires at least one match.

- `\ConfigHelper::value($config, $conditions = [], $path = null, $strict = true)` — resolves
  the single key with `key(...)` and returns the full item from
  `config("$config.$key")`. If `$path` is supplied, returns `config("$config.$key.$path")`
  instead. `$config` here must be a string (dot-path), not a raw array.

- `\ConfigHelper::publish($config, array $visibleKeys, $transKeys = null, $conditions = [])`
  — returns a config tree suitable for sending to the frontend. Items not matching
  `$conditions` are dropped; recursively, only keys listed in `$visibleKeys` (or `$transKeys`)
  are kept; values whose key is listed in `$transKeys` are passed through `trans(...)` for
  localization. Passing an empty `$visibleKeys` array drops everything — always pass at least
  one visible key.

- `\ConfigHelper::hasItem($config, $value)` — strict (`===`) lookup of `$value` among the
  items of `$config` (string config path or raw array). Useful for validating that a flat
  list contains a value.

- `\ConfigHelper::toSelect($data, $selected = null, $conditions = [], $mapping = null)` —
  builds a `\AnourValar\ConfigHelper\SelectOptions` object that renders to HTML
  `<option>` (and `<optgroup>`) tags when cast to string. Also iterable for compatibility
  with `laravelcollective/html`. `$selected` may be a single value or an array of values.
  Default item shape:

  ```php
  [
      'key' => [
          'title'      => 'Visible label',     // passed through trans()
          'optgroup'   => 'Optional group',    // passed through trans()
          'attributes' => ['class' => '...'],  // rendered as HTML attributes (escaped)
          'is_actual'  => true,                // items with is_actual === false are
                                               // hidden unless their value is selected
      ],
  ]
  ```

  `$mapping` overrides the field names used to read `value`, `title`, `optgroup`,
  `attributes` and `is_actual` from each item (see `config/config_helper.php`,
  publishable via `php artisan vendor:publish --tag=config`). When `mapping.value` is `null`,
  the array key is used as the option value; if an item is an Eloquent model, its primary key
  is used instead.

- `\ConfigHelper::conditionsPasses($conditions, $item, $key)` — exposes the same filtering
  predicate the other methods use. Useful when iterating manually but wanting consistent
  semantics with the rest of the facade.


## Typical usage

```php
// config/example.php
return [
    'user_role' => [
        'admin'      => ['title' => 'Administrator', 'super_user' => true],
        'maintainer' => ['title' => 'Maintainer',    'super_user' => true],
        'moderator'  => ['title' => 'Moderator'],
        'user'       => ['title' => 'User', 'register_via_form' => true],
    ],
];

\ConfigHelper::keys('example.user_role', ['super_user' => true]);
// => ['admin', 'maintainer']

\ConfigHelper::key('example.user_role', ['register_via_form' => true]);
// => 'user'

\ConfigHelper::value('example.user_role', ['register_via_form' => true], 'title');
// => 'User'

echo '<select>' . \ConfigHelper::toSelect('example.user_role', 'moderator') . '</select>';
```
