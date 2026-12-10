# mgamadeus/ddd-argus -- Argus Module

External API repository layer for the `mgamadeus/ddd` framework -- batched HTTP calls with multi-tier caching.

**Package:** `mgamadeus/ddd-argus` (v1.3.x)
**Namespace:** `DDD\`
**Depends on:** `mgamadeus/ddd` (^4.0)

> **This module follows all DDD Core conventions.** For base patterns, see `vendor/mgamadeus/ddd/AGENTS.md` and skills in `vendor/mgamadeus/ddd`.

## Untrusted Input (mandatory)

No byte or string from outside (uploads, URLs and their responses, third-party API bodies, model output, a client's
claims about a file) is ever executed or interpreted as code. Use the helpers of `DDD\Infrastructure\Untrusted` in
`mgamadeus/ddd` (`RasterImageDecoder`, `GuardedHttpFetchService`, `SafeXml`, `ContainedPath`, `IsolatedProcess`,
`ArchiveInspector`, `UntrustedContentResponseDto`). Any other raw sink call needs an entry with its reason in
`config/untrusted-sinks-allowlist.php`; `tests/UntrustedSinkScanTest.php` enforces it. Rule, helpers and traps: Core
skill `ddd-untrusted-input-specialist`.

## Architecture

```
src/
+-- Domain/Base/Repo/Argus/
|   +-- Attributes/ArgusLoad.php          [#[ArgusLoad] attribute -- endpoint, cache, TTL config]
|   +-- ArgusEntity.php                   [Base class for Argus repo entities]
|   +-- ArgusSettings.php                 [Runtime state for loading operations]
|   +-- Traits/
|   |   +-- ArgusTrait.php               [Bidirectional conversion: fromEntity()/toEntity()]
|   |   +-- ArgusLoadTrait.php           [Full loading & CRUD: argusLoad/Create/Update/Delete]
|   +-- Enums/ArgusApiOperationType.php   [LOAD, CREATE, UPDATE, DELETE, PATCH, SYNCHRONIZE]
|   +-- Utils/
|       +-- ArgusCache.php               [Multi-tier cache: APC + Redis Sentinel]
|       +-- ArgusApiOperation.php         [Single API call with path param substitution]
|       +-- ArgusApiOperations.php        [Batch executor: parallel Guzzle, merging, auth, split execution, call journal]
|       +-- ArgusApiCallsInFlight.php     [Calls sent and not yet received (split execution)]
|       +-- ArgusApiCallRequestWriteProgress.php [Whether a sent request is fully written]
|       +-- ArgusSentCallJournalEntry(ies).php   [Call journal: endpoint, transfer time, status]
|       +-- ArgusCacheInFlightComputation.php    [A second reader joins a running computation]
|       +-- ArgusCachePendingMarker.php   [Its pending marker]
|       +-- ArgusTransportRecording.php   [Record / play every Argus call of a process]
|       +-- ArgusTransportRecordingEntry(ies).php, ArgusTransportRecordingPlayedRequest(s).php, ArgusTransportFailure.php
|       +-- RecordedRunIdCounterparts.php [Replay ids <-> recorded ids]
|       +-- ArgusApiCacheOperation.php    [Single cache lookup]
|       +-- ArgusApiCacheOperations.php   [Batch Redis MGET]
|       +-- ArgusLoadingParameters.php    [Selective property loading config]
|       +-- ArgusCacheItem.php            [Cache entry metadata]
+-- Presentation/Api/Batch/Base/Dtos/
|   +-- BatchRequestDto.php               [Base DTO for batch controllers]
|   +-- BatchReponseDto.php               [Base DTO for batch responses]
+-- Symfony/EventListeners/ArgusWorkerStateResetter.php [Worker reset before every consumed message]
+-- Modules/Argus/ArgusModule.php
```

## Core Concepts

### How It Works

Argus repo classes **extend** domain entities (not wrap them). They add loading/caching behavior via `ArgusTrait` + `ArgusLoadTrait` and are configured via `#[ArgusLoad]`.

```
Domain Entity  →  Argus Repo Entity (extends entity, adds API loading)
     ↕                    ↕
   LazyLoad          argusLoad() → parallel HTTP + multi-tier cache
```

### Loading Flow

```
Entity.lazyLoad()
  → ArgusEntity.argusLoad()
    → constructApiOperations() for this + children
    → ArgusApiCacheOperations.execute()  -- batch Redis MGET
    → ArgusApiOperations.execute()       -- parallel Guzzle HTTP
    → handleLoadResponse()              -- parse, populate
    → postProcessLoadResponse()         -- cache, mark loaded
```

### Cache Levels

| Level | Constant | Description |
|-------|----------|-------------|
| 0 | `CACHELEVEL_NONE` | No caching |
| 1 | `CACHELEVEL_MEMORY` | APC only (fast, single-server, max 1h TTL) |
| 2 | `CACHELEVEL_DB` | Redis Sentinel only (distributed) |
| 3 | `CACHELEVEL_MEMORY_AND_DB` | Both (recommended) |

### Cache TTL Presets

`CACHE_TTL_TEN_MINUTES` (600), `CACHE_TTL_THIRTY_MINUTES` (1800), `CACHE_TTL_ONE_HOUR` (3600), `CACHE_TTL_ONE_DAY` (86400), `CACHE_TTL_ONE_WEEK` (604800), `CACHE_TTL_ONE_MONTH` (2292000)

## Key Patterns

**Creating an Argus repo:** Extend domain entity, use `ArgusTrait`, add `#[ArgusLoad]`, implement `getLoadPayload()` and `handleLoadResponse()`.

**CRUD:** `argusLoad()`, `argusCreate()`, `argusUpdate()`, `argusDelete()`, `argusSynchronize()`

**Selective loading:** `setPropertiesToLoad(ArgusChild::class)` / `setPropertiesToLoadAlways(ArgusChild::class)`

**Operation merging:** Multiple operations batched into single HTTP call via `mergelimit`

**Path parameters:** `{id}` in endpoints auto-replaced from payload's `path` array

**Configuration:** `Base.Repo.argus` in the application config (`microservices.baseUrl`, `requestSettings`,
`defaultTimeoutSeconds`, `auth`, `appendDebugFlags`, `trackingHeader`, `gateways`); no setting is read from the
environment; env `PLATFORM_ARGUS_API_URL` (platform value) wins over the committed base URL; a call's own headers win over the
configured ones. Every endpoint carries its request method (`GET:/path`); one without is rejected before the batch
is sent.

**Auth:** with `auth` on (default), attaches the Bearer token of the account named by the Core setting
`Common.Cli.defaultAccountIdForCliOperations` to every call without its own `Authorization`

**Timeouts:** `#[ArgusLoad(timeout:)]`, else the class constant `DEFAULT_ARGUS_TIMEOUT`, else the batch's timeout, else
the setting `defaultTimeoutSeconds` (default 0 = none)

**Failures:** settle mode `ArgusSettings::$keepFulfilledCallsWhenOneIsRejected`; per-operation `responseStatusCode`,
`responseHeaders`, `rejectionReason`; `rejectionReasonForNon2xxAnswer()` + `postProcessLoadResponse(cacheFailure: false)`
keep a failure out of the cache

**Executor:** a per-batch object created with `new` — never a container service; optional entity methods
`getArgusCallKind(): ?string` (kind of a call in a recorded run) and `buildTransferStallCurlOptions(): array`
(low-speed abort) are read when present

**Debugging:** `ArgusLoad::$deactivateArgusCache = true`, `ArgusLoad::$logArgusCalls = true`, `displayCall: true`

## Environment Variables

```env
PLATFORM_ARGUS_API_URL=https://...                # Base URL; wins over the committed microservices.baseUrl
```

Request settings and the default timeout are settings in `Base.Repo.argus`; the default CLI account is the Core setting
`Common.Cli.defaultAccountIdForCliOperations`. A gateway token lives in the variable its `tokenEnvName` names.

## Contributing: versions and commit messages

- **A pull request never sets a version.** Leave `version` in `composer.json` and in `package.json` as it is, and add
  no version heading to `CHANGELOG.md`. Write the changelog entry under `## Unreleased` at the top of the changelog
  (add the heading when it is missing).
- **The maintainer assigns the version at release:** bumps `composer.json` / `package.json`, renames `## Unreleased` to
  the new version and tags it. Versions are regular only (no pre-release suffixes).
- **Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/):** `feat: …`, `fix: …`,
  `docs: …`, `refactor: …`, `test: …`, `chore: …`, optionally with a scope (`fix(chat): …`); a breaking change carries
  `!` after the type or a `BREAKING CHANGE:` footer.
- **Merging a pull request that still carries a version:** keep the version fields of `main`, move its changelog entry
  under `## Unreleased`, then release as usual.
- **Rebase on the current `main` before the merge,** so that only real code conflicts remain.
- **A breaking change is named.** Its changelog entry says what an application must change. The release makes it a
  major version (a package at 1.0 or above) or a minor version (a package still at 0.x).
- **No application terms in a package:** no application's name, and no logic that only one application has (its own
  posts, its own media screens, its own country rules). A package offers hooks; the application individualises
  through them. Review checks this.
- **Tags are never moved or deleted.** A mistake in a release is fixed by a new patch version.
