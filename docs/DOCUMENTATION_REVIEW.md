# Markide Payment Hub: documentation review

Review date: 17 December 2026
Scope: all 12 files in `markide-payment-hub-starter.zip` (about 41 KB, documentation and configuration only)
Original project files: not modified. The ZIP was extracted to a scratch directory.

## How to read this report

Every claim carries one of these tags so you can tell evidence from opinion.

| Tag | Meaning |
|---|---|
| [V] | Verified in this review from an official source that was fetched or returned in search (Paystack docs, Safaricom Buy Goods guide, CBK and Kenya Law texts). |
| [S] | Reported by a secondary source (law firm note, developer blog, news). Reasonable, but confirm before relying on it. |
| [R] | Recalled from general knowledge of Daraja, Paystack or Kenyan practice. Not re-checked in this review. Verify before building on it. |
| [A] | Assumption made because the documents are silent. |
| [Rec] | Recommendation. Opinion, not fact. |

Limits of this review: the Paystack webhook page and the Daraja developer portal could not be fetched directly (bot protection / not provided), so those points rest on search excerpts and are tagged accordingly. Nothing here is legal or tax advice.

---

## 1. Executive summary

**Overall assessment: a competent skeleton, not a specification. Not ready to start payment development. Ready only for a tightly limited foundation scaffold, and only after the decisions below are made.**

The ZIP contains no code, no schema file, no OpenAPI file, no Docker Compose file and no CI configuration. The README layout lists `apps/`, `packages/` and `infrastructure/` folders that do not exist in the archive. Everything described is a plan. Nothing should be treated as implemented.

What the documents do reasonably well: they state sound payment principles (integer minor units, server-side verification, no browser-trusted success, webhook inbox, outbox, append-only ledger, SSRF controls on outbound webhooks) and they are honest that regulation and provider access are unresolved.

What stops them from being enough:

1. **The regulatory question is parked, but the design already depends on its answer.** The Hub would hold tenants' provider secrets, initiate charges and refunds on their behalf, and show hosted checkout pages. Whether that is a regulated payment service in Kenya is unanswered, and a new National Payment System Bill is in draft [S] (finding C-1).
2. **The Paystack and M-Pesa Till plans misread what the provider offers.** Paystack's "M-PESA Till" channel is for collecting *from another business's* Till, not for receiving into a merchant's own Till [V]. A Buy Goods Till has no account-reference field, so the "reference convention" in the manual Till flow cannot work [V]. The Till statement format is undocumented (C-3, C-4).
3. **Multi-tenant webhook handling is not designed.** `POST /webhooks/paystack` carries no tenant or connection identifier, and `.env.example` has one global webhook secret, while ADR-002 says credentials belong to each tenant (C-2).
4. **The financial core is asserted, not specified.** There is no chart of accounts, no posting rules, no state transition table, and the "database constraints prevent double fulfillment" claim is not backed by any listed constraint (C-6, C-8).
5. **Credential custody is under-designed.** The Hub would store merchants' live Paystack secret keys. The docs mention KMS but the only concrete artefact is one static `ENCRYPTION_KEY` (C-5).
6. **The data model contradicts itself on test/live environments** (C-7).
7. **The roadmap has sequencing defects**: the reconciliation review UI is required in Phase 4 but the dashboard is Phase 7; merchant webhooks are needed by the Phase 3 end-to-end test but built in Phase 5; billing is built before a pilot exists (H-14).
8. **There is no product or business document at all.** No requirements, no pricing, no target customer, no competitor view (H-12).

**Readiness by area (direct scoring, 0 = absent, 5 = production-grade spec):**

| Area | Score | Comment |
|---|---|---|
| Product requirements and business model | 1 | Goals list only |
| Multi-tenancy | 2 | Principles correct, mechanism unspecified |
| Architecture | 3 | Sensible shape, missing the hard parts |
| Database | 2 | Entity names and some indexes, no columns for most tables |
| Payment lifecycle | 2 | Status list only |
| Paystack plan | 2 | Generic flow, channel model missing |
| M-Pesa Till reconciliation | 1 | Not feasible as written |
| Daraja plan | 2 | Capability list, no credential or callback design |
| Webhooks and idempotency | 3 | Patterns named, rules missing |
| Ledger and reconciliation | 2 | Rules stated, no chart of accounts |
| Auth, RBAC, API security | 3 | Good checklist, RBAC absent |
| Subscription billing | 1 | Entities only |
| API docs and SDK | 2 | Endpoint list, no spec |
| Testing | 3 | Good scenario table |
| Deployment, DR, monitoring | 1 | Topology sketch only |
| Compliance | 1 | Acknowledged, not analysed |

---

## 2. File-by-file review

### 2.1 `.env.example`

Covered: app and API URLs, Postgres, Redis, JWT secrets, one `ENCRYPTION_KEY`, Paystack test keys and a webhook secret, Daraja sandbox variables, email provider.

Missing: KMS or key-wrapping configuration; object storage (statements and generated documents are in the architecture); error tracking and tracing endpoints; CORS origins, cookie and CSRF settings; trusted proxy setting; rate-limit settings; SMS provider; a live-mode gate flag; the Hub's own provider credentials for billing its tenants (distinct from tenant credentials); a public callback base for Paystack; queue concurrency; log level.

Needs correction: one global set of Paystack and Daraja variables contradicts ADR-002 (tenant-owned connections). State that these are development or platform-owned credentials only. `PAYSTACK_WEBHOOK_SECRET` as a single value conflicts with Paystack's newer scheme of separate test and live signing secrets [V, search excerpt of Paystack v2 webhook docs]. `ENCRYPTION_KEY` as one static key contradicts SECURITY.md and DEVELOPMENT.md section 2, which both say not to rely on it.

Improve: generate this file from a typed config schema so `.env.example`, DEVELOPMENT.md and the code cannot drift. DEVELOPMENT.md currently pastes a second copy of the same block with different placeholder values.

### 2.2 `.gitignore`

Covered: dependencies, build output, `.env` files with the example exempted, logs, editor folders.

Missing: `*.pem`, `*.key`, `*.p12`; `*.tfstate` and `.terraform/`; upload and statement folders; real CSV fixtures; `.turbo/` or `.nx/` depending on the monorepo tool; `tmp/`.

Needs correction: `.prisma/` at repo root is mostly irrelevant (the Prisma client normally lives under `node_modules`). Prisma migrations must be committed, so make sure no pattern ever hides `prisma/migrations`.

Improve [Rec]: add a rule and a pre-commit secret scan. Real M-Pesa statement exports contain customer phone numbers, and a developer committing one as a test fixture is a realistic data-protection incident.

### 2.3 `README.md`

Covered: product boundary statement, goals, technology table, repository layout, core concepts, ten development principles, documentation index, status caveat.

Missing: target customer and use cases; pricing; explicit non-goals in the README itself; supported currencies and countries (the docs implicitly mean KES only, never stated); licence and ownership; the legal entity operating the service; real setup commands.

Needs correction: the layout omits `apps/worker` and any checkout app although ARCHITECTURE.md and ADR-001 require worker processes and a public checkout. `docker compose up -d postgres redis` refers to a file that is not in the archive. "Render initially" is stated without checking it against the KMS, Redis durability, region and data-protection needs elsewhere in the docs (H-8, H-10). Principle 10 (strict test/live separation) cannot be met by the current data model (C-7). Goal 5 ("subscription billing for merchants' own products") is a large scope item that the roadmap defers and the README presents as a goal.

Improve: add a one-paragraph MVP definition and a "what this is not" list.

### 2.4 `docs/ARCHITECTURE.md`

Covered: modular monolith, request flow, 16 backend modules, provider adapter interface with capabilities, payment states, reliability patterns (idempotency, inbox, outbox, retries, reconciliation, concurrency), tenant isolation rules, deployment topology.

Missing: sequence diagrams for each provider flow; the manual Till flow (absent from the request flow diagram); where adapters physically live (`packages/provider-contracts` versus an API module); the checkout application and its separate origin; the worker application; how tenant context is established for webhooks, workers and API-key requests; Redis durability and eviction policy; job scheduler leader election; failure modes (provider timeout after charge is accepted, DB failover, queue loss); rate limiting design; caching; configuration of environments.

