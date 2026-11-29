# VaultFlow — Cross-session issue coordination protocol

**Status:** binding project coordination convention requested by the owner on 2026-11-29.  
**Canonical location:** `features/backend-development:docs/backend/CROSS_SESSION_ISSUE_PROTOCOL.md`.  
**Scope:** all VaultFlow sessions (P0.06, P0.10, P0.11, P1–P6, integration, frontend, release and future dedicated workstreams). This is a coordination convention, not a financial business-rule decision, package acceptance, or permission to deploy.

## 1. Sources of truth

GitHub Issues are the repository-wide operational mailbox and traceable work queue for findings that another session must handle. They are independent of Git branches. The shared repository remains the source of truth for versioned contracts, canonical backlog, decision register and acceptance matrices. Code and tests live on the owning branch; PRs carry reviewable implementation changes. Issues link those sources rather than replace them.

A chat transcript, an observation in a QA report, a commit message, or a passing CI run does not by itself transfer ownership, acknowledge receipt, approve a policy or close a finding. Chat sessions do not automatically communicate or receive each other's messages. A published issue is available to every authorized session, but delivery and acknowledgment require each session to actually query GitHub.

## 2. Mandatory intake before each work cycle

Every session, including after a generic request to continue, must:
1. Read the current canonical protocol from the shared branch even if its own branch is behind; read the local AGENTS instructions, current branch HEAD, progress register and relevant contracts. Never merge another branch solely to read documentation.
2. Query open repository issues, including newly opened and recently updated issues, comments, linked PRs and blockers. Search by own milestone/package prefix and review unassigned/cross-cutting issues relevant to the session. For example `repo:Rhaegal222/VaultFlow is:issue is:open P3`; also inspect open issues without a prefix and dependency references. Paginate when necessary. Do not rely on labels alone.
3. Reconcile findings with the latest code, contracts, accepted decisions and own progress register. Check exact source and target commits, duplicate work and dependencies. Acknowledge assigned relevant issues with a comment containing session/milestone, intended branch, pinned HEAD, scope, status, and plan or blocker. Acknowledgment is not acceptance.
4. Prioritize security, correctness and explicit dependency blockers before discretionary work. Continue independent tasks if blocked, and report precise blockers.
5. Before ending the cycle, update issue evidence and the owning progress register, and publish cross-session findings not already tracked. Report issue IDs, commits, pending reviews and next actions.

A session unable to access GitHub must report the intake/publication blocker rather than imply synchronization. Do not silently drop a finding.

## 3. When to open or update an issue

Create or update an issue whenever a confirmed defect, missing contract, divergence, regression, technical debt, failed acceptance criterion, unresolved cross-package dependency, owner decision, security finding, or integration/release gate requires action by another session. Record material findings discovered in the current session even if implementation is assigned to a later milestone. Non-material observations can remain in the audit report, but if action is required, the report must link the issue.

Search existing open and closed issues by canonical rule, package, conflict, finding ID, file/symbol and failure before creating one. Update an existing issue for the same underlying obligation; retain distinct observations and exact evidence as comments. Reopen or create a linked regression only when evidence warrants it. Split unrelated fixes or different responsible packages into separate linked issues; use one parent for genuine cross-package dependencies. Avoid one issue per routine file or duplicate CI result. Never bulk-create issues from historical catalogs without verifying current relevance.

## 4. Issue content and ownership

Title convention: `[P3-C09][BUG] Short actionable description` (use existing canonical IDs; cross-package titles may name primary owner then linked dependencies). Kind: BUG, GAP, CONTRACT, SECURITY, DECISION, TEST, INTEGRATION, RELEASE or COORDINATION. Priority is an operational proposal, not owner approval:
- CRITICAL: privacy/security exposure, incorrect accounting with material impact, unauthorized mutation, release blocker. Fail closed and coordinate security owner.
- HIGH: correctness/integrity or dependency gate blocking a consuming package.
- NORMAL: remaining contract/acceptance obligations and planned improvements.
- LOW: nonblocking cleanup/documentation.

The body must state: unique finding ID or source audit; origin session; primary responsible milestone/package and branch; affected rule/CON/G references; severity/kind; exact source commit, path/symbol and test/CI evidence (or explicitly static/unverified); expected behavior versus observed; reproducible synthetic case or reasoning; explicit scope, non-goals and dependencies; acceptance checklist; required independent reviewer; links to canonical records and other issues/PRs; status of required owner decisions. Use current known status, not fabricated labels or approvals. A GitHub user assignee is optional and is not the same as a milestone/session owner; never assign an account without authority. Labels may assist discovery if available, but body ownership and title are authoritative.

## 5. Lifecycle and required comments

