# Knowledge check 2.0.0

Version: 2.0.0
Since: v1.7.0

## Changelog entries

- **Changed (base URL):** env `PLATFORM_ARGUS_API_URL` wins over the committed `microservices.baseUrl` — .claude/skills/ddd-module-argus-specialist/SKILL.md (Configuration table, `microservices.baseUrl` row), README.md (Configuration, Environment Variables), AGENTS.md (Configuration, Environment Variables)
- **Settings are no longer read from the environment** (`ARGUS_REQUEST_SETTINGS` gone, `requestSettings` in `Base.Repo.argus`) — .claude/skills/ddd-module-argus-specialist/SKILL.md (Configuration: "no setting is read from the environment", `requestSettings` row), README.md (Configuration, Environment Variables), AGENTS.md (Configuration)
- **Added (`defaultTimeoutSeconds`)** — .claude/skills/ddd-module-argus-specialist/SKILL.md (Configuration table; Timeouts, failures, status: attribute, class constant, batch, setting), README.md (Configuration, timeout order), AGENTS.md (Timeouts)
- **Added:** `ArgusApiOperations::BASE_URL_ENV_NAME`, `DEFAULT_REQUEST_SETTINGS`, `DEFAULT_TIMEOUT_SECONDS` — .claude/skills/ddd-module-argus-specialist/SKILL.md (Configuration table), README.md (`DEFAULT_REQUEST_SETTINGS`)
- **Host steps** (rename via `ddd-renames`, settings into `Base.Repo.argus`, the CLI account is Core's `Common.Cli.defaultAccountIdForCliOperations`, gateway tokens keep their `tokenEnvName`) — CHANGELOG.md, renames.json (`ARGUS_API_ENDPOINT` → `PLATFORM_ARGUS_API_URL`), README.md (Authentication), AGENTS.md (Auth, Environment Variables)

## New symbols

| Symbol | Declared in | Knowledge |
|---|---|---|
| `ArgusApiOperations::BASE_URL_ENV_NAME` | src/Domain/Base/Repo/Argus/Utils/ArgusApiOperations.php | .claude/skills/ddd-module-argus-specialist/SKILL.md |
| `ArgusApiOperations::DEFAULT_REQUEST_SETTINGS` | src/Domain/Base/Repo/Argus/Utils/ArgusApiOperations.php | .claude/skills/ddd-module-argus-specialist/SKILL.md |
| `ArgusApiOperations::DEFAULT_TIMEOUT_SECONDS` | src/Domain/Base/Repo/Argus/Utils/ArgusApiOperations.php | .claude/skills/ddd-module-argus-specialist/SKILL.md |

## Knowledge pass (a fresh session, not the one that built the change)

Checked by a session that did not build the 2.0.0 change: `git diff v1.7.0..HEAD` (`ArgusApiOperations`, the test
config override, `renames.json`, `knowledge-check.json`, skill, README, AGENTS.md, CHANGELOG) read against Core's
`ddd-standards` › settings-and-secrets; `vendor/bin/phpunit` green (54 tests); `vendor/bin/ddd-renames validate` without
problems; `ddd-knowledge-check release --since v1.7.0` run after the pass.

- Skills new or updated, their `description` triggers: `ddd-module-argus-specialist` description names
  `PLATFORM_ARGUS_API_URL` and `defaultTimeoutSeconds` (1,015 characters, quoted, no '#'); the "configuring its base
  URL" and "a load hangs without timeout" triggers cover both changes. Metadata version set to 2.0.0.
- References and READMEs updated: README.md (Configuration, Environment Variables, Authentication, `BatchReponseDto`
  spelled as the class is), AGENTS.md (Configuration, Auth, Timeouts, Environment Variables; package line now v2.x).
- Stale knowledge removed: no doc of this package or of Core and the other modules (env-cut branches, else main) still
  names `ARGUS_API_ENDPOINT`, `ARGUS_REQUEST_SETTINGS` or `CLI_DEFAULT_ACCOUNT_ID_FOR_CLI_OPERATIONS`; only
  CHANGELOG.md, renames.json and the tests that prove the old names are not read do.
- Trigger questions:
  - "Our Argus calls go to the wrong host after setting the base URL in argus.php — which wins?" →
    ddd-module-argus-specialist › Configuration (env `PLATFORM_ARGUS_API_URL` wins; the committed key is the default).
  - "How do I give every Argus call a timeout without touching each repo class?" → ddd-module-argus-specialist ›
    Timeouts, failures, status (`Base.Repo.argus.defaultTimeoutSeconds`).
- Findings and fixes:
  - The code reads one env name per value: `PLATFORM_ARGUS_API_URL`, `APP_DEBUG` (only as the `appendDebugFlags`
    default) and the gateway token named by `tokenEnvName`; no reader chains two names; the old names are not read.
  - `ARGUS_REQUEST_SETTINGS` / `ARGUS_TIMEOUT` become settings, not renamed env variables, so `renames.json` carries
    only the `envVar` rename; the CHANGELOG names the moves.
  - Fixed: AGENTS.md package line (v1.3.x), skill metadata version (1.6.0).
- Open points: none blocking. The README gateway example `PLATFORM_ARGUS_GATEWAY_TOKEN` is a host-chosen name (any
  `tokenEnvName` works).
