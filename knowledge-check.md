# Knowledge check 2.0.1

Version: 2.0.1
Since: v2.0.0

## Changelog entries

- **fix(cache):** Argus cache keys carry the active database scope (`EntityManagerFactory::getActiveScopeCacheKeyPrefix()` inside the hashed part of `ArgusCache::getCacheKey()`), so a process that switches tenant databases never serves one tenant's cached answer or pending marker to another (keys come from `uniqueKey()`, whose entity ids repeat across databases). Without an active scope every key is byte-identical to before. Requires `mgamadeus/ddd` ^4.1.0. No host step. — `.claude/skills/ddd-module-argus-specialist/SKILL.md` › "Cache keys" (the key formula, `''` without a scope, separation by key instead of a cache clear); the docblock of `ArgusCache::getCacheKey()`; CHANGELOG.md (dependency floor).

## New symbols

None: no public symbol is new since v2.0.0.

## Knowledge pass (a fresh session, not the one that built the change)

Checked by a session that did not build the change, over `git diff v2.0.0..HEAD` (`ArgusCache`, the new
`tests/ArgusCacheScopedKeyTest.php`, skill, CHANGELOG, `composer.json`, `composer.lock`) against Core 4.1.0's
`ddd-service-specialist` › `references/database-scopes.md` (prefix inside the hashed part, never raw: it holds `@` and
`|`).

- **Review:**
  - Byte-identical without a scope: the old key was `'ArgusCache_' . '_' . md5(APP_ROOT_DIR . '_' . $cacheKey)`, the
    new one inserts `getActiveScopeCacheKeyPrefix()` (`''` without a scope) between `'_'` and `$cacheKey` inside the
    `md5()`; the test pins the old formula. No orphaned entry, no changed key across a rolling deploy.
  - Coverage: every APC and Redis read, write and delete of `ArgusCache` (`getMulti()`, `get()`, `set()`,
    `delete()`) and the pending marker of `ArgusCacheInFlightComputation` go through `getCacheKey()`; Argus holds no
    other `Cache` key and no cache lock. The static call journal (`ArgusApiOperations::$exeutedArgusCalls`) is no read
    cache and is cleared per job by `ArgusWorkerStateResetter`.
  - Scope-free answers (external APIs whose answer does not depend on the database, e.g. translations or
    embeddings) are no longer shared across tenants: one cache miss per tenant and TTL. Accepted — correctness over
    a shared hit; the key cannot tell a tenant-independent answer from one made with the tenant's authentication.
  - The scope's generation is part of the key: a new generation starts with an empty Argus cache for that tenant.
  - `composer.lock`: the rewrite is a full update (mgamadeus/ddd 4.0.0 → 4.1.0 plus guzzle 7.17.5 → 7.18.0 and 33
    Symfony patch versions), not only Core and its transitive dependencies. The repository is a library, its
    `.gitignore` lists `composer.lock`, no other module tracks one and there is no CI that installs from it; the lock
    stops being tracked in this pass (`chore:` commit; the file stays on disk).
- **Gates:** `vendor/bin/phpunit` green (57 tests); `ddd-knowledge-check release --since v2.0.0` green with
  `composer.json` and SKILL.md `metadata.version` set to 2.0.1 for the run and restored afterwards.
- Skills new or updated, their `description` triggers: `ddd-module-argus-specialist` updated ("Cache keys"
  paragraph). Its description already routes "caching" and "cache TTLs" (1,015 of 1,024 characters, no room for a
  tenant trigger); no new skill.
- References and READMEs updated: none needed — README's cache section lists TTL presets only, not the key formula.
- Stale knowledge removed (renamed or removed symbols, contradictions, packages that link here): nothing renamed or
  removed; no statement anywhere says Argus answers are shared across tenants.
- **ddd-standards:** no concern of a standard touched (a cache key; no token, secret or foreign input).
- Trigger questions (1–2 per feature, a fresh session picks the right skill):
  - "Our worker serves several tenant databases; can an Argus answer cached for tenant A be read for tenant B?" →
    `ddd-module-argus-specialist` ("Cache keys"); the scope itself: `ddd-service-specialist` › database scopes.
  - "After upgrading ddd-argus, are the existing Argus cache entries still hit?" → `ddd-module-argus-specialist`
    ("Cache keys": unchanged without a scope).