Needs correction: the `PaymentProvider` interface has `initialize`, `verify`, `parseWebhook`, `refund?`. It has no `queryStatus` separate from `verify`, no `cancel`, no `getSettlement`, no `listTransactions` for reconciliation, and no way to express Paystack's multi-step Charge API responses (pending offline, PIN or OTP prompts) [V, Paystack M-PESA page shows a `pay_offline` status and a 180 second window]. A capability flag list (`supportsStkPush` and so on) is named but never populated with verified values. The payment state list mixes payment states with refund states (`PARTIALLY_REFUNDED`, `REFUNDED`) and has no dispute or manual-review state (H-2). Using both an outbox table and BullMQ gives two queues with two durability models (M-1).

Improve: add the missing diagrams and an explicit "source of truth" table (what the database owns, what Redis may lose, what the provider owns).

### 2.5 `docs/DATABASE.md`

Covered: conventions (UUIDs, UTC, BigInt minor units, append-only journal), about 35 entity names, an 11-row constraint table, payment and attempt field lists, ledger rules, data-protection points, migration policy.

Missing: column definitions for almost every table; an ER diagram; an `Environment` entity; roles and permissions tables; invitation, password reset, email verification and MFA tables; an idempotency record table; a table for webhook endpoint secrets with rotation; a source-file table for statement imports; reconciliation match decisions with approver; disputes; receipts and tax invoices; usage records; notification log; data-subject requests; platform admin accounts. See section 5.

Needs correction: `Project` index on `(tenantId, environment)` implies environment is a column on Project, while README defines Environment as a child concept of Project (C-7). The constraint table lacks the two constraints the whole payment integrity story depends on: unique provider transaction reference per connection on `PaymentAttempt`, and at most one succeeded attempt per payment (C-8). `ProviderEvent` uniqueness applies only "when provider supplies stable ID", which silently disables deduplication otherwise (H-15). "UTC timestamps" ignores that M-Pesa statements and Daraja timestamps are in East Africa Time [R] (M-2).

Improve: write the schema in Prisma now, even as a draft, so the docs and the schema are checked against each other.

### 2.6 `docs/API.md`

Covered: versioning, bearer API keys and `Idempotency-Key`, response envelope, endpoint groups, payment creation example, pagination, outgoing webhook signing, behaviour rules.

Missing: error code catalogue and HTTP status mapping; rate limit headers and `Retry-After`; idempotency semantics (below); webhook event type catalogue and payload schema; API key scopes list; endpoints in section 5; pagination parameter names; request size limits; CORS policy for publishable keys; OpenAPI file; SDK generation approach; deprecation policy.

Needs correction: the example sends `"reference": "ORDER-1001"` but the text says the server stores it as `merchantReference`. Rename the field in the example. The example forces the caller to choose `provider` and `channel`, which undercuts the "unified, provider-neutral API" goal, and there is no routing or fallback concept. Public endpoints `/checkout/:slug/pay` and `/checkout/:slug/status` have no abuse protection specified (H-6). `POST /webhooks/paystack` and the two Daraja webhook routes carry no tenant or connection identifier (C-2). The Daraja C2B path contains the word "mpesa"; Daraja's URL registration reportedly rejects URLs containing certain keywords including "mpesa" [R, verify on the Daraja portal] (H-1).

Improve: write `openapi.yaml` first and generate the endpoint list from it.

### 2.7 `docs/PROVIDER-INTEGRATIONS.md`

Covered: capability-registry idea, Paystack flow in 11 steps, manual Till flow, CSV import safeguards, Daraja capability list and STK and C2B flows, normalised result, go-live checklist.

Missing: any Paystack channel detail (the document defers to "official documentation"); which Paystack integration mode the Hub uses (hosted Checkout, Popup or Charge API); Paystack statuses and how each maps to Hub states; settlement and fees data; Paystack refund and subscription behaviour; Safaricom sandbox limits; Daraja per-tenant onboarding; who holds Daraja credentials; Till statement columns; time zones; matching algorithm; late, short and over payments; callback authentication per provider.

Needs correction: see C-3, C-4, H-1 and section 4.3. The headline errors are the Till reference convention, the Paystack Till channel, and the assumption of a single Initialize-then-redirect flow.

Improve: split into one file per provider, each with a dated "verified facts" table and an "unverified assumptions" table.

### 2.8 `docs/SECURITY.md`

Covered: sessions and MFA, tenant isolation, secrets, payment integrity, webhook security including a strong SSRF section, data handling, infrastructure, audit events, incident categories, release gates.

Missing: a vulnerability disclosure policy and contact (a SECURITY.md normally has one); threat model; password hashing algorithm and policy; where the browser keeps tokens (a token in `localStorage` is an XSS exposure); CSRF and CORS; Content Security Policy for dashboard and checkout; API key format, entropy, prefix and optional IP allowlisting; key rotation overlap periods; step-up authentication and four-eyes approval for refunds, provider credential changes and reconciliation overrides; platform administrator and support access to tenant data (impersonation, break-glass, logging); PCI DSS scoping; SBOM and dependency pinning; penetration test cadence; log PII classification.

Needs correction: MFA is "mandatory for platform administrators and recommended/required for tenant owners". Decide. "Add PostgreSQL Row-Level Security where practical" is too soft for a system whose first principle is tenant isolation (H-7).

Improve: add a short STRIDE threat model per trust boundary: merchant server, customer browser, provider callbacks, Hub operators, tenant staff.

### 2.9 `docs/ROADMAP.md`

Covered: nine phases with exit criteria, deferred feature list.

Missing: estimates, team size, budget, MVP line, pilot definition and success criteria, rollback criteria, provider approval lead times.

Needs correction: see H-14 and section 8. The deferred-features list is good and should be kept.

### 2.10 `docs/DEVELOPMENT.md`

Covered: local services, env variables, NestJS and Angular folder structures, code quality rules, workflow.

Missing: the monorepo tool and package manager decision, version pins, scripts, CI pipeline, branching and review rules, how to run provider simulators, how to expose a local callback URL to Daraja or Paystack (a tunnel tool), seed data rules.

Needs correction: the NestJS tree has no `worker` entry point and no `checkout` app. The 150-line file guideline is fine but "where practical" should become a lint rule if you want it enforced. Env block duplicates `.env.example`.

### 2.11 `docs/TESTING.md`

Covered: unit, integration and end-to-end layers, a 15-row mandatory payment scenario table, load and resilience measures, release acceptance gates.

Missing: provider simulator specification (the roadmap relies on a "simulated provider" in Phase 2); contract tests against Paystack test mode and Daraja sandbox, with their known limits (the Daraja sandbox uses a shared test shortcode [S]); coverage targets; property-based tests for the ledger (every posted transaction balances); concurrency tests beyond the one "two simultaneous verify calls" row; clock-skew and replay tests for the newer Paystack timestamped signature [V, search excerpt]; fuzzing of CSV import; security tests (SSRF suite, IDOR suite); accessibility tests; restore-drill automation.

Needs correction: end-to-end step 7 ("confirm merchant webhook delivery") needs outbound webhooks, which the roadmap schedules after the phases that run this test (H-14).

### 2.12 `docs/DECISIONS.md`

Covered: eight ADRs, in a clear format.

Missing: alternatives considered and consequences for every ADR; ADRs for queue technology (BullMQ and Redis versus a Postgres-backed queue), key management, environment model, RLS strategy, Paystack integration mode, checkout origin, token storage, ledger purpose, ID format, hosting region, pagination.

Needs correction: ADR-002 says "reduced risk of pooling third-party collections through a personal account", an odd phrase for a decision log. State the actual rule: Markide never receives merchant funds in any account it controls. ADR-008 is marked "Review required before live operation" but its content is already a design constraint; it needs an owner, a deadline and a named outcome.

---

## 3. Critical gaps

### Critical: resolve before implementation or live payments

