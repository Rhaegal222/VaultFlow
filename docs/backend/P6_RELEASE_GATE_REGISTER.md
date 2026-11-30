# P6 release gate register

2026-11-30 — Initial register. Baseline fb563fd7db211eafb22ebaf8c154a93fa43d95fd is an observed shared tip, not a certified release candidate. Gate IDs below are local P6 organizational IDs, not replacements for canonical G-01–G-04. No tests executed or independent QA claimed.

| Gate | Description | Owner | Prerequisite | State | Verified commit / evidence / test | Issue | Limit / decision |
|---|---|---|---|---|---|---|---|
| G-01 | Posting authority | P3/P6 | Canonical producer-consumer test | OPEN | None | #6, #36 | Integrated test pending |
| G-02 | Financial conventions | P2–P5/P6 | Exact contract tests | OPEN | None | #6 | Integrated test pending |
| G-03 | Fiscal quote/result | P4/P5/P6 | Versioned fiscal authority | OPEN | None | #12 | Durable authority pending verification |
| G-04 | Security coordination | P0.06/P6 | Independent security review | OPEN | None | #14, #16 | No guard weakening |
| P6-R01 | Functional readiness | P1–P5/P0.11/P6 | Requirement closure and parity | OPEN | None | #40 | Residual review pending |
| P6-R02 | Integration readiness | P6 | Reviewed candidate, exact CI | BLOCKED | No accepted candidate; #14 reported event drift | #14, #41 | Stable reviewed base required |
| P6-R03 | Data integrity readiness | P2/P3/P6 | PG17 concurrency, cold start and independent oracle | OPEN | None | #6 | No real data reset |
| P6-R04 | Security/privacy readiness | P0.06 or authorized reviewer/P6 | Historical disposition and candidate review | BLOCKED | No accepted disposition verified | #16, #14 | Custodian decision required |
| P6-R05 | Operational readiness | P6 | Build, queues, provider, performance, restore, monitoring | OPEN | None | #41 | Exact runtime evidence pending |
| P6-R06 | Client integration readiness | P6/P5 | API contracts and handoff | OPEN | None | #8, #23 | No client modification |
| P6-R07 | Production readiness | P6/owner | All applicable technical gates and target environment | OPEN | None | #40 | No deployment or release authorization |

No gate PASSED. No release authorized. Update only with exact evidence and independent review where required.
