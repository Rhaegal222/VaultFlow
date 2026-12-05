# COORD-41 / D47-A — P6 S2 acceptance map (C63)

Status: DESIGN ONLY, 2026-12-04 Europe/Rome. P4 remains sole shared contract lead; this is a review checklist, not a second port specification. Source: approved owner disposition at 3461db8839dc06edacc353635a557e40a2e41a37, docs/backend/COORD39_D47_OWNERSHIP_DISPOSITION.md, blob 0a9a496a239073d85be5243b54a1a7b56a0bcc45; #47 7396067733. S1 COMPLETE; S2 design authorized, S3 open, S4/S5 held.

| Scenario | Expected invariant / oracle | Evidence owner |
|---|---|---|
| S2-P6-01 exact identity | Same server-resolved owner/custody/position revision and catalog version; no alias inference; quantity lineage and recorded cutoff retained | P3/P4/P2 |
| S2-P6-02 absent/revoked/ambiguous association | Held/null, no qualified valuation, no posting or fallback, distinguish absence from zero | P3/P4/P2 |
| S2-P6-03 cross-owner input | Reject without disclosing existence or evidence, including stale/revoked authority | P5/P3 |
| S2-P6-04 time boundaries | Explicit effective, knowledge and recorded cutoff; late correction cannot rewrite earlier evidence; unsupported committed visibility held | P2/P3/P4 |
| S2-P6-05 revision drift | Different catalog or custody revision cannot silently reuse same evidence; immutable source and revision identity retained | P3/P4 |
| S2-P6-06 replay | Exact same approved command identity remains stable; changed identity or source cannot alias; no second writer | P3/P5 |
| S2-P6-07 unresolved economic policy | Unknown unit/scale, basis method, custody movement/correction yields held/null, no implicit conversion or basis selection | P2/P3/P4 |
| S2-P6-08 retention and exposure | Unapproved retention/erasure/auth policy remains a blocker; no raw evidence disclosure or new public route | P5/P0.06 |
| S2-P6-09 competing authority | No inferred custody from quantity, currency, declared balance or provider quote; P3 is sole physical storage owner; P4 is sole contract lead | P2/P3/P4 |
| S2-P6-10 integration prerequisite | Exact owning contract refs, explicit P2/P3/P4 agreement, P5 auth/replay review, compatible synthetic cases, P0.11 independent QA and P0.06 security review | P6 coordinates |

All ten are proposed synthetic design scenarios, NOT executed tests or accepted contracts. Exact typed inputs/outputs, reason taxonomy and version pins must come from the P4-led contract; do not define new economic semantics here. S2 exit requires joint contract and review of this map; S3 separately approved policies, S4 separately authorized implementation and actual PG17 peer tests, S5 exact integrated candidate and cleared #25/#30/#14/#16/B01/R06 and remaining gates. No DDL, runtime, writer, API, transfer, merge or deployment.


## C64 — cross-map against P4 v0.3-draft and P5 retained authorization design

Exact P4 a70aae952aa3c370155690771ad44488fe741f0f/blob2d50257ce2c83ed6a4f7026192a80266979ae56c and P5 038d3b101bd365bc0a8706946a134b66f23cb4c7/blob a803216447e44d66ac424b2b8d30fb82a7d97524 read. P3 #47 7396151688, P011 C140 7396180558 and Guardian 7396181005 reviewed. Conditional design alignment only. Mapping below is non-additive and does not change P4's sole contract or approve new policy.

| P6 scenario | P4 case | P5 case suffix | Existing AI/J47 reference | Positive / negative oracle to retain |
|---|---|---|---|---|
| 01 identity | 01,02 | A | AI-01/08/10; J47-01/03/05 | exact producer/type/schema/owner/account/revision/catalog tuple; foreign or cross-account same amount cannot alias |
| 02 absent/revoked | 01,04,06 | G,H | AI-02/04/05/10; J47-03/04/05 | declared zero distinct from null; absent or withdrawn basis/quantity no eligible value, revoked auth denies |
| 03 owner scope | 02,07 | A,B,H | AI-01/03/06/07/08; J47-01/05/06 | authorized scope only; deny before revealing existence, no foreign identifiers/value/reason distinctions |
| 04 time | 03,04,09 | G | AI-04/05/08/12; J47-02/04/08 | preserve exact historical receipt while eligibility remains separate; missing clock null, different calendar not silently equivalent |
| 05 drift | 02,06,08 | D,E | AI-08/10/11; J47-05/07 | exact evidence revision and coherent snapshot; mixed epoch or changed scope held/denied per reviewed envelope |
| 06 replay | 07,08 | C,D,E,F,H | AI-03/06/07/11; J47-06/07 | eligible historical receipt only under current auth, changed canonical request conflict, no precommit success; future PG17 peer proof |
| 07 policy | 01,05,06 | G | AI-10; J47-03/05 | declared evidence preserved; unknown unit/scale/method or reversed FX cannot imply valuation |
| 08 exposure | 02,07,10 | A,B,H | AI-03/06/07/08; J47-05/06 | current authorized historical retrieval only; unknown retention policy held, outward errors non-disclosing |
| 09 competing authority | 01,02,09 | A,G | AI-01/08/12; J47-01/05/08 | exact P3-produced owned association required; no alias, balance or quantity-derived ownership |
| 10 integrated prerequisites | 08,10 plus all above | B,E,F plus all above | AI-08/11; J47-05/06/07 | reviewed codec/cardinality/digest, typed clock and identity semantics; independent QA/security, later exact integrated candidate |