Native issue state OPEN/CLOSED is supplemented by a dated status comment:
| Status | Meaning | Required evidence |
|---|---|---|
| REPORTED | Finding published, not yet acknowledged | Scope, owner, evidence and acceptance checklist |
| ACKNOWLEDGED | Responsible session confirms intake | Branch, pinned HEAD, plan |
| IN_PROGRESS | Implementation underway | Scope and PR/commit references |
| BLOCKED | Cannot proceed on a material prerequisite | Exact dependency issue or owner decision; independent work may continue |
| READY_FOR_QA | Owner claims implementation meets scoped acceptance | Exact commit, changed paths, named tests, CI job/run, limits, checklist |
| QA_REJECTED | Independent review finds unresolved obligation | Reproducible evidence, failed/missing assertion, return to owner |
| QA_ACCEPTED | Independent reviewer validates scoped contract | Exact evidence pin, named assertion results, residuals and any owner approvals |
| CLOSED | Scope accepted and records synchronized | Closing comment with acceptance evidence, PR/integration state and linked residual issues |

Status changes must be recorded in comments or the issue body and cross-linked from the milestone progress register. Implementation sessions must not claim independent QA on their own work. P0.11 verifies semantic/functional acceptance; P0.06 reviews security/privacy; other domain reviewers as applicable. Owner input is explicit and dated, never inferred from silence or generic continuation. Policy decisions remain in the canonical decision register. Close only when all issue-specific criteria are satisfied, independent review is recorded when required, affected registers are synchronized, and required owner decisions are recorded. An issue may be closed as duplicate, superseded or not applicable only with a reason and durable link to the replacement or evidence. If implementation is deferred, keep the actionable obligation open or link it to a successor; do not disguise deferral as acceptance. If code is accepted at a branch pin but not integrated, explicitly distinguish this and preserve any integration/release gate. No automatic closing keywords in PRs when independent acceptance is still required.

## 6. Cross-branch workflow and responsibility

- P0.11 publishes independently verified findings and acceptance obligations; it does not take over a specialist's implementation.
- P0.06 owns security remediation and privacy exposure checks; do not post sensitive material even to a private issue.
- P0.10 owns semantic source census; uncovered rules link to canonical backlog and consumer issues.
- P1/P2/P3/P4/P5/P6 own their assigned package implementations and evidence; they must check issues before each next task. P6 validates integration/release readiness, including cold-start reacquisition.
- The originating session comments on affected active PRs when appropriate, linking the issue. The receiving session acknowledges on the issue and updates its own branch's progress register. Do not directly overwrite another session's implementation branch or progress file; coordinate merges via reviewed PRs. No force push, deployment, destructive reset or policy approval through this protocol.
- A downstream consumer cannot close an upstream contract issue solely because a workaround passes. Link producer/consumer obligations and require exact integrated candidate CI before release.

## 7. Evidence and privacy

Follow AGENTS.md absolute data boundary. Use only independently fabricated synthetic scenarios; never upload user financial data, documents, account identifiers, credentials, raw provider errors, private screenshots or logs containing sensitive content. Never access the separate private financial repository for issue fixtures. If exposure suspected, describe sanitized scope and route P0.06; do not quote leaked values. A passing current-tree privacy check does not erase historical exposure.

Evidence minimum: source SHA, relevant blob SHA/path and symbol; expected/observed contract; test class/method and assertion scope; CI run/job and tested SHA, database/framework versions when material; whether test was actually executed or merely inspected; outstanding limits. Green CI is not full contract acceptance. Static findings are labelled as such; distinguish candidate tests, partial assertions and full acceptance. Use stable commit links and issue references. Historical findings remain chronological, current dispositions are explicit overlays.

## 8. Cold-start and legacy boundaries

The owner requires a clean initial installation without the development document dataset and historical reacquisition from newly supplied past-period evidence. Link [C73_COLD_START_REACQUISITION_ACCEPTANCE.md](C73_COLD_START_REACQUISITION_ACCEPTANCE.md) when applicable. This removes dependency on migrating development data, not obligations to support correct historical uploads, protect runtime data, retain required audit evidence, reconcile source-code parity or handle Git privacy. No real data deletion is authorized. P1/P2/P3 own respective acquisition, reconciliation and accounting; P4/P5 consume canonical results; P6 verifies end-to-end cold start.

## 9. First operational example

[#6 — P3-C01/C04/C09: legacy quarantine, coverage-aware cash flow and cold-start acceptance](https://github.com/Rhaegal222/VaultFlow/issues/6) is the initial cross-session handoff, published from P0.11. The P3 branch already merged the relevant P2 source pin; the issue adds explicit consumer acceptance obligations. [PR #5](https://github.com/Rhaegal222/VaultFlow/pull/5) has a comment linking it. This is REPORTED, not acknowledged or accepted until P3 actually responds.

## 10. Standard handoff template

Copy the template at `.github/ISSUE_TEMPLATE/cross_session_handoff.md` or construct equivalent issue text via GitHub API. Until merged to the default branch, GitHub's web issue picker may not expose it; the text remains usable from its canonical path. The coordination protocol applies immediately to sessions that read it; the owner can instruct active sessions to reload the canonical policy and issue queue. Adoption must be verified by acknowledgments, not assumed from publication. Existing reports/backlog remain intact; progressively link actionable outstanding findings, without blanket promotion or duplicate issue flooding.
