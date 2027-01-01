# Agent guidance

## Project

- This is a PHP library. Use `composer.json` as the source of truth for supported PHP versions and autoload mappings.
- Follow the repository's configured source and test paths and namespaces; do not assume they match another project.
- Keep changes focused and follow the existing patterns in the relevant source and test files.

## PHP conventions

- Follow the configured PEAR and PSR-12 coding standards; consult the repository's PHPCS configuration.
- Use PHPDoc to describe collection, callable, and array-shape types. Avoid runtime checks that merely repeat guarantees expressed by the documented input contract; retain checks needed for actual behavior and safety.
- Document collections that require at least one item as `non-empty-list<T>`; use `list<T>` when an empty collection is valid.
- Prefer constructor property promotion and `readonly` properties for immutable dependencies and state, where appropriate.
- Do not add an `Interface` suffix to interface names.
- Import classes and functions instead of using fully qualified names.

## Fixing bugs and writing features

These come first, before every other rule here:

1. **Fix the root cause.** Find why the bug happens and fix that, not the symptom or the
   one input that showed it. If the same mistake exists elsewhere (sibling classes,
   other call sites), fix it there too.
2. **Think through every way the change could cause bugs**, in edge cases and ordinary
   ones: other callers of the changed code, subclasses and overrides, both analysis
   modes, other PHP versions, caching, ordering. Check each one by adding a test.
3. **Add an explicit test case for each of those cases**, not only for the reported bug.
4. Use PHPUnit's `#[CoversClass]` on the test, it covers only one class at the time.

## Code style

- Match the surrounding code: comment density, naming, idiom.
- Comments are concise and only explain what isn't obvious from the code:
  - don't restate the code in prose;
  - don't mention approaches that were tried, considered, replaced or removed, or
    anything that only makes sense in the context of an agent's iteration history;
  - prefer deleting an unnecessary comment over expanding or rewording it;
  - document an idea once, where it naturally belongs.

## Validation

Run the relevant checks after PHP changes. Prefer the repository's Composer scripts; otherwise use the configured PHPUnit, PHPCS, PHPStan, and Psalm commands. Consult each tool's configuration for test locations and analysis scopes rather than assuming paths such as `src/` or `test/`.