**C-1. Regulatory perimeter is undecided but the design assumes an answer.**
The Hub would store tenants' provider credentials, initiate charges and refunds, host checkout and process provider callbacks. Under the current Kenyan framework, carrying on payment service business without CBK authorisation is prohibited (NPS Act 2011, s.12) [S, cited by a law-firm summary of the Act; the Regulations text on Kenya Law confirms the authorisation requirement and categories] [V for Regulations text]. An electronic retail payment service provider needs KES 5,000,000 core capital, a KES 5,000 application fee and a KES 100,000 authorisation fee [S, two law-firm sources]. Separately, the Treasury and CBK published a draft National Payment System Bill, 2026 that would replace the 2011 Act, with 10 licence categories including payment initiation service providers and higher capital, and a consultation that closed on 9 October 2026 [S]. Reported draft capital figures include KES 10 million for payment gateways [S]. Whether the draft has advanced since is not verified here.
Why it matters: if orchestration counts as a regulated activity, building first and asking later can strand the whole project, and the first live pilot could be an unlicensed activity.
Action [Rec]: obtain a written opinion from a Kenyan fintech lawyer on the exact model, and send a documented enquiry to CBK's National Payments System department. Treat "launch only after that opinion" as a hard gate, not a Phase 8 item.

**C-2. Multi-tenant callback routing and authentication is undefined.**
A webhook must be verified with the secret of the tenant connection it belongs to, but the Hub cannot know which secret to use until it knows which connection sent it. Routes have no identifier. The env file has one secret. Paystack's newer scheme also uses separate test and live signing secrets with a timestamp and a 300 second tolerance [V, search excerpt]; the older header uses HMAC-SHA512 of the raw body with the secret key and is marked deprecated [V]. Each tenant also has to configure the webhook URL in their own Paystack dashboard (a manual onboarding step that no document mentions).
Action [Rec]: route as `/v1/hooks/paystack/{connectionPublicId}`, look up the connection, verify with that connection's secrets, support both signature headers during the transition, and write the tenant onboarding steps.

**C-3. The Paystack M-PESA model is wrong or absent.**
Paystack documents three M-PESA flows, all using the `mobile_money` object with currency KES [V]. STK push returns `pay_offline` and the customer has 180 seconds [V]. Offline payment makes the customer pay to Paystack's Paybill with a generated account reference, and a wrong amount makes it fail [V]. The `mptill` provider is for collecting from *another business's* Till number [V]. None of this is in PROVIDER-INTEGRATIONS.md, and the flow there (initialize, authorization URL, redirect) describes hosted Checkout only. STK in a Hub-owned checkout page needs the Charge API [V]. Paystack's documented rule is to wait for `charge.success` before fulfilling [V].
Action [Rec]: model Paystack channels as distinct capabilities (`mpesa_stk`, `mpesa_offline_paybill`, `mpesa_till_b2b`, `card`, `pesalink`, and so on). Decide Checkout versus Charge API per channel (see H-6 for the PCI angle). Never map the Hub's "manual Till" onto Paystack's `mptill`.

**C-4. Manual Till reconciliation is not feasible as specified.**
Safaricom's Buy Goods guide says the paying customer does not need a unique account number [V], so there is no reference field to carry the Hub's payment reference. The doc's "optional account/reference convention" belongs to Paybill, not Till. Matching therefore rests on amount, time window and the customer's phone number, which is ambiguous when two customers pay the same amount close together. Statements can be exported from the M-PESA organisation portal for up to six months back, by operators, managers or auditors [V], but the guide does not say which columns or file format the export has [V, absence]. The Business App is view-only for Buy Goods [V]. The customer-submitted receipt code is useful as a matching hint, as the doc already says.
Action [Rec]: obtain real sample exports from at least two merchants (with customer numbers masked) before designing the importer. Define a match score and a rule that ambiguous matches never auto-confirm. Tell merchants to give the Hub's uploader only an auditor-level export, and never ask for portal credentials or OTPs (write this into the product rules). Offer Paybill, Paystack STK or Daraja as the upgrade path when merchants outgrow manual matching.

**C-5. Credential custody is under-designed.**
The Hub would hold live Paystack secret keys and Daraja consumer secrets and passkeys for many merchants. The documents say "envelope encryption or managed KMS" while the only concrete artefact is `ENCRYPTION_KEY`. Render, the stated initial host, does not provide a KMS [R], so an external KMS (cloud provider or Vault) must be chosen. Paystack secret keys are commonly full-privilege, so a leak may allow refunds and possibly transfers on the merchant's account [R, check whether Paystack offers restricted keys and tell merchants to keep transfers protected].
Action [Rec]: choose the KMS now; use per-tenant data keys with a key version column; define rotation and an emergency revoke-all; require step-up authentication and approval thresholds for refunds; give platform staff no path to read decrypted credentials.

**C-6. The ledger has no defined purpose, accounts or posting rules.**
The product boundary says the Hub does not hold or settle funds. DATABASE.md then describes a double-entry ledger tracking gross collection, net settlement and fees. Both can be true only if the ledger is a memo record of the merchant's receivables at the provider, not Markide's liabilities. That distinction, the chart of accounts, per-event posting rules, fee recognition (Paystack fees may only be known after verification or settlement) and refund posting are all missing. Nothing at database level enforces "debits equal credits" or "no update or delete".
Action [Rec]: write LEDGER.md. Name it a collections memo ledger. Enforce balance with a deferred constraint trigger or a posting function, and remove UPDATE and DELETE privileges from the application role on journal tables. Keep Markide's own revenue in accounting software, not in this ledger.

**C-7. Environment model is inconsistent.**
README says a Project has Environments. DATABASE.md indexes `(tenantId, environment)` on Project, implying one project per environment. API keys are `sk_test_` and `sk_live_`. Provider connections belong to "tenant and environment". Without a defined `Environment` entity and composite foreign keys, a payment can reference a live connection and a test project at once.
Action [Rec]: add `Environment(id, projectId, type)`. Put `environmentId` on ApiKey, ProviderConnection, Payment and WebhookEndpoint, and enforce consistency with composite foreign keys. Decide whether test and live are separate deployments or one deployment with isolation (ARCHITECTURE.md allows either).

**C-8. Payment integrity constraints are claimed but not specified.**
ARCHITECTURE.md and SECURITY.md both say database constraints prevent double fulfilment. The constraint table has no such constraint.
Action [Rec], minimum set:
- Unique `(providerConnectionId, providerReference)` on PaymentAttempt.
- Partial unique index allowing one `SUCCEEDED` attempt per payment.
- Transition table enforced in one domain service, and a guarded update (`UPDATE ... WHERE status = expected`) with row-count check.
- Unique `(tenantId, projectId, environmentId, idempotencyKey)` plus a stored request fingerprint.

### High: resolve before production

**H-1. Daraja credential, callback and onboarding model.** Each merchant must go live on Daraja with their own shortcode: the go-live form asks for the shortcode and an M-PESA portal username, and Safaricom emails the STK passkey [S, developer guides]. Go-live requires a live Till or Paybill with a Business Administrator or Manager operator [S]. STK for Tills uses transaction type `CustomerBuyGoodsOnline`, with the Head Office or Store number as the business shortcode and the Till number as the receiving party [S]. Not covered in the docs: that tenants must hand the Hub their consumer key, secret and passkey; whether Safaricom's terms allow a third-party platform to hold them (unverified, and the Buy Goods guide says integration should go through "a qualified integrating company" [V]); that a shortcode normally has one registered C2B confirmation URL, so a merchant already integrated with a POS cannot simply add the Hub [R]; keyword restrictions on registered URLs [R]; that Daraja callbacks are not signed [R], so authentication needs per-attempt unguessable callback tokens, source-IP checks and a confirming STK Query or transaction status call; C2B version differences, including hashed phone numbers [R]. All items tagged [R] need checking on the Daraja portal before design.

**H-2. Payment and attempt state machine is incomplete.** Define each state, each allowed transition and its trigger. Missing cases: provider `pending`, `abandoned` or `reversed` mappings; payment arriving after expiry; short and over payment on Till and Paybill; multiple receipts for one payment; refund as its own entity with its own states; dispute or chargeback; manual review; admin override with audit.

**H-3. Idempotency semantics.** Specify: key length and charset; TTL; request fingerprint stored with the key; same key and different body returns 409; same key while the first request is in flight returns 409 or waits; stored response replayed byte for byte; which endpoints require it (payments, refunds, invoices, subscriptions, payment links).

**H-4. RBAC undefined.** No role names, no permission matrix, no platform-versus-tenant separation, no scope list for API keys, no rule for invitations or ownership transfer, no support-staff access model.

**H-5. Authentication and session specifics.** Choose password hashing (argon2id is the usual choice [Rec]), account enumeration protection, token storage (httpOnly cookies with CSRF protection preferred over `localStorage` [Rec]), refresh rotation and reuse detection details, MFA factors and recovery, session list and revoke.

**H-6. Hosted checkout abuse, origin and card scope.** An unauthenticated "pay" endpoint that triggers STK prompts lets an attacker spam any phone number with payment prompts, which harms victims and can get a merchant's shortcode throttled or flagged [A]. Add per-phone, per-IP and per-payment rate limits, bot protection and attempt caps. Serve checkout from a separate origin with its own CSP so a dashboard XSS cannot touch it. For cards, use Paystack's hosted Checkout or Popup only; sending card data through the Hub to Paystack's Charge API would put the Hub in a much heavier PCI DSS scope [R, confirm with Paystack's integration terms and a PCI assessor]. Write this as an ADR.

**H-7. Tenant isolation mechanics.** Prisma has no built-in row-level security session variable. A workable pattern is a per-request transaction that sets a session variable, with RLS policies reading it, and care with connection pooling in transaction mode [R]. API key lookup must happen before tenant context exists, so it needs a dedicated non-RLS path. BullMQ payloads, Redis keys and object storage paths also need tenant scoping and tests.

**H-8. Data protection and hosting.** The Data Protection Act 2019 and its 2021 regulations apply. Points to confirm with counsel:
- Registration with the Office of the Data Protection Commissioner as controller and as processor; the 2021 Registration Regulations set the threshold and make processing after lapse of registration an offence [S].
- 72 hour notification to the ODPC for breaches posing real risk [S].
- Data Protection Impact Assessment duties (Part VIII of the General Regulations lists activities requiring one) [V for the table of contents].
- Cross-border transfer rules, and the ODPC's cross-border guidance notes issued September 2026 [S].
- Statutory localisation (s.50 and regulation 26) targets specified strategic processing such as civil registration, elections, public finance systems, protected systems, basic education and primary or secondary health care [S]; payments are not in that summary, but confirm. CBK outsourcing guidelines treat moving payment processing to cloud as material outsourcing for institutions it supervises [S]; ask counsel whether that reaches Markide or its merchants.
- Render's regions are, as far as I know, in the US, Europe and Singapore, none in Kenya [R]. Pick a region deliberately and document the transfer basis.
- A data processing agreement template for merchants, a retention schedule, and handling for data subject requests are all missing.

**H-9. Tax and invoicing.** The Invoices module and the Hub's own SaaS billing both produce invoices. Kenyan VAT, the KRA eTIMS electronic invoicing regime and excise duty on certain payment fees may apply [R, none verified in this review]. Decide whose compliance each invoice is (the merchant's for their customers, Markide's for its subscriptions), and whether the module issues eTIMS-compliant documents or only records externally issued ones. Get a tax adviser's view before Phase 5.

**H-10. Deployment, backup and recovery.** There is no CI/CD, infrastructure as code, environment list, migration-run strategy, worker draining procedure, RPO or RTO, restore drill procedure, or Redis persistence configuration. Queue data must survive restarts: Redis needs persistence and a no-eviction policy for BullMQ [R]. The archive lacks the `infrastructure/` folder the README lists. Static outbound IP availability should be checked because merchants or Safaricom may need allowlisting [R].

**H-11. Observability.** "Structured logs, metrics, tracing, error monitoring" is a category, not a plan. Define payment-specific alerts: webhook failure rate, signature failures, pending-too-long payments, outbox lag, dead-letter growth, reconciliation unmatched age, provider latency and error rate, spike in STK requests per phone number. Write the incident runbooks that SECURITY.md section 8 says must exist.

**H-12. No product or business documentation.** There is no PRD, persona, pricing, unit economics or competitor analysis. If the Hub never touches funds, its revenue is only subscriptions (the fees on Till collections are paid by the merchant to Safaricom: 0.55% capped at KES 200 per transaction, free at KES 200 or less [V, Safaricom Buy Goods guide, 2024 edition]). Merchants can already use Paystack directly. The product needs a stated reason to be paid for.

**H-13. Provider terms and merchant onboarding.** Confirm in writing that Paystack permits a third-party platform to hold and use a merchant's keys, and that Safaricom permits the same for Daraja credentials. Check Paystack's restricted business categories and write an acceptable use policy so Markide does not onboard merchants that providers prohibit.

**H-14. Roadmap sequencing defects.**
- Phase 4's exit criterion includes an unmatched-payment review workflow, but the dashboard and reconciliation workspace are Phase 7.
- TESTING.md end-to-end flow needs merchant webhooks (Phase 5) in Phase 3.
- Hosted checkout appears in both Phase 3 and Phase 5.
- Legal review sits in Phase 0 and again in Phase 8, with no owner or gate between them.
- SaaS billing (Phase 6) is built before any pilot exists. Bill the first merchants by hand.
- Daraja is bundled with manual Till in Phase 4 although Daraja depends on per-tenant approvals and unresolved questions in H-1.

**H-15. Webhook inbox deduplication keys.** Define per provider how a stable event identity is derived. Paystack events may carry no event ID separate from the transaction data [R, verify]. Daraja STK callbacks carry request identifiers and C2B carries a transaction ID [R]. Where none exists, use a hash of the raw body plus provider event type, and fall back to verify-before-apply so a replay cannot change state.

### Medium: resolve during development

- **M-1.** Outbox plus BullMQ means two durability systems. Consider a Postgres-backed queue for the modular monolith, or document why Redis is needed. Define how scheduled jobs run once across multiple instances.
- **M-2.** Time zones and amounts: Safaricom and Daraja times are East Africa Time [R]; reports need `Africa/Nairobi` day boundaries. STK amounts are whole shillings [S] while the Hub stores cents, so reject fractional M-PESA amounts. Document per-channel minimum and maximum limits after checking each provider.
- **M-3.** API spec gaps listed in section 5.
- **M-4.** Pick monorepo tooling and package manager; add the worker and checkout apps to the layout; add the Compose file.
- **M-5.** SMS provider and sender ID registration are undecided although the notifications module sends SMS.
- **M-6.** Testing gaps in section 2.11.
- **M-7.** `.env.example` and `.gitignore` gaps in sections 2.1 and 2.2.
- **M-8.** Settlement and fee reconciliation against Paystack settlement data and M-PESA statements is mentioned but not designed. Reports and exports have no spec.
- **M-9.** Subscription lifecycle details: trials, proration, dunning schedule, grace period, and what happens to a tenant's live callbacks and data when their subscription lapses. The recommended rule is never to drop incoming provider callbacks for an unpaid tenant [Rec].
- **M-10.** Growth and retention: partition or archive `ProviderEvent`, `AuditLog`, `WebhookDelivery`, `LedgerEntry`. Retention periods for financial records need a legal answer (tax and AML record-keeping versus erasure rights).
- **M-11.** OpenAPI-first workflow, SDK generator choice, sample apps, Postman collection.
- **M-12.** Missing ADRs listed in section 2.12.

### Low: future improvements

- **L-1.** Split payments exist at Paystack [V, listed in its navigation] but marketplace settlement stays deferred, correctly.
- **L-2.** Other Paystack Kenya channels (cards, Airtel Money, PesaLink, Apple Pay, Google Pay) appear in Paystack's navigation [V]; add them after M-PESA is stable.
- **L-3.** Swahili localisation, accessibility audit, white-label checkout, custom domains, public status page, PHP and mobile SDKs, e-commerce plugins.
- **L-4.** Naming clean-up (`reference` versus `merchantReference`), UUID version choice (time-ordered IDs help indexes), consistent glossary.

---

## 4. Architecture review

### 4.1 Cross-document consistency check

