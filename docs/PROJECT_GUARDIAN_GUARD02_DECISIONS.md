# GUARD-02.02 / GUARD-11 — decision and branch delta audit

2026-11-30. Shared pin 432f9cc1a8d767bf4ccec1aa9b220d1501e965f4; develop de46499dd59db5dd1a8b5c1b11b530365ba45311; Guardian intake 9162f78cfe7b1da5b6b525c470914d2e4aa97d14. Protocol and AGENTS re-read, 27 ordinary open issues returned. #40 and #14/#16/#26/#29/#30/#33/#41 threads read for decision deltas. Nonatomic observations; re-pin before any integration.

## Decision index overlay (links, not replacement of canonical register)
- CON-02/03/04/08/10/20/21 and G-01/G-02: approved per shared CONTRACT_CONSISTENCY_REVIEW.md (ef4f74c8610a8698587c2b8af2c1f0c3fa9249a4), implementation acceptance separate.
- D29-A/B approved: explicit controlled revision activation and exact disposition without duplicate or historical mutation; [record](https://github.com/Rhaegal222/VaultFlow/issues/29#issuecomment-7292435615). V2 technical proof contract still under implementation; local patch reported, not integrated.
- D30-A/B pending per #30 7292073961 and #40. Diagnostic FX comparison only; no authoritative selection or executable valuation inferred.
- D33-A/B approved [record](https://github.com/Rhaegal222/VaultFlow/issues/33#issuecomment-7292214229): 1–600 months (default 12), 16 scenarios, 128 flows/65536 bytes per scenario, offsets 0–600, 9616 monthly rows; P5 independent substitute security reviewer only #33; no production resource budget or whole acceptance.
- D26-A/B approved [record](https://github.com/Rhaegal222/VaultFlow/issues/26#issuecomment-7292955784): current-device family logout only; verified password reset atomically revokes all owner device families, access/refresh, pending challenges and legacy credentials, preserve consumption evidence, require fresh auth, other owners untouched. Browser sessions/remember tokens, rollback/replay/concurrency require evidence. Independent review outstanding.
- D41-A/B approved [record](https://github.com/Rhaegal222/VaultFlow/issues/41#issuecomment-7292971627): verified operational recovery accepted; administrative cause unknown. Native closure authorized after final register synchronization, residuals retained in original issues. P6 coordinates, not Guardian closure.
- D16-A/B/C/D approved [record](https://github.com/Rhaegal222/VaultFlow/issues/16#issuecomment-7292973174): P5 substitute technical reviewer only #16, P6 operational coordinator, owner retains credential control; sanitized classification; nondestructive analysis and separately approved remediation proposal; development on existing refs permitted, unresolved security gates block affected merges/releases. No credential tests, rotation, history rewrite, private repo access, new wider-history refs or #15 merge.
- #14 [latest coordination](https://github.com/Rhaegal222/VaultFlow/issues/14#issuecomment-7292974116): W02 NOT ACTIVE; voluntary holds released for one owner-directed canonical docs-only decision overlay on existing shared ref. Fresh re-pin and ACKs needed. Guardian makes no shared write.

## GUARD-11 — compare against shared, not develop
Git compare returns merge-base-to-head changed files, not direct tree differences or conflict counts. Pins where known below; moving ref comparisons require exact refresh.
| Branch / checkpoint | Ahead / behind | Changed files | Domain / disposition |
|---|---:|---:|---|
| P3 06eba2bed0353add55e83d45946aeb9a214f0e24 | 118/19 | 93 | 82 backend, 11 docs; #19 |
| P4 4cc1fa78aa6f28838bdf70be69c6a4de5b9fbf72 | 96/19 | 72 | 69 backend, 2 docs, 1 CI; #11 |
| P5 73a2e0de30f2f2581a77adc3baf2fccbf5de2aa6 | 68/19 | 59 | 51 backend, 5 docs, 1 CI, 2 other; #18 |
| P6 ref | 22/22 | 8 | 5 backend, 2 docs, 1 script |
| Orchestrator ref | 4/48 | 1 | docs/backend/CROSS_SESSION_COORDINATION_REGISTER.md only |
| Guardian 9162f78 | 3/0 | 2 | docs only |
| C79 selective | 0/107 | 0 | ancestor of shared; no additional merge needed, covered through shared |
| C79 original | 111/114 | 57 | held #15/#16 |
| security remediation | 110/488 | 51 | separate authorized review |
| P6 verify merge a8beab5 | 68/19 | 69 | diagnostic, no independent merge recommendation |
| P6 verify PR11 d89d8cc | 67/26 | 69 | diagnostic, no independent merge recommendation |
| Next.js | 3/572 | 300 | potentially capped; selective audit needed |

P5 stable checkpoint source CI 561/4939 reported #40 7292918746; later hold release for decision overlay per #14. P3 receipt candidate and P4 provider review ongoing. No direct tests, no merge, no policy waiver. GUARD-02 remains partial: full design/source mapping pending; GUARD-11 inventory enhanced, no execution gate cleared by this audit. Next: reconcile canonical decision overlay once published, verify actual branch-to-branch tree equivalence (not just ancestry), consolidate master index of authoritative documents without duplication, coordinate existing #40.