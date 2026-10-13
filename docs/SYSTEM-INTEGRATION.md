# HITEE AFC — System Integration & Staging Reference

> **Audience:** developers joining the project, operators running staging/production,
> and stakeholders who need the whole picture in one place.
>
> **Status:** reflects the system as of the staging bring-up (ADR 0018).
> All diagrams are Mermaid — they render on GitHub automatically.
>
> **Sources of truth:** `plan.md` (75-phase spec), `status.md` (phase status),
> `decisions/` (ADRs), this document (integration contract + operations).

---

## Table of contents

1. [The three repositories](#1-the-three-repositories)
2. [What this release changed — and why](#2-what-this-release-changed--and-why)
3. [System architecture](#3-system-architecture)
4. [The key-material chain (the security model)](#4-the-key-material-chain-the-security-model)
5. [The KeyProvider seam](#5-the-keyprovider-seam)
6. [Module inventory](#6-module-inventory)
7. [API surface & authentication model](#7-api-surface--authentication-model)
8. [End-to-end flows](#8-end-to-end-flows)
9. [Staging environment reference](#9-staging-environment-reference)
10. [Secrets inventory & rotation](#10-secrets-inventory--rotation)
11. [Verification evidence](#11-verification-evidence)
12. [Troubleshooting runbook](#12-troubleshooting-runbook)
13. [Known gaps → production checklist](#13-known-gaps--production-checklist)
14. [Appendix: files touched](#14-appendix-files-touched)

---

## 1. The three repositories

| Repo | Path | Stack | Role |
|---|---|---|---|
| **hitee-card** (this repo) | `hitee-platform/` | Laravel 13, PHP 8.3, MySQL | Central ledger, REST API, admin web UI. The single source of truth for cards, wallets, devices, trips, settlement. |
| **hitee-validator** | `hitee-validator/` | Flutter 3 / Dart 3, Kotlin hardware bridges | Eston E60 on-bus validator app. PSAM auth, NFC tap, offline-first SQLite ledger, trip sync. |
| **hitee-card-issuer** | `hitee-card-issuer/` | Electron/React desktop + Node services | Office workstation app. PC/SC card writes. Contains `key-service` (optional) and legacy `card-management-api` (**do not deploy**). |

```mermaid
flowchart LR
    subgraph OFFICE["OFFICE"]
        D[card-issuer desktop<br/>Electron + PC/SC reader]
    end
    subgraph BUS["BUS"]
        V[hitee-validator<br/>Flutter on Eston E60]
        P[PSAM card<br/>SAM slot]
        C[passenger card<br/>FM1208 / Mifare]
    end
    subgraph CLOUD["STAGING / PRODUCTION"]
        L[hitee-platform<br/>Laravel + MySQL]
        KS["key-service (Node)<br/>optional — production path"]
    end

    D -- "HTTPS + Bearer (workstation token)" --> L
    V -- "HTTPS + Bearer (device token)" --> L
    L -- "loopback only" -.-> KS
    C --- V
    P --- V
```

**The rule that shaped everything:** the validator talks *only* to Laravel. The desktop talks *only* to Laravel. There is exactly one backend.

---

## 2. What this release changed — and why

### Problem 1 — the key service dependency

Card-office operations (initialize, issue, recharge, debit, replace) need
**per-card diversified keys**. Laravel never holds root keys — it used to call a
separate Node `key-service` process over loopback to get back an opaque,
encrypted **key envelope** for the desktop to decrypt.

That is the right production design, but for staging it meant deploying and
babysitting a second runtime — a Node process with its own env, keystore file,
KEK secret, auth token, and health model — just to test card flows.

### Problem 2 — the wallet registry gap

Two tables track cards:

- `cm_cards` — the Card Management lifecycle registry (what the desktop writes to)
- `cards` — the wallet registry that `/validator/tap` resolves against
  (`hitee_card_number`, `user_id`, `status`, balance)

The only thing linking them was `cards/register-bridge`, a fire-and-forget
endpoint called by the **legacy Node card-management-api** — a service we have
already deprecated. Net effect: a card issued through the canonical desktop →
Laravel path could never be tapped on a validator, because nothing created its
wallet row.

### Problem 3 — undocumented staging config

`CARD_MANAGEMENT_QR_API_URL`, `CM_VALIDATOR_PROVISIONING_SECRET`,
`CM_WORKSTATION_API_TOKEN`, and all `KEY_SERVICE_*` / `LAB_KEYSTORE_*` vars were
absent or undocumented in `.env.example`, so staging deploys shipped with
placeholder secrets and broken QR payloads.

### What we did (ADR 0018)

1. **KeyProvider seam** — `CARD_KEY_PROVIDER` env selects where envelopes come
   from: `service` (production: separate Node key-service) or `lab`
   (staging: Laravel produces the envelope in-process).
2. **`LabKeyStoreProvider`** — a PHP port of the exact Node crypto pipeline:
   AES-256-GCM keystore decryption, vendor 3DES diversification, X25519/HKDF/
   AES-256-GCM envelope assembly. Output is **byte-identical** to the Node
   service — the desktop's own decryptor was used to prove it.
3. **`CardWalletProvisioner`** — issuance completion now links the wallet
   registry (user, `hitee_card_number`, ACTIVE status, opening balance) inside
   the same flow. The manual `register-bridge` step is gone for the canonical
   path; the endpoint still works for the legacy Node API.
4. **Full `.env.example` documentation** + staging env applied + verified
   live on `card-stg.hitee.ai`.

---

## 3. System architecture

```mermaid
flowchart TB
    subgraph OFFICE["OFFICE — card-issuer workstation"]
        UI[React UI]
        EL[Electron main<br/>credentialStore · keyEnvelope decrypt<br/>PC/SC APDU writer]
        UI --> EL
    end

    subgraph PLATFORM["hitee-platform (Laravel) — card-stg.hitee.ai"]
        direction TB
        API["Card Management API /api/v1<br/>(Context → Auth → Idempotency → Audit middleware)"]
        subgraph OPS["Operation modules"]
            INIT[Initialization]
            WAL[Wallet / Recharge]
            DEB[Debit]
            REV[Reversal]
            ISS[Issuance]
            REP[Replacement]
            REC[Recovery · Receipts · Audit]
        end
        KP["KeyProviderFactory<br/>CARD_KEY_PROVIDER"]
        LAB["LabKeyStoreProvider<br/>(in-process — LAB only)"]
        REM["RemoteKeyServiceProvider<br/>(HTTP — production)"]
        CWP[CardWalletProvisioner]
        VAL[ValidatorController<br/>devices/trips/blocklist]
        SET[Settlement<br/>nightly cron]
        DB[(MySQL)]

        API --> OPS
        OPS --> KP --> LAB
        KP --> REM
        ISS --> CWP
        VAL --> DB
        OPS --> DB
        SET --> DB
        CWP --> DB
    end

    subgraph BUS["BUS — E60 validator"]
        APP[Flutter app<br/>SQLite WAL ledger]
        PSAM[PSAM secure module]
        APP --- PSAM
    end

    EL -- "Bearer workstation token<br/>x-workstation-id · x-operator-id · x-request-id" --> API
    APP -- "Bearer device token" --> VAL
```

### Request middleware pipeline (every `/api/v1/*` call)

```
CardManagementContext   → request-id / correlation
CardManagementAuth      → workstation Bearer token (write ops)
   or ValidatorDeviceAuth → per-device Bearer token (device API)
IdempotencyKey          → safe retries; same key = same response
CardManagementAudit     → every call logged with actor + result
```

---

## 4. The key-material chain (the security model)

Everything below exists so that **one compromise cannot cascade**. Each layer
is a different secret with a different job:

```mermaid
flowchart LR
    subgraph ATREST["AT REST"]
        KEK["KEK<br/>LAB_KEYSTORE_KEK<br/>32-byte AES key<br/><i>lives only in .env</i>"]
        KSFILE["hitee-lab-keystore.json<br/>AES-256-GCM encrypted file<br/><i>11 root keys inside</i>"]
        KEK -- "decrypts" --> KSFILE
        KSFILE --> ROOTS["11 root keys<br/>DCCK DCMK DACK DAMK<br/>DPK1 DPK2 DLK1 DLK2<br/>TAC PINU PINR"]
    end

    subgraph PERCARD["PER CARD (derived, never stored)"]
        ROOTS -- "3DES-EDE: DK = 3DES(MK,D) ‖ 3DES(MK,~D)<br/>chained over L1/L2/L3<br/>(city · issuer · card)" --> DK["diversified card keys<br/>unique per card UID"]
    end

    subgraph INTRANSIT["IN TRANSIT"]
        DK -- "X25519 ephemeral key agreement<br/>HKDF-SHA256 → AES-256-GCM<br/>sealed to desktop's pubkey" --> ENV["KEY ENVELOPE<br/>opaque JSON blob<br/>aadHash binds card+op+expiry"]
        ENV -- "HTTPS" --> DESK["desktop decrypts<br/>finally{} zeroizes keys"]
        DESK -- "PC/SC APDUs" --> CARD["FM1208 card<br/>keys burned into sectors"]
    end
```

### The three layers explained

| Layer | Secret | Who holds it | Lifetime |
|---|---|---|---|
| **KEK** (`LAB_KEYSTORE_KEK`) | 32-byte AES-256-GCM key | `.env` on servers that run a key provider | Long-lived. Must match the keystore file — it was minted *with* the file by `create-lab-keystore.js`. |
| **Root keys** | 11 × DESede keys | Inside the encrypted keystore only | Per keystore generation. Never exist in plaintext on disk. |
| **Diversified keys** | derived per card | Exist only in RAM during envelope prep, and on the physical card | Written to the card once; never stored anywhere else. |
| **Envelope keys** | ephemeral X25519 | RAM only | One operation. Envelope expires (default minutes). |

### Non-negotiable invariants (from `ai_agent_instructions.md`)

- **Laravel in `service` mode never sees a plaintext key** — it stores and
  relays the opaque envelope. Compromising the web server yields nothing usable.
- **Lab mode relaxes this deliberately** — Laravel decrypts the keystore
  in-process — which is why `LabKeyStoreProvider` **refuses to run unless
  `CARD_ENVIRONMENT=LAB`**. Lab keys are disposable; production keys are not.
- Diversification inputs: `L1 = cityCode`, `L2 = issuerCode` (packed BCD, 16
  digits, from `card_management.card_profile.lab_profile`), `L3 = card
  identity`. Same card → same keys, deterministically — so re-issuance and
  recovery work.
- All MAC/TAC comparisons are constant-time; all key buffers are zeroized in
  `finally` blocks (PHP: `sodium_memzero`; Dart/JS: `fillRange`/`Buffer.fill`).

---

## 5. The KeyProvider seam

```
                    ┌─────────────────────────────────┐
 CARD_KEY_PROVIDER ─┤ KeyProviderFactory::make()      │
 =service | lab     └───────────┬─────────────────────┘
                                │
              ┌─────────────────┴──────────────────┐
              ▼                                    ▼
   RemoteKeyServiceProvider           LabKeyStoreProvider
   wraps KeyServiceClient             in-process PHP
   HTTP → Node key-service            keystore + crypto in Laravel
   loopback :8100                     zero external deps
              │                                    │
              └────── both implement ──────────────┘
                     interface KeyProvider {
                       isReady(): bool
                       health(): array
                       prepareKeyEnvelope(input, requestId): array
                     }
```

| | `service` | `lab` |
|---|---|---|
| Where keys live | separate Node process, loopback only | inside Laravel process |
| Environments | **required for PRODUCTION** | `CARD_ENVIRONMENT=LAB` only — throws otherwise |
| Ops needed on staging | Node runtime, systemd unit, 2nd set of secrets | none — keystore file + KEK env var |
| Laravel sees plaintext keys | never | yes (acceptable — lab keys disposable) |
| Used by | all 6 operation modules | identical — controllers don't know the difference |

**Swapping back is one env var.** When real cards go live: deploy the Node
key-service (`KEY_STORE_PROVIDER=ENCRYPTED_FILE_PRODUCTION`, mTLS, audit),
set `CARD_KEY_PROVIDER=service` + `KEY_SERVICE_URL` +
`KEY_SERVICE_INTERNAL_TOKEN` on Laravel, `config:clear`. Zero code changes.

---

## 6. Module inventory

### Laravel — `app/` (hitee-platform)

| Module | Path | Job |
|---|---|---|
| Operation controllers | `Http/Controllers/CardManagement/{Initialization,Wallet,Debit,Reversal,Issuance,Replacement}Controller.php` | Step-machine APIs: create op → `prepare-keys` → `key-envelope` → `authorize` → checkpoints → `complete/fail/cancel` |
| `KeyProviderFactory` | `Services/CardManagement/KeyProvision/` | Reads `CARD_KEY_PROVIDER`, returns the right provider |
| `LabKeyStoreProvider` | same | In-process keystore decrypt + diversification + envelope (LAB only) |
| `RemoteKeyServiceProvider` | same | HTTP relay to Node key-service (production) |
| `CardWalletProvisioner` | `Services/CardManagement/` | Links `cards` wallet registry at issuance completion — creates wallet user, `hitee_card_number`, ACTIVE, opening `BalanceIn` ledger entry |
| `ValidatorController` | `Http/Controllers/CardManagement/` | `devices/register`, `heartbeat`, `trips/sync`, `blocklist/delta`, `blocklist-status` |
| `ValidatorTapController` | `Http/Controllers/` | `/api/v1/validator/tap` — server-side wallet debit, tap-in/out pairing |
| `PsamController` | same | PSAM registry — **metadata only**, never key material |
| `SettlementController` | same | Batch lifecycle: run → approve → pay → close → payout file (CSV; NACHA/ISO20022 built but flag-off pending bank verification) |
| Middleware | `Http/Middleware/CardManagement/` | Context, CardManagementAuth (workstation), ValidatorDeviceAuth (per-device), IdempotencyKey, CardManagementAudit |

### Card issuer — `hitee-card-issuer` (Electron, office desk)

| Module | Job |
|---|---|
| `apps/card-desktop` React UI | Operator workflows: register, initialize, issue, recharge, replace, inspect |
| Electron `crypto/keyEnvelope.js` | Decrypts envelopes: X25519 + HKDF-SHA256 + AES-256-GCM, binding + aadHash + expiry validation, zeroizes keys in `finally` |
| `credentialStore` | OS-protected storage of `apiUrl`, workstation token, workstation/operator IDs |
| PC/SC layer | APDU chain that physically formats the card and writes keys/files |
| `services/key-service` | Node envelope service — **deploy only for production** (`CARD_KEY_PROVIDER=service`) |
| `services/card-management-api` | **LEGACY — do not deploy.** Desktop → Laravel is canonical (ADR 0008). |

### Validator — `hitee-validator` (Flutter, E60 bus device)

| Module | Job |
|---|---|
| `device_setup_page.dart` | QR-scan or manual provisioning: deviceId, bus, route, terminal hex, default fare, `apiUrl` → `POST devices/register` |
| `PlatformClient` | Register → stores Bearer token → heartbeat 60s, blocklist delta 6h, trip sync 30s batches ≤100 with idempotency keys + backoff |
| NFC + PSAM Kotlin bridges | 150ms card poll → PSAM auth (`80 1A`/`80 FA`/`00 82`) → `/validator/tap` server debit; offline ledger in SQLite WAL |
| Reconciliation §4.3 | On `80 54`/drop: "HOLD CARD STILL" → poll `80 5C` → classify successMissingProof / failed / ambiguous |

---

## 7. API surface & authentication model

All under `/api/v1`, envelope `{ "success": true, "data": {...} }`.

```mermaid
flowchart LR
    subgraph DESK["DESKTOP — workstation token"]
        W1["cards/check · register<br/>initialization-operations/*<br/>wallet/* · debit/* · reversal/*<br/>issuance/* · replacement/*<br/>recovery · receipts · audit<br/>psams · settlement"]
    end
    subgraph DEV["VALIDATOR — device token"]
        V1["devices/heartbeat<br/>devices/{id}/trips/sync<br/>blocklist/delta<br/>cards/{uid}/blocklist-status<br/>validator/tap"]
    end
    subgraph OPEN["OPEN"]
        O1["devices/register<br/>(first registration only —<br/>re-registration needs current<br/>device token or provisioning secret)"]
        O2["fare-rules GET<br/>(read-only)"]
    end
```

| Token | Where set | Sent as | Guards |
|---|---|---|---|
| Workstation | `CM_WORKSTATION_API_TOKEN` in `.env`; Settings on each desktop | `Authorization: Bearer …` + `x-workstation-id`, `x-operator-id`, `x-request-id` | All write/monitoring CM endpoints (`CM_AUTH_REQUIRED=true`, default) |
| Device (per validator) | **issued by** `devices/register`; only its SHA-256 stored server-side | `Authorization: Bearer …` | heartbeat, trip sync, blocklist, `/validator/tap` |
| Provisioning secret | `CM_VALIDATOR_PROVISIONING_SECRET` | request body on re-registration | device identity re-issue on wiped/reimaged validators |

`devices/register` is open **by design** for first contact; the device row is
created and the raw token returned exactly once.

---

## 8. End-to-end flows

### 8.1 Card issuance (office → card)

```mermaid
sequenceDiagram
    participant OP as Operator
    participant D as Desktop (Electron)
    participant L as Laravel
    participant KP as KeyProvider (lab: in-process)
    participant CR as Card (PC/SC)

    OP->>D: Issue card (UID 04A224B1…)
    D->>L: POST /v1/cards/{uid}/register
    D->>L: POST /v1/issuance/cards/{uid}/operations
    D->>L: POST …/prepare-keys (recipient pubkey SPKI)
    L->>KP: prepareKeyEnvelope(cardUid, city, issuer…)
    KP-->>L: envelope + manifest + expiresAt
    L-->>D: envelope (opaque — Laravel can't read it)
    D->>D: decryptKeyEnvelope() → 11 keys → zeroize
    D->>CR: APDU chain: format → MF/ADF → EF0005 → write keys
    CR-->>D: checkpoints
    D->>L: POST …/complete
    L->>L: CardWalletProvisioner:<br/>wallet user + hitee_card_number<br/>+ ACTIVE + opening BalanceIn
    Note over L: card is tap-able NOW —<br/>no second sync needed
```

### 8.2 Passenger tap (bus → ledger)

```mermaid
sequenceDiagram
    participant C as Passenger card
    participant V as Validator (E60)
    participant P as PSAM
    participant L as Laravel

    V->>C: 150ms NFC poll → UID
    V->>V: local blocklist check (SQLite) + remote fallback
    V->>P: 80 1A init → 80 FA cryptogram → 00 82 ext-auth
    P-->>V: authenticated session
    V->>L: POST /v1/validator/tap (device Bearer)
    L->>L: resolve cards.card_uid → wallet → debit<br/>tap-in / tap-out pairing
    L-->>V: { fare, balance } ~500ms
    V->>V: green/red banner · trip row → SQLite WAL
    Note over V,L: trips batch-sync every 30s<br/>idempotency-keyed, ≤100/batch
```

### 8.3 Settlement

```
validator_trips ──(nightly 02:00 `settlement:run-daily` cron)──►
  aggregate per device → apply commission → settlement_batches →
  ops approve → mark paid → payout file (CSV today; NACHA/ISO20022
  built behind flag pending bank verification)
```

---

## 9. Staging environment reference

`/var/www/card-stg.hitee.ai/.env` — after any change: `php artisan config:clear`.

| Var | Value on staging | Why it exists |
|---|---|---|
| `APP_ENV` | `prod…` | Laravel environment |
| `APP_DEBUG` | `false` | **Never true outside local** — leaks stack traces/secrets |
| `APP_URL` | `https://card-stg.hitee.ai` | URL generation, mails |
| `CARD_MANAGEMENT_QR_API_URL` | `https://card-stg.hitee.ai/api/v1` | **Baked into validator QR codes.** Must be the *externally reachable* URL — fallback is `APP_URL/api/v1`, which is wrong if APP_URL ever differs |
| `CARD_KEY_PROVIDER` | `lab` | `lab` = in-process envelopes (staging); `service` = Node key-service (production) |
| `CARD_ENVIRONMENT` | `LAB` | Hard gate: `LabKeyStoreProvider` refuses to run in any other value |
| `LAB_KEYSTORE_PATH` | *(default)* `storage/app/keys/hitee-lab-keystore.json` | Encrypted keystore file — copied manually, gitignored |
| `LAB_KEYSTORE_KEK` | 64-hex | Decrypts the keystore. **Not random-per-env** — must be the key minted with the keystore file |
| `CM_WORKSTATION_API_TOKEN` | 64-hex random | Bearer token for all desktop calls. Shared across workstations |
| `CM_VALIDATOR_PROVISIONING_SECRET` | 64-hex random | Required for device re-registration (wipe/reimage) |
| `CM_AUTH_REQUIRED` | *(default true)* | Set `false` only for local dev/tests |
| `KEY_SERVICE_URL` `KEY_SERVICE_TIMEOUT_MS` `KEY_SERVICE_INTERNAL_TOKEN` | unused on staging | Only when `CARD_KEY_PROVIDER=service`; token must equal the Node service's `INTERNAL_SERVICE_TOKEN`, ≥32 chars |
| `CM_WALLET_OPENING_BALANCE` | config default | Opening `BalanceIn` amount auto-posted at issuance |
| `LAB_CITY_CODE` `LAB_ISSUER_CODE` | `9999000000000000` / `0001000000000000` | L1/L2 diversification inputs — changing them changes every card key |
| `QUEUE_CONNECTION` | `database` | needs a `queue:work` systemd unit |
| scheduler | cron `* * * * * php artisan schedule:run` | fires `settlement:run-daily` at 02:00 |

---

## 10. Secrets inventory & rotation

```mermaid
flowchart TB
    subgraph GEN["MINTED ONCE (create-lab-keystore.js)"]
        K1["hitee-lab-keystore.json<br/>+ matching LAB_KEYSTORE_KEK<br/><i>always distributed as a PAIR</i>"]
    end
    subgraph PERENV["GENERATED PER ENVIRONMENT (openssl rand -hex 32)"]
        K2["CM_WORKSTATION_API_TOKEN"]
        K3["CM_VALIDATOR_PROVISIONING_SECRET"]
        K4["KEY_SERVICE_INTERNAL_TOKEN<br/>(only if provider=service)"]
    end
```

| Secret | Rotate how | Blast radius |
|---|---|---|
| Workstation token | `openssl rand -hex 32` → staging `.env` → `config:clear` → update every desktop's Settings | all desktops lose access until updated — instant kill-switch |
| Provisioning secret | same pattern | validators can't re-register until updated |
| KEK + keystore | re-run `create-lab-keystore.js` → copy **both** everywhere → update all `.env`s | **all previously-issued lab cards dead** (keys change) |
| Device token | delete device row → re-register, or send provisioning secret | one device |
| Production KEK | secrets manager / HSM, never `.env` | losing it bricks every issued card — this is why prod uses the isolated service |

**Keystore file care:** `/storage/app/keys/` is gitignored. It is encrypted,
but still key material — `www-data:www-data`, mode `640`, never commit it.

---

## 11. Verification evidence

Everything below was executed, not assumed:

| Check | Result |
|---|---|
| Laravel test suite | **233 passed / 844 assertions** after the change — zero regressions |
| `LabKeyProviderTest` | 4 passed — vendor diversification vectors replayed through a real encrypted keystore inside PHPUnit |
| **Cross-runtime proof** | PHP-produced envelope decrypted by the desktop's **own** `decryptKeyEnvelope()` (bindings, aadHash, expiry all pass); same card's envelope requested from the running Node service → **all 11 diversified keys byte-identical** between PHP and Node |
| Staging live probe | `KeyProviderFactory::make()` on `card-stg` → `ready=true`, `LAB_KEYSTORE_IN_PROCESS`, 11 keys; real `prepareKeyEnvelope` → valid X25519/HKDF/AES-256-GCM envelope with all 11 keyTypes |
| Validator | `flutter test` 33/33 pass (33/33) |
| Node key-service | 50/50 tests pass — auth enforced (401 without token), keystore decrypts with correct KEK |
| Git | secrets, keystores, `.env`, `node_modules`, build output all verified absent from commits |

---

## 12. Troubleshooting runbook

| Symptom | Means | Fix |
|---|---|---|
| `401` on desktop calls | workstation token mismatch | Settings → paste current `CM_WORKSTATION_API_TOKEN` |
| `LAB_KEYSTORE_DECRYPTION_FAILED` | KEK ≠ key that encrypted the file | copy KEK from `key-service/.env`; they ship as a pair |
| readiness OK but ops fail | readiness checks file *structure*, not decryptability | always test a real `prepareKeyEnvelope` (we did) |
| `CARD_NOT_FOUND` on tap | card not in wallet registry | issued post-ADR0018 cards auto-link; pre-existing cards need `POST /v1/cards/register-bridge` once |
| `CARD_NUMBER_MISMATCH` | seeded `card_number` ≠ EF 0005 on card | re-register with the number written at personalization |
| `DEVICE_UNAUTHORIZED` on re-register | device exists; no valid token/secret sent | send `CM_VALIDATOR_PROVISIONING_SECRET` or delete the `cm_validator_devices` row |
| `PSAM_LOST` | PSAM absent/wrong slot | reseat in SAM slot 1; Hardware Test page shows ATR `3B7B…` + serial `000000000001` |
| QR scans but app can't reach API | `CARD_MANAGEMENT_QR_API_URL` wrong/localhost | set the https staging URL, `config:clear`, regenerate QR |
| Trips never sync | device killed → no foreground service | known gap §13; keep app foregrounded for pilot |
| Validator heartbeat absent in admin | apiUrl wrong / untrusted TLS cert / no connectivity | E60 needs publicly-trusted TLS (Let's Encrypt etc.) |

---

## 13. Known gaps → production checklist

**Working now (staging-verified):** issuance → auto-wallet → PSAM auth →
server-side `/validator/tap` debit → trip sync → settlement batches.

| Gap | Why it matters | Target |
|---|---|---|
| Card-side debit `80 70`/`80 72` never hardware-tested | true offline debit path (ADR 0013 Path 2) unproven | pilot |
| No Android foreground service | trip sync dies when app is backgrounded/killed | pilot |
| No NTP sync | device clock is trusted for trip times | pilot |
| Trip AES key never issued | `devices/register` doesn't return `aes_key`; `cm_validator_devices` lacks the column — trips upload plaintext over TLS. **Do not inject keys manually** — server can't decrypt | staging+ |
| `CM_WORKSTATION_API_TOKEN` is one shared secret | no per-workstation revocation | production hardening |
| Release APK is debug-signed | `build.gradle.kts` uses debug key | before fleet install |
| DB engine decision open | MySQL in use; Postgres in old docs | production |
| NACHA/ISO20022 payout files | built, never bank-verified; flag off | production |
| No 100-card closed-loop UAT / 48h soak | field confidence | pilot gate |

**Production provider switch:** `CARD_KEY_PROVIDER=service` + deploy Node
key-service (`ENCRYPTED_FILE_PRODUCTION`, loopback or mTLS, audit on). The
`lab` provider refuses `CARD_ENVIRONMENT=PRODUCTION` by construction.

---

## 14. Appendix: files touched

**Added**
- `app/Services/CardManagement/KeyProvision/{KeyProvider,KeyProviderFactory,LabKeyStoreProvider,RemoteKeyServiceProvider}.php`
- `app/Services/CardManagement/CardWalletProvisioner.php`
- `tests/Feature/CardManagement/LabKeyProviderTest.php`
- `decisions/0018-laravel-in-process-lab-key-provider-and-wallet-autolink.md` *(workspace ADRs)*

**Modified**
- `config/card_management.php` — `key_provider` driver, `key_ids`, wallet opening balance
- `app/Http/Controllers/CardManagement/{Initialization,Wallet,Debit,Issuance,Replacement}Controller.php` — `KeyServiceClient::make()` → `KeyProviderFactory::make()`
- `CardRegistrationBridgeController.php` — delegates to `CardWalletProvisioner`
- `IssuanceController::complete()` — wallet auto-provisioning
- `tests/Feature/CardManagement/IssuanceReplacementReceiptsRecoveryTest.php` — wallet assertions
- `.env.example` — full documentation of every var in §9
- `.gitignore` — `/storage/app/keys/`

**On the staging box** (not in git): keystore at
`storage/app/keys/hitee-lab-keystore.json` (www-data, 640), real secrets in
`.env`, `config:clear` run, live envelope probe passed.