| Check | Result |
|---|---|
| README layout versus ARCHITECTURE modules versus DEVELOPMENT trees | Inconsistent. Worker and checkout apps are required by the architecture but absent from both layouts. |
| README Environment concept versus DATABASE Project index | Inconsistent (C-7). |
| ADR-002 tenant-owned credentials versus `.env.example` global provider keys | Inconsistent for production. Fine for local development if labelled. |
| "Hub does not hold funds" versus ledger with settlement and fees | Needs clarification (C-6). |
| API provider-neutral goal versus `provider` field required on payment creation | Weak. No routing design. |
| TESTING end-to-end flow versus ROADMAP phase order | Inconsistent (H-14). |
| SECURITY "RLS where practical" versus README principle 1 | Soft versus absolute. Decide. |
| ARCHITECTURE "separate deployments or isolated environments" versus single connection model | Undecided. |
| DATABASE integrity claims versus constraint table | Claims not backed (C-8). |
| PROVIDER-INTEGRATIONS manual Till "reference convention" versus Safaricom Buy Goods | Not possible for Till (C-4). |
| DEVELOPMENT env block versus `.env.example` | Duplicated, will drift. |

Verdict: the documents agree on principles and disagree on mechanisms. That is a normal state for a starter spec, and it is exactly why mechanisms need to be written down before code.

### 4.2 Missing components

- Checkout application on its own origin.
- Worker application, and a scheduler with single-run guarantees.
- Provider simulator (a real component with a spec, since Phase 2 depends on it).
- Secrets and key management service boundary (KMS client, key versioning).
- Idempotency service and storage.
- Rate limiting and abuse control layer, including for public checkout.
- Statement ingestion pipeline (upload, virus scan, hash, parse, store, retention).
- Notification provider integrations (email and SMS) with delivery logs.
- Tax invoice service or integration point (H-9).
- Admin and support tooling with audited access.
- Observability stack and alert routing.
- Backup, restore and disaster recovery tooling.
- CI/CD pipeline and infrastructure as code.

### 4.3 Provider integration assessment

**Paystack (Kenya)**

