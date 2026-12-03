# P5 contribution to D47 S2 — retained authorization and replay (2026-12-04)

Status: design review input only; not a separate port contract. D47-A approved (ownership only), S1 complete, S2 schema-neutral design authorized by COORD41 #47 7396067733 and exact 3461db8839dc06edacc353635a557e40a2e41a37. P4 leads the sole shared contract; P3 is the sole physical storage owner. Read alongside P4 proposal 86a2c8d750ece7a8ae34203a15334e6fa24283b8 C67, AI-03/06/07/09/11 and J47-06/07. Preserve existing held diagnostic.

## Proposed conditions for the P4-led contract

- Inputs: server-resolved actor/owner, current ability, operation purpose, exact owned custody and position revision references, instrument/version, expected association head, canonical request identity/version and digest, effective/knowledge/recorded cutoffs. No trusted client-supplied owner or raw bearer in a DTO, digest, persisted evidence, or returned receipt. No new public endpoint.
- Resolve identities and scope before revealing existence, history, conflicts or prior receipt; deny missing, stale, revoked, foreign or mismatched authority. Reacquisition and historical visibility are not current mutation authority. Treat unknown or conflicting economic evidence as held/null with reasons, never zero or implicit qualification.
- For a future separately approved writer, retain the established current bearer/role/ability check in one physical outer PG17 READ COMMITTED transaction, attempts=1; document-first where applicable, then owner/family/token, sorted affected accounts/streams, exact reread and final same-context check. P3 owns any durable association/receipt; P5 adds no writer. P4 should agree lock order with P2/P3/P6 before S4.
- Exact replay identity binds canonical owner, operation, scope, contract version, request digest and revision/precondition. Same identity and changed request conflicts; same request may return historical receipt only under currently valid scope and authorized historical visibility, never silently acquire fresh authority. No success before commit, no blind retries, no implicit overwrite or alternate replay policy. Distinguish stale command vs eligible historical retrieval.
- Outputs: typed success/held/conflict/denied/unknown concepts for P4 to reconcile with existing enums; stable opaque reference and safe reason, no sensitive raw evidence or another owner's existence. No newly selected economic units, basis, custody, correction, erasure or retention semantics. Tombstone and receipt lifecycle require S3 decisions.

## Proposed compatible synthetic contract acceptance (not executed)

| ID | Boundary | Expected invariant |
|---|---|---|
| J47-06-P5-A | Foreign owner/custody or untrusted supplied actor | Deny before exposing association or receipt; no write |
| J47-06-P5-B | Revoked/stale token/role/ability during future transaction | Deny under retained final check; no commit/receipt |
| J47-07-P5-C | Identical canonical replay, current auth | At most one durable operation; eligible historical receipt only |
| J47-07-P5-D | Same identity, modified scope/version/payload | Conflict; no second operation |
| J47-07-P5-E | Concurrent revision/correction or permission change | Future PG17 peers prove exact reread/lock order, no stale success |
| J47-07-P5-F | Rollback before commit or ambiguous transport outcome | No precommit success; no automatic retry of unsafe command |
| J47-06-P5-G | Missing/withdrawn quantity or unknown original clock | Held/null, no economic or mutation authority inferred |
| J47-07-P5-H | Receipt after revocation/retention boundary | No unauthorized historical retrieval; S3 policy unresolved |

S2 design only. Request P4 integrate compatible typed fields and invariants into its single versioned contract and P6 map synthetic acceptance, P0.11/P0.06 review. No executable implementation, data transfer, DDL, migration, persistence, runtime binding, activation or economic/privacy policy selection. S3 open, S4/S5 held; #25/#30/#14/#16/B01/R06 unchanged.
