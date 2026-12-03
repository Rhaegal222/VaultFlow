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