| Item | Status |
|---|---|
| M-PESA via `mobile_money` in KES; flows: STK push, offline Paybill, Till (B2B) | [V] |
| STK returns `pay_offline`; customer has 180 seconds; verify afterwards | [V] |
| Offline pays to Paystack's Paybill; wrong amount fails | [V] |
| `mptill` collects from another business's Till | [V] |
| Wait for `charge.success` webhook before fulfilment | [V] |
| Checkout (hosted, all channels) and Charge API (own UI) both exist | [V] |
| Webhooks preferred; verify endpoint kept as fallback | [V] |
| Newer `Paystack-Signature` header: timestamp, key IDs, HMAC-SHA512 over `t.body`, separate test and live signing secrets, 300 second tolerance; old `X-Paystack-Signature` deprecated | [V, search excerpt of Paystack's webhook page] |
| Three published webhook source IPs | [V, older Paystack docs page; check whether still current] |
| Amount unit for KES (subunits) and per-channel limits | Not verified. Paystack's examples show amounts such as 300, 1000 and 10000 without stating the unit. Check before writing money code. |
| Refund, subscription and settlement APIs for Kenya | Not verified. Documents defer to Paystack's pages. |
| Test mode behaviour for M-PESA in Kenya | Not verified. Needed to decide Phase 3 test strategy. |

Plan assessment: adequate as a skeleton, wrong on channel modelling (C-3), silent on webhook routing (C-2), and silent on which integration mode applies per channel (H-6). Paystack is the right first provider because it gives hosted checkout, STK, cards and a documented webhook model without needing the tenant to complete Safaricom approvals.

**M-Pesa Till (manual reconciliation)**

Verified from Safaricom's Buy Goods guide (2024 edition, retrieved 17 December 2026) [V]:
- Buy Goods suits retail-style businesses; the payer does not need an account number.
- Till, Store, Head Office, Notification and Nominated numbers are distinct concepts; a Till row in a Daraja setup needs the right one.
- Portal roles: Administrator, Web Operator, Manager, Auditor. Only Safaricom creates or closes Administrator accounts.
- Statements: exportable from the organisation portal, up to six months of history, by operator, manager or auditor; export format options exist but the guide does not list them.
- The Business App is view-only for Buy Goods.
- Withdrawals to bank: Manager only; amount above KES 5,000 for the portal route described; no approval step.
- Reversals: operator initiates, manager approves.
- Tariff: maximum 0.55% and not more than KES 200 per transaction; collections of KES 200 and below free; no customer charge except at fuel stations.
- API integration: "liaise with a qualified integrating company" or contact Safaricom API support.

Plan assessment: the idea (manual Till first, reconciled against a trusted statement) is the right fallback and ADR-004 is correct that a Till does not imply API access. The implementation is not yet feasible (C-4). Add: duplicate import detection by file hash and by receipt number (the docs have this); a match score; handling of reversals (a completed payment can later be reversed at the Till, which must reverse the Hub's record); a rule that an import can never retroactively change a payment already reported as succeeded without a visible reversal entry.

**Safaricom Daraja**

Mostly [S] or [R] in this review, because the Daraja portal documents were not retrievable. Treat every Daraja statement here as a checklist for a portal read-through:
- STK Push (M-Pesa Express) uses `CustomerPayBillOnline` for Paybill and `CustomerBuyGoodsOnline` for Till; amounts are whole numbers; the API is asynchronous [S].
- Go-live is per shortcode, needs a live Till or Paybill with an administrator or manager operator, and emails the passkey [S].
- Sandbox uses a shared test shortcode (174379) [S].
- Callback authenticity, URL keyword limits, one-URL-per-shortcode for C2B, hashed phone numbers in newer C2B versions [R].

Plan assessment: capability list is sensible. The plan lacks the per-tenant credential model, the callback authentication approach and the coexistence problem with merchants' existing integrations (H-1). Keep Daraja out of the first pilot (section 8).

### 4.4 Recommended architecture changes

1. Add `Environment` and composite foreign keys (C-7).
2. Put connection identifiers in webhook URLs (C-2).
3. Decide KMS and per-tenant data keys (C-5).
4. Separate checkout origin and app (H-6).
5. Write the ledger as a memo ledger with enforced invariants (C-6).
6. Reconsider Redis as a source of durable job state (M-1). If BullMQ stays, treat the outbox table as the source of truth and make consumers idempotent.
7. Make RLS mandatory, not optional, and test it (H-7).
8. Make provider routing explicit: either the merchant chooses (document it) or the Hub routes by rules (design it).
9. Add a provider simulator package to the layout and the roadmap.

---

## 5. Database and API review

### 5.1 Missing tables

| Table | Purpose |
|---|---|
| `Environment` | Test and live scope under a project (C-7). |
| `Role`, `Permission`, `MembershipRole` or an enum with a matrix | RBAC (H-4). |
| `Invitation` | Team invites with expiry and role. |
| `PasswordResetToken`, `EmailVerification` | Account recovery with hashed tokens. |
| `MfaFactor`, `MfaRecoveryCode` | MFA enrolment. |
| `IdempotencyRecord` | Key, scope, request fingerprint, response snapshot, expiry (H-3). |
| `ProviderCredential` | Ciphertext, key version, rotation timestamps, separate from `ProviderConnection` metadata. |
| `WebhookEndpointSecret` | Multiple active secrets per endpoint for rotation overlap. |
| `ProviderWebhookRegistration` | Public connection ID in callback URL, verification state, last event seen. |
| `StatementFile` | Storage key, SHA-256, uploader, size, status, retention date. |
| `ReconciliationMatch` | Candidate, score, decision, decider, reason. |
| `Dispute` | Chargebacks and Till reversal disputes. |
| `Receipt` / `TaxDocument` | Customer receipts and tax invoice references (H-9). |
| `UsageRecord` | Metering for plan limits. |
| `NotificationLog` | Email and SMS delivery state. |
| `DataSubjectRequest` | Access, correction, erasure requests (H-8). |
| `PlatformUser` or `platformRole` | Hub operators, distinct from tenant users. |
| `AllowedOrigin` / `ReturnUrlAllowlist` | Return and callback URL allowlist per project (API.md requires it, no table exists). |

### 5.2 Missing or weak fields and constraints

- `Payment`: `environmentId`; `merchantReference`; `expiresAt`; `amountPaid` and `amountRefunded` (partial payments); `failureReason`; unique `(tenantId, projectId, environmentId, merchantReference)` if merchants rely on it; check `amount > 0`; currency from an enum or lookup.
- `PaymentAttempt`: unique `(providerConnectionId, providerReference)`; `channel` enum; `idempotency` or `requestId` for the provider call; provider status raw and mapped; partial unique index for one `SUCCEEDED` per payment (C-8).
- `ProviderEvent`: `rawBodyHash`, `signatureValid`, `receivedAt`, `processedAt`, `payloadRedacted`, retention date; dedupe key derivation per provider (H-15).
- `Refund`: initiator, approver, provider reference, status, unique provider reference, amount check against payment remainder.
- `LedgerEntry`: `direction`, `amount` positive, `currency`, `accountId`, `transactionId`; no update or delete privilege; deferred balance check (C-6).
- `ApiKey`: `environmentId`, prefix, hash, scopes, last used time, expiry, revoked time, optional IP allowlist.
- `ProviderConnection`: `environmentId`, provider enum, status, `credentialKeyVersion`, public connection ID for callback URLs, verified-at timestamps.
- `WebhookEndpoint`: URL, status, event filter, failure counters, disabled-at; SSRF validation result at save time and again at delivery.
- `Subscription`: `currency`, `trialEndsAt`, `currentPeriodEnd`, `cancelAtPeriodEnd`, dunning state, grace end.
- `AuditLog`: actor type (user, API key, platform operator, system), IP, user agent, before and after summary, request ID; insert-only privileges.
- All tenant-owned tables: `tenantId` and an index beginning with it; RLS policy.
- `Customer`: unique `(tenantId, externalId)` if used; minimisation rules; hashed phone for matching where possible.
- Indexes missing from the table: Payment `(tenantId, projectId, merchantReference)`; Outbox `(status, availableAt)`; ReconciliationItem lookups by amount, time and phone hash; WebhookDelivery `(status, nextAttemptAt)`.
- Partitioning plan for high-growth tables (M-10).

### 5.3 Missing endpoints

- Tenant members: invite, accept, change role, remove, transfer ownership.
- Password reset, email verify, MFA enrol and verify, session list and revoke.
- API keys: roll, update scopes, last used.
- Customers: create, get, list, delete or anonymise.
- Payments: cancel, get ledger view, resend instructions; Till: `POST /payments/:id/claim` (customer-submitted receipt code) and `POST /reconciliation/matches/:id/approve|reject`.
- Refunds: list, get.
- Webhook endpoints: update, delete, rotate secret, send test event, replay delivery, list events (`GET /events`).
- Provider events: admin replay with guardrails.
- Provider connections: disconnect, rotate credentials, health status.
- Reports and exports: create export job, download, expiry.
- Audit log read for tenant owners.
- Health and readiness endpoints for the platform (internal).
- Hub subscription: change plan, usage, invoices list, update payment method.
- Data subject requests.

### 5.4 Validation rules to write down

- Amount: integer, positive, upper bound per channel; whole shillings for M-PESA STK and Till [S]; currency must match connection.
- Phone: normalise to `2547XXXXXXXX` or `2541XXXXXXXX` format, reject others; store normalised plus hash for matching.
- Email: validate; do not rely on it for identity.
- Return and callback URLs: HTTPS, allowlisted origin, no userinfo, no fragments carrying secrets.
- Webhook URLs: public HTTPS only, resolved IP re-checked at delivery (the SECURITY doc already says this, make it a testable rule).
- Metadata: size cap, key count cap, string-only values, no secrets.
- Merchant reference: length and charset.
- Idempotency key: 16 to 255 characters, restricted charset.
- CSV import: file size cap, row cap, encoding, date and amount parsing in `Africa/Nairobi`, duplicate receipt numbers rejected.
- Pagination: cursor opaque, max page size.

### 5.5 API design notes

- The `success: true/false` envelope duplicates HTTP status. Keep it only if SDKs benefit, and never return `200` with `success: false`.
- Document `409` (idempotency mismatch), `422` (validation), `429` (rate limit with `Retry-After`), `503` with retry guidance.
- Publish an event catalogue (`payment.succeeded`, `payment.failed`, `payment.expired`, `refund.succeeded`, `reconciliation.item_unmatched`, and so on) with example payloads and a version field.
- Use a prefix scheme for public IDs (for example `pay_`, `att_`) separate from internal UUIDs.
- Specify the outbound webhook signature precisely: header name, `t` and `v1` format, tolerance, rotation overlap. A scheme modelled on Paystack's new format is reasonable [Rec].

---

## 6. Security and compliance review

### 6.1 Security vulnerabilities and weaknesses in the design

| # | Risk | Where | Severity | Fix |
|---|---|---|---|---|
| 1 | Forged or misrouted provider callbacks, wrong secret used | Webhook routes (C-2) | Critical | Connection-scoped URLs, per-connection secrets, signature and timestamp checks, then verify with the provider before state change |
| 2 | Theft of stored provider secrets | Credential storage (C-5) | Critical | KMS, per-tenant keys, access logging, rotation, no human read path |
| 3 | Unauthorised refunds through stored keys | Refund endpoints | Critical | Step-up auth, approval thresholds, per-role limits, audit |
| 4 | Cross-tenant data exposure | Prisma queries, jobs, exports, object storage | Critical | Mandatory RLS plus tests (H-7) |
| 5 | Double fulfilment or double crediting | Constraint gap (C-8) | Critical | Constraints and guarded updates |
| 6 | STK prompt spam through public checkout | `/checkout/:slug/pay` (H-6) | High | Rate limits, bot protection, attempt caps |
| 7 | XSS in dashboard stealing tokens | Token storage (H-5) | High | httpOnly cookies, CSP, separate checkout origin |
| 8 | Fake Till receipt claims | Manual Till flow | High | Already pending until matched; add rate limits and a claim-attempt cap |
| 9 | Malicious CSV or formula injection in exports | Import and export | Medium | Parse in worker, sanitise cells beginning with `=`, `+`, `-`, `@` on export |
| 10 | SSRF through merchant webhook URLs | Outbound webhooks | Medium (well covered in SECURITY.md) | Keep the controls, add tests |
| 11 | Open redirect on `returnUrl` | Payment creation | Medium | Allowlist (documented) plus table |
| 12 | Operator abuse or insider access | Platform admin | High | Separate platform accounts, approvals, immutable audit, no credential read |
| 13 | Secrets in logs or error trackers | Logging | Medium | Redaction tests |
| 14 | Replay of old webhooks | Inbound and outbound | Medium | Timestamp tolerance and dedupe (documented) |
| 15 | Supply chain compromise | Dependencies and base images | Medium | Pinning, SBOM, scanning (documented in part) |

### 6.2 Financial integrity risks

- Succeeded in the Hub but not settled to the merchant: documented as "separate success from settlement". Needs a settlement record and a reconciliation report that shows the gap.
- Late payment after expiry, short payment, over payment, duplicate payment from the customer (Till and Paybill): not handled.
- Reversal at the Till after the Hub marked success: not handled.
- Fee uncertainty: Paystack fees and M-PESA tariff appear after the fact; ledger needs adjustments, not edits.
- Currency: single currency per connection until multi-currency is designed.
- Clock and time zone errors in matching windows (M-2).
- Operator override of reconciliation decisions without a second approver.
- Orphaned provider charges when the Hub times out after the provider accepted the charge: reconcile by listing provider transactions on a schedule, not only by waiting for webhooks. Paystack itself recommends keeping verify as a fallback for reconciliation and recovery [V].

### 6.3 Regulatory and compliance register for Kenya

Statuses: **Open** = needs an answer before launch.

| Area | What is known | Status |
|---|---|---|
| CBK payment service authorisation | NPS Act 2011 prohibits unauthorised payment service business; NPS Regulations 2014 set authorisation, categories and capital; e-retail PSP KES 5M core capital, KES 5,000 application, KES 100,000 authorisation [V Regulations text; S for figures] | Open (C-1) |
| Draft National Payment System Bill 2026 | Would replace the 2011 Act; more licence categories; consultation 21 Sept to 9 Oct 2026; enactment status unverified [S] | Open, monitor |
| Data Protection Act 2019 and regulations | Controller and processor duties, registration with ODPC, DPIA, breach notice in 72 hours, cross-border guidance [V and S mixed] | Open (H-8) |
| Safaricom terms for M-PESA Till and Daraja | Integration via qualified integrators; per-shortcode go-live [V and S] | Open (H-1, H-13) |
| Paystack merchant terms | Third-party key custody, restricted businesses | Open (H-13) |
| Tax: VAT, eTIMS, excise on payment fees | Not verified | Open (H-9) |
| AML and KYC | If Markide is a regulated PSP, AML duties follow; if not, still define merchant screening and refusal rules | Open |
| PCI DSS | Depends on checkout design (H-6) | Open |
| SMS sender IDs | Registration with the telecom operator or aggregator | Open (M-5) |
| Records retention | Tax, AML and DPA obligations pull in different directions | Open (M-10) |
| Consumer terms | Terms of service, privacy notice, acceptable use, DPA template, refund and dispute policy | Open |
| Company and banking | Entity, KRA PIN, business bank account for subscription revenue | Open |

### 6.4 Required approvals before live money

1. Written legal opinion on the operating model (and CBK response if sought).
2. Paystack: confirmation that the use case and any key custody are acceptable; live account for the pilot merchants.
3. Safaricom: for Daraja, each merchant's own go-live; confirmation of third-party hosting terms.
4. ODPC registration as controller and processor.
5. Tax adviser sign-off on invoicing and VAT treatment.
6. Independent security review of tenant isolation, credential handling and webhook paths.
7. Documented incident and restore drill results.

---

## 7. Recommended actions (prioritised)

| # | Action | Reason | Priority | Dependencies | Expected outcome |
|---|---|---|---|---|---|
| 1 | Commission a Kenyan fintech legal opinion; send CBK enquiry | Decides whether the product can launch as designed (C-1) | Critical | None | Written operating model or a list of required licences |
| 2 | Confirm Paystack and Safaricom positions on third-party key custody and platform use | Product may be unallowed as designed (H-13) | Critical | None | Written confirmation, or a redesign toward models where merchants run their own integrations |
| 3 | Collect two real Till statement exports | Importer cannot be designed blind (C-4) | Critical | Pilot merchants | Real column set, formats, edge cases |
| 4 | Spike: Paystack KES test mode with STK, offline and Checkout; check amount units and limits | Replace assumptions with facts (C-3) | Critical | Paystack test account | Verified Paystack facts table |
| 5 | Decide KMS, key hierarchy and refund approval rules | Everything credential-related depends on it (C-5) | Critical | Hosting choice | ADR plus SECRETS-AND-KEY-MANAGEMENT.md |
| 6 | Fix the environment model and write the Prisma schema draft | Schema drives everything else (C-7, C-8) | Critical | Item 5 for credentials | ER diagram and schema with constraints |
| 7 | Write PAYMENT-STATE-MACHINE.md and LEDGER.md | Core logic must be reviewable before it is coded (H-2, C-6) | Critical | Item 6 | Transition table, chart of accounts, posting rules |
| 8 | Redesign webhook routing and authentication | Blocks any provider integration (C-2) | Critical | Item 6 | WEBHOOKS.md with per-provider dedupe keys |
| 9 | Write the OpenAPI file and RBAC matrix | API and access model are undefined (H-3, H-4) | High | Items 6 to 8 | `openapi.yaml`, RBAC.md |
| 10 | Pick hosting region, backup targets, RPO and RTO, CI/CD | Needed before a live pilot (H-8, H-10) | High | Legal advice on transfers | DEPLOYMENT.md, BACKUP-DR.md |
| 11 | Write PRD, pricing and competitor note | Without it there is no MVP boundary (H-12) | High | None | Defined MVP and price points |
| 12 | Daraja portal read-through and sandbox spike | Turns [R] items into facts (H-1) | High | Daraja account | PROVIDER-DARAJA.md with verified table |
| 13 | ODPC registration, DPA template, retention schedule | Legal prerequisite for handling personal data (H-8) | High | Entity set up | Registration certificate, templates |
| 14 | Tax adviser review of invoicing (eTIMS, VAT, excise) | Invoices module may create obligations (H-9) | High | Item 11 | Decision on invoice scope |
| 15 | Rewrite roadmap with the revised phases below | Fix sequencing defects (H-14) | High | Items 1 to 8 | ROADMAP.md v2 |
| 16 | Add threat model and security disclosure policy | Baseline security practice (H-5) | High | Item 6 | THREAT-MODEL.md, root SECURITY.md |
| 17 | Add missing ADRs | Decisions must be recorded (M-12) | Medium | As decided | Updated DECISIONS.md |
| 18 | Fix `.env.example`, `.gitignore`, layout and Compose file | Hygiene (M-4, M-7) | Medium | Monorepo tool choice | Consistent scaffolding |
| 19 | Specify the provider simulator | Needed from Phase 3 (TESTING gap) | Medium | Item 7 | Simulator spec and scenarios |
| 20 | Define observability, alerts and runbooks | Operations readiness (H-11) | Medium | Item 10 | OBSERVABILITY.md, runbooks |

---

## 8. Revised project roadmap

Dates are intentionally absent. Provider and regulatory lead times are not known.

**Phase 0: gates and facts (parallel, no application code)**
Legal opinion and CBK enquiry; provider position letters; real Till exports; Paystack and Daraja spikes; ODPC and entity setup; PRD and pricing; KMS and hosting decisions.
Exit: written operating model, verified provider facts tables, MVP defined, pilot merchants identified.

**Phase 1: specification hardening (documents and schema only)**
Prisma schema draft with constraints, ER diagram, state machine, ledger, webhook spec, OpenAPI, RBAC matrix, threat model, missing ADRs.
Exit: two engineers can review the schema and the state machine without asking the author questions.

**Phase 2: foundation**
Monorepo, CI, config schema, auth, MFA, tenants, memberships, RBAC, environments, API keys, audit log, RLS with automated cross-tenant tests, secrets and KMS integration, observability baseline.
Exit: a tenant creates a project, an environment and a test key; cross-tenant tests pass in CI.

**Phase 3: payment core with simulator**
Payments and attempts, state machine, idempotency, inbox and outbox, ledger with enforced invariants, merchant outbound webhooks (moved up), provider simulator, minimal reconciliation engine.
Exit: simulated payments complete exactly once under duplicate, concurrent and out-of-order events; merchant receives a signed webhook.

**Phase 4: Paystack vertical slice in test mode**
Connection management with connection-scoped webhooks, Paystack Checkout (hosted) first, then STK via Charge API if the spike supports it, verification, mismatch handling, minimal dashboard for transactions and connections, API docs and TypeScript SDK from OpenAPI.
Exit: end-to-end Paystack test payment works with the full TESTING.md scenario table for Paystack.

**Phase 5: manual Till and reconciliation workspace (UI included)**
Importer built from real exports, matching with scores, review workflow in the dashboard, claim-receipt flow with rate limits, reversal handling.
Exit: a pilot merchant reconciles a real week of Till payments with no unexplained differences.

**Phase 6: production hardening and closed pilot**
Pen test or independent review, backup restore drill, alerts and runbooks, ODPC and legal items complete, live Paystack with three to five merchants, manual billing of the pilot.
Exit: written go-live approval and pilot success criteria met for a defined period.

**Phase 7: Daraja for approved tenants**
Per-tenant credential onboarding, STK for Till and Paybill, C2B if the coexistence issue is solved, callback authentication, sandbox then live per tenant.
Exit: one tenant live on Daraja with reconciliation matching Daraja records to statements.

**Phase 8: merchant collections and billing**
Payment links, invoices and receipts (after the tax decision), notifications, SaaS plan billing and dunning, reports and exports.
Exit: Hub bills tenants without manual work; merchants collect without building their own checkout.

Deferred (unchanged from the existing roadmap): marketplace splits, held balances and wallets, payouts, multi-currency conversion, automated merchant onboarding through subaccounts, advanced fraud scoring, microservices, revenue share billing.

---

## 9. Missing documentation

| File | Purpose | Suggested contents |
|---|---|---|
| `docs/PRODUCT-REQUIREMENTS.md` | Define the MVP and users | Personas, jobs to be done, MVP scope, non-goals, success metrics, competitor comparison |
| `docs/BUSINESS-MODEL-PRICING.md` | Show why the product earns money | Plans, limits, unit economics, who pays provider fees, free tier, billing policy |
| `docs/COMPLIANCE.md` | Regulatory register | Table in section 6.3 with owner, status, evidence, review date |
| `docs/LEGAL-OPERATING-MODEL.md` | Record the legal opinion | Model description, funds flow diagram, opinion summary, conditions, CBK correspondence |
| `docs/THREAT-MODEL.md` | Systematic security analysis | Trust boundaries, STRIDE table, abuse cases, mitigations, owners |
| `docs/MULTI-TENANCY.md` | Isolation mechanics | RLS design, session variable pattern, pooling, jobs, storage, tests |
| `docs/RBAC.md` | Access model | Roles, permission matrix, API key scopes, platform operator rules, approval rules |
| `docs/SECRETS-AND-KEY-MANAGEMENT.md` | Credential handling | KMS choice, key hierarchy, rotation, revocation, break-glass, audit |
| `docs/PAYMENT-STATE-MACHINE.md` | Single source for states | States, transitions, triggers, guards, side effects, provider status mappings |
| `docs/LEDGER.md` | Financial record rules | Purpose, chart of accounts, posting rules per event, fees, refunds, invariants, examples |
| `docs/RECONCILIATION.md` | Matching and exceptions | Sources, match scoring, ambiguity rules, late and short payments, reversals, approvals |
| `docs/WEBHOOKS.md` | Inbound and outbound contract | Routes, signatures, dedupe keys, retries, event catalogue, replay, rotation |
| `docs/PROVIDER-PAYSTACK.md` | Paystack specifics | Channels, modes, statuses, signatures, fees, limits, verified facts with dates |
| `docs/PROVIDER-MPESA-TILL.md` | Till specifics | Roles, export steps, column sample, matching, reversals, merchant instructions |
| `docs/PROVIDER-DARAJA.md` | Daraja specifics | Per-tenant onboarding, STK and C2B details, callback authentication, sandbox limits |
| `docs/MERCHANT-ONBOARDING.md` | Getting a tenant live | Steps per provider, webhook setup, test checklist, go-live approval |
| `docs/DEPLOYMENT.md` | Environments and release | Hosting, region, environments, secrets, CI/CD, migrations, rollback |
| `docs/BACKUP-DR.md` | Recovery | RPO, RTO, backup schedule, restore drills, failure scenarios |
| `docs/OBSERVABILITY.md` | Monitoring | Metrics, logs, traces, alerts, dashboards, SLOs, on-call |
| `docs/RUNBOOKS.md` and `docs/INCIDENT-RESPONSE.md` | Operations | Compromised key, duplicate fulfilment, provider outage, reconciliation discrepancy, data exposure, communication templates |
| `docs/DATA-PROTECTION.md` | DPA 2019 compliance | Data inventory, bases, retention, subject requests, DPIA, transfers, breach process |
| `docs/TAX-AND-INVOICING.md` | Invoice rules | VAT, eTIMS decision, invoice contents, numbering, credit notes |
| `docs/SUPPORT-DISPUTES-REFUNDS.md` | Customer operations | Refund approval, dispute handling, escalation, SLAs |
| `docs/RISK-REGISTER.md` | Ongoing risk tracking | Risk, likelihood, impact, owner, mitigation, status |
| `docs/GLOSSARY.md` | Shared language | Payment versus attempt, settlement versus success, shortcode terms |
| `docs/GO-LIVE-CHECKLIST.md` | Release gate | Extract and extend the checklist from PROVIDER-INTEGRATIONS and SECURITY with owners and evidence |
| `SECURITY.md` (repo root) | Vulnerability disclosure | Contact, scope, safe harbour, response times |
| `CONTRIBUTING.md`, `CHANGELOG.md` | Team hygiene | Branching, review, commit, release notes |
| `openapi.yaml` | API contract | Generated docs and SDKs |
| ER diagram and sequence diagrams | Visual specs | Mermaid files under `docs/diagrams/` |
| Legal templates (outside the repo) | Terms of service, privacy notice, acceptable use, merchant DPA | Drafted by counsel |

---

## 10. Final verdict

**Is the documentation sufficient to start development?**
No for payment development. Yes only for a narrow scaffold: monorepo, CI, config schema, authentication shell. Even that should wait for the environment model and the RLS approach (C-7, H-7), because both reshape the first migrations.

**What must be fixed first?**
In order: the legal operating model (C-1); provider positions and verified provider facts (C-3, C-4, H-13); the Prisma schema with environments and integrity constraints (C-7, C-8); the state machine and ledger (H-2, C-6); webhook routing and authentication (C-2); credential custody (C-5).

**What can safely be deferred?**
Daraja integration, payment links, invoices, SaaS billing automation, reports, SDK languages beyond TypeScript, localisation, plugins, split payments, payouts, multi-currency. The existing deferred list is right; add Daraja, invoices and billing to it for the first pilot.

**What could cause serious problems later?**
1. Operating without a needed CBK authorisation, or being forced to restructure when the new payment law passes.
2. A leaked set of merchant provider keys.
3. Double crediting or unmatched Till payments that merchants discover before you do.
4. A tenant-isolation bug exposing one merchant's transactions to another.
5. STK prompt abuse through public checkout getting a merchant's shortcode flagged.
6. Building a Till importer against an imagined file format.
7. Discovering mid-build that Paystack or Safaricom terms do not allow third-party key custody.
8. Tax invoicing obligations discovered after the invoices module ships.

**What is the single best next step?**
Get the written legal opinion on the operating model while, in parallel, running a one-week Paystack Kenya test-mode spike and collecting two real Till statement exports. The first decides whether the product can exist as designed. The other two replace the most dangerous assumptions in the documents with facts. Nothing else in this report is worth starting before the legal question has an owner and a date.

---

## Appendix A: source list

Official and primary:
- Safaricom, M-PESA Buy Goods guide (2024): https://www.safaricom.co.ke/images/Downloads/Buy-goods-guides.pdf
- Paystack Kenya, M-PESA channel: https://paystack.com/docs/v2/ke/payments/channels/mpesa
- Paystack Kenya, Payments overview: https://paystack.com/docs/v2/ke/payments
- Paystack Kenya, Webhooks versus polling: https://paystack.com/docs/v2/ke/payments/concepts/webhooks-vs-polling
- Paystack webhooks (v2 raw page, via search excerpt): https://paystack.com/docs/v2/raw/developer-tools/integration/webhooks.md
- Paystack webhooks (older page, via search excerpt): https://paystack.com/docs/payments/webhooks/
- CBK, National Payment System Regulations 2014 and PSP authorisation guidelines (via search excerpts): https://www.centralbank.go.ke/images/docs/legislation/NPSRegulations2014.pdf and https://new.kenyalaw.org/akn/ke/act/ln/2014/109/eng@2022-12-31
- CBK, draft National Payment System Policy and Bill 2026 notice (via search excerpt): https://www.centralbank.go.ke/2026/09/21/draft-national-payment-system-policy-and-national-payment-system-bill-2026/
- ODPC, Data Protection (General) and Registration Regulations 2021 (via search excerpts): https://www.odpc.go.ke/wp-content/uploads/2024/03/THE-DATA-PROTECTION-GENERAL-REGULATIONS-2021-1.pdf

Secondary (confirm before relying):
- Law-firm notes on PSP capital and fees (Snnyaga Advocates, Lexserve, Prifinance).
- Law-firm and news notes on the draft NPS Bill 2026 (ENSafrica, Bowmans, Digital Policy Alert, Business Daily, AllAfrica).
- Law-firm notes on data localisation, ODPC registration and breach notification (Legal 500, Oraro, CMS, Chambers).
- Developer guides for Daraja STK and go-live (DEV Community, community integration guides, open-source client docs).

Not verified in this review: Daraja portal documentation, Paystack amount units and limits for KES, Paystack test-mode M-PESA behaviour, Paystack and Safaricom terms on third-party credential custody, KRA eTIMS and excise rules, Render region list and KMS availability, current status of the draft NPS Bill after 9 October 2026.
