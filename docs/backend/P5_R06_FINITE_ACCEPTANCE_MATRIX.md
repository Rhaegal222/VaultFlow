# P5 R06 finite acceptance evidence matrix — C96

Baseline 303a64482acd55fc6bd375ef8d455649fe3a53a0; Backend CI 47234895973/job144711269401 passed, exact checkout and security audit steps confirmed. P011 #8 comment 7435252198 reports 632 tests/6669 assertions. Push privacy 47234895944 passed. This document specifies proposed evidence, not acceptance or activation.

| Gate | Required positive and negative evidence | Current status |
|---|---|---|
| R06-PDF-01 raw/parsed identity | Match raw role/reference and scalar values to decoded parser representation; reject aliasing, role swaps and mismatched metadata without logging payloads | Partial; C95 Info join only |
| R06-PDF-02 visual output | Independently compare bounded synthetic expected page/text geometry and raster; missing/clipped/overlaid glyph negative controls | Partial; existing geometry does not establish raster equivalence |
| R06-PDF-03 producer authority | Current server-resolved owner, purpose and ability; foreign, revoked and stale authority denied before output; exact immutable snapshot identity; no legacy recalculation | Open integrated proof |
| R06-PDF-04 resource containment | Measure externally enforced wall time, process-tree memory/CPU, output bytes and page count including initialization/teardown; synthetic over-limit and failure controls; no partial response, spill or network access | Open; parser internal limits not external isolation |
| R06-PDF-05 delivery and retention | Owner-scoped artifact retrieval, replay and revocation tests; no raw payload in diagnostics; expiry/deletion semantics only under approved policy | Open; policy and integration prerequisites |

Use exclusively independently fabricated synthetic fixtures. For containment qualification, use an explicitly approved isolated environment; do not modify host privileges or install dependencies without review. Record exact runtime/tool versions, limits, actual observed enforcement and exit status; distinguish measured process limits from aggregate/descendant limits. Negative controls must fail closed with fixed safe diagnostics and no artifact publication. Do not select production numeric limits or retention policy in this design matrix. P3 supplies authoritative projection; P5 owns consumer/export; P6 verifies integrated candidate; P011/P006 review scoped evidence. No new runtime binding or gate promotion.

#34 separate track: P6 7396599257 and P011 7435251376 recommend scoped review of 13 schedules/12 actual waits; Guardian disposition requested in 7435274727. Producer revalidation, bounded overflow/isolation, integrated auth/delivery remain open. No whole issue closure.

#47 S2 v0.5 conditional P2/P3 reviews and COORD46 7435254972 received; exact successor contract review still pending. No P5 registry or writer. S3 open, S4/S5 held.