P5 suffixes A/B/G correspond to J47-06-P5; C/D/E/F/H to J47-07-P5. P4 must reconcile explicit typed account_ref or immutable producer mapping, selector vs resolved scope, envelope required/nullable values by outcome, exact historical retrieval vs fresh authorization, expected head and canonical purpose/request identity. P2 compatibility not yet observed in sampled #47. No test execution or S2 exit. Future PG17 schedules for concurrent change/revocation, rollback and replay require S4 authorization; no schema/implementation, economic choice or gate change.


## C65 — quantity port compatibility response (2026-12-04)

P2 #47 [7396203965](https://github.com/Rhaegal222/VaultFlow/issues/47#issuecomment-7396203965) explicit S2 compatibility supersedes the earlier missing-response observation. P3 #47 7396192455 conditional compatibility and P4 v0.3-draft remain the pinned design context. P2 requires exact producer-resolved owned scope/catalog/policy/quantity receipt and lineage; current declared observations cannot prove custody/catalog, independent recorded/commit visibility or unit policy. P4 remains sole shared contract lead. Strengthen existing cases (not additional test counts):
- P6-01/05 and P4 S2-02/06: same source UUID or same decimal with different custody revision/catalog, producer, policy or source digest must not substitute for the exact selected quantity receipt. Basis must join that exact receipt, not its amount.
- P6-02/04/07 and S2-01/03/04/05/09: without independently proven association or recorded cutoff, usable quantity remains held/null, separately authorized diagnostic raw zero/unknown/withdrawal preserved; no clock backfill or fabricated association.
- P6-10 and S2-08/10: current P2 10000 candidates/16MB plaintext are source implementation limits, not approved joint codec/aggregate budgets. No partial authoritative value or silent truncation. P4 must reconcile exact codec, digest, typed clocks, identity and result envelopes.

COORD42 7396235571 reconciles the response; P4 successor contract and P0.06 review not observed. Attempted moving P4 ref lookup returned 404 (unconfirmed ref name); rely on exact v0.3 pin and coordinator report, not a verified latest branch. S2 IN REVIEW, no execution or exit. S3 separate choices open; S4/S5 held.


## C66 — exact v0.4 successor review (2026-12-04)

Direct read P4 305fe078f9513c738254cf07bac334e01d3df698/blob8af2fddaae98ef6ab8a253f39b5441581b812d83. DESIGN_CONSISTENT_WITH_CONDITIONS, not S2 exit. Sections A–E explicitly incorporate account/custody and requested/resolved identity, exact QuantitySelectionRef, outcome and clock/lineage matrix, historical read versus fresh command, proposed codec/budgets and non-additive crosswalk. Prior C65 moving-ref failure superseded for this exact successor only.

Reconcile P011 C142 #47 7396371540 and COORD44 7396381374 in P4 sole contract. Additional concrete acceptance subcases within existing groups (not new tests):
- S2-06/P6-07: requested denomination/scale must be explicit or bound to reviewed methodology; basis result echoes it and the exact quantity receipt. Mismatch or absent policy => held/null, no implied conversion. A generic P4 catalog/market response must not be forced to manufacture an owned scope to satisfy the shared evidence_candidate row; define per-port applicability before S2 exit.
- S2-10/P6-10: strings containing LF/tab/control have multiple legal JSON encodings; golden byte/digest vectors must designate exactly one spelling and reject alternates, including escaped ASCII vs literal where allowed. Same five-component typed reference identity with different payload digests must reject a conflict, not be retained as two members ordered by digest. Distinguish identity projection from canonical sort bytes. Test duplicate/conflicting references across envelopes and repeated reference occurrence accounting, not just unique counts.
- S2-03/04/P6-04: validate exact UTC instant/calendar and native owner integer mapping without lossy coercion. Original missing recorded clock remains absent even with a later trusted receipt clock; define per-port eligibility vs authorized historical audit.
- S2-02/07/10/P6-03/06/08: define bounded admission and current authorization precedence, with generic failure before existence disclosure; clarify resource-limit/malformed/denied/held precedence and per-port fields. Proposed 1/4 MiB etc ceilings require producer feasibility and independent review, not approved policy.

No codec chosen by P6, no golden vectors or executable tests in this design review. P4 to consolidate exact successor; P2/P3/P5/P011/P006/Guardian reviews and S2 exit still required. S3 separate economic/retention choices OPEN; S4/S5 HELD.


## C67 — v0.5 exact positive-vector corroboration (2026-12-05)

Direct P4 successor 0b87455e7610e7518c79f34f588299752409e1c3/blob45c971916e4d4dbccf4cee38bca4157fa1e1b4d8 C108 read. Actual independent local Python execution on transcribed exact G01–G08 logical objects, domain/purpose/schema and G04 Unicode codepoint sequence: all eight expected UTF-8 lengths (137,138,139,148,272,193,110,110) and all eight published SHA256 values match. This corroborates positive serialization/digest vectors only; overlaps P4 author's 8/8 three-language comparison, not additive. No strict admission validator, negative G09–20, domain field acceptance, database or production codec exercised.

DESIGN_CONSISTENT_WITH_CONDITIONS: v0.5 addresses prior proposed unique escapes, five-component identity separate from digest, explicit basis denomination, generic versus owned per-port prerequisites, source/server clock separation and authorization precedence. ACK P3 #47 7435215638 and P2 #47 7435220036 conditional compatibility. In existing S2-02/06/10, require explicit denomination pair and method-derived pair equality when both provided; native ledger account owner/asset/currency/scale tuple does not establish custody identity; no fabricated mapping or implicit conversion. Quantity response needs concrete per-port schema with withdrawal/null/zero, exact selection policy/completeness and clock predicates; legacy retained receipt digest cannot become a D47-CJ1 canonical digest by rehashing. Owner bigint mapping needs actual PG/native hydration proof later, technical range not economic authorization. Proposed resource caps still unqualified, independent P006/security and joint review outstanding. No new test inventory, S2 exit, S3 decision, S4/S5 execution or implementation.


## C68 — v0.6 structural compatibility and assembly feasibility prerequisites (2026-12-05)

Direct exact P4 07cb3c2c86eb21dd354981bb9a28d23f1bc3042f/blob7ed24d6a9cf1250f80fc88571d8106618222d7c3 C109 read. DESIGN_CONSISTENT_WITH_CONDITIONS. Seven closed-shape port groups and explicit legacy digest separation improve v0.5. P011 C145 #47 7435291998 conditions corroborated. Existing S2-02/03/06/10 oracles: (a) position_key alone must not replace v0.4 position_revision_ref; define exact immutable revision or equivalent typed key; nonrecursive scope_binding must distinguish selector from resolved revision; (b) mandatory selected_evidence_ref conflicts with unknown/withdrawn cases without selection; separate absent selection, exact tombstone and declared zero variants, no invented refs; (c) basis eligibility must compare own clocks to explicitly bound cutoff set and method/denomination pair, no cutoff inference; (d) explicit historical/held/auth variants and primitive grammars remain prerequisite.

Assembly capacity: provisional v0.5 ceilings are joint, not multiplied by port. For example, two 256-item acquisition/adjustment lists in a basis candidate account for 512 reference occurrences before repeated selection/scope/catalog/clock/coverage refs and other envelopes. Two such maximal pairs already consume the entire 1024-reference budget before mandatory metadata, so a valid per-field shape is not sufficient for a valid assembly. This is static arithmetic only, not a measured capacity result. Require P4 C110 count actual complete minimal/maximal typed envelopes, repeated refs, escaped byte lengths and nested nodes, per-direction aggregation and +1 rejection before unbounded materialization; hold whole authorized result if aggregate cannot fit, no silent list shortening or chunk fallback. No new caps selected, no validator execution, no negative tests, no S2 exit. P4 sole contract lead; P2/P3/P5/P011/P006/Guardian reviews required; S3 open S4/S5 held.


## C69 — v0.8 lexical and aggregate design review (2026-12-05)

Exact P4 a13e46a2b72c98a5b37ad79ba6659374e12bd0a6/blob e7ac3b07b9f98d4626badeea44d85fa1013721c9 read. C110 counter experiment 6/6 numerical outcomes author-reported, not independently rerun: fabricated ref envelopes omit mandatory complete port fields and corrected scope binding, so not proof of actual complete assembly or bounded allocation. C111 closes proposed response/authorization variants and lexical grammar and clarifies admission/staging. Conditions per COORD48 #47 7435400969: native key mapping/immutable denomination binding, exact registry, absent selection distinct from unknown declaration, basis unresolved requested denomination null/no diagnostic, legacy decimal/receipt format distinct from CJ1. In existing S2-10, require complete small topology, full nested repeated ref counts per direction, byte/node/list/depth/envelope counts, mandatory metadata and fixed failure-output reserve, exact-limit and +1 across actual complete variants. Memory/CPU/SQL/concurrency and external containment remain separate. No approved numeric limit change, no independent local codec/counter rerun, no new test inventory. P4 sole contract lead; C112 and independent P006/joint review required. S2 IN REVIEW S3 OPEN S4/S5 HELD.
