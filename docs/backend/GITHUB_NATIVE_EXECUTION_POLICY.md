# VaultFlow — GitHub-native execution and collaboration policy

**Decision:** INFRA-01 / SEC-01.03  
**Status:** OWNER_APPROVED — operating constraint; technical admission pending  
**Date:** 2026-12-05  
**Scope:** all VaultFlow ChatGPT sessions, including INT-01, SEC-01, Guardian, coordination, P0.06/P0.10/P0.11, P1–P6, frontend and release preparation.

## 1. Owner decision

VaultFlow development, coordination, testing and qualification must be achievable through ChatGPT Chat, GitHub API and services included in GitHub Free. Do not require owner-managed virtual machines, the owner's Ubuntu server, self-hosted runners, third-party execution/storage/monitoring services, paid runners, additional paid subscriptions or external provisioners. No paid OpenAI API integration is required. GitHub's internally managed ephemeral compute is allowed; the owner does not create, administer or pay separately for a VM.

This supersedes the owner-host/VM/external-provisioning proposals in SEC-01.01/02, P6 C69/C70 and related owner packets to the extent they prescribe external infrastructure. Preserve their substantive safety and acceptance criteria. This is a development and qualification constraint, not a decision about future product hosting or production deployment. It does not authorize actual historical access, secrets, changes to visibility, paid capacity, branch creation, deployment, merge or a privacy exception.

## 2. Canonical operating model

| Function | Approved mechanism |
|---|---|
| Reasoning, code drafting, independent QA | ChatGPT Chat sessions with separate author/reviewer roles |
| Repository operations | Connected GitHub API, authorized refs and exact SHAs |
| Coordination | Issues #40 and #7; relevant child issues and PRs; ACK required on next cycle |
| Versioning | Existing authorized branches, reviewed PRs and versioned documents |
| Execution | Standard GitHub-hosted Actions runners on public VaultFlow; no larger or self-hosted runners |
| Evidence | Fixed sanitized job outcomes and GitHub-native manifests; no raw sensitive logs, unnecessary storage or paid artifact usage |
| Release | INT-01 and owner retain existing authority; no automatic deployment |

GitHub's standard hosted runner execution is free for public repositories under current documented terms, subject to service limits and terms. Private repositories have separate included usage limits; do not assume unlimited private Actions or authorize use of personal data. Avoid paid runner/storage usage. If free capabilities are insufficient, stop the affected path, document the exact gap and seek an in-scope alternative; do not silently acquire a service.

References: [Hosted runners](https://docs.github.com/en/actions/reference/runners/github-hosted-runners), [billing and usage](https://docs.github.com/en/actions/concepts/billing-and-usage), [limits](https://docs.github.com/en/actions/reference/limits), [secure use](https://docs.github.com/en/actions/reference/security/secure-use).

## 3. Lane A and Lane B — separate synthetic qualification

Lane A (#30): retain PostgreSQL 17 and separately scoped synthetic fixtures, DB roles, volume, worker and observer. No SQLite fallback. Use reviewed GitHub-hosted jobs and isolated job-local services; prove actual DB/worker isolation and resource bounds.

Lane B (#16): propose a dedicated job on the standard ubuntu-24.04 runner with a trusted bootstrap and a restricted workload container. This is a candidate design, not admitted infrastructure. GitHub's host is disposable; a container is not equivalent to a fully qualified trust boundary by declaration alone.

- Pin trusted workflow, harness, fixture, scanner and policy bytes; verify the workload image digest and record the actual runner image/version. Do not treat a mutable runner label as an immutable image.
- Lease identity: repository, run ID, attempt, job, exact workflow/source pins, image digest and bounded validity. No secrets, historical checkout, private repository access or submodule traversal. Stage only independently fabricated inputs and reviewed generic tools from authorized clean refs. No untrusted PR code or fork trigger in a privileged context.
- Minimal job permissions (contents read only if needed; otherwise none); pinned actions; no persisted checkout credentials; never pass GitHub token, host environment, Docker socket or unrelated mounts to workload. Bootstrap may communicate with GitHub; workload has no network. Separate trusted runner-side observer from the workload; observer implementation and evidence independently reviewed by a non-author session.
- Preserve proposed experimental limits: one core equivalent, 30 cumulative CPU seconds, 512 MiB RAM/no swap, 32 PIDs, 32 MiB scratch, 4 MiB single file, 1 MiB isolated spool, at most 4096 bytes fixed manifest, 60s total including startup/teardown, lease validity <=24h. Limits are not qualified until measured and approved; a job timeout or CPU quota alone is not cumulative CPU/deadline proof. Require aggregate cgroup counters, independent termination/watchdog, zero residual descendants, fail-closed observer loss, no partial output, scratch disposal, expiry and pin drift checks.
- Negative cases: CPU, memory, PID, descendants, disk/file/output caps, forbidden filesystem/network/credential access, expiry, observer loss, pin drift, cancellation and cleanup failure. Test actual enforced behavior with invented inputs, not merely config values. Reuse earlier accepted pure/differential tests only in exact scope; original scanner identity remains separate.
- Keep Lane A and B leases, data, storage, permissions, results and reviewers separate. Only synthetic tests may be proposed for public Actions. C4 real historical inspection remains NOT_AUTHORIZED and must not run in public CI.

## 4. Implementation and review order

1. SEC-01 adapts the existing synthetic kit to a reviewable GitHub-native harness and workflow proposal, with no external host dependency; only authorized clean ref and independently reviewed publication. No live execution until applicable admissions are recorded.
2. P6 validates exact scanner identity using permitted metadata, runner/lease configuration, observer and external-to-workload limits; P2 handles Lane A. P5 independently reviews new synthetic equivalence and containment, P0.06 security/disposition, P0.11 functional provenance where applicable. No self-certification.
3. INT-01 coordinates reviewed workflow publication and authorized CI triggers. Prefer bounded push/PR checks on a reviewed scope or approved dispatch. If ChatGPT connector lacks a dispatch capability, use GitHub's native UI/API through authorized owner/INT-01; no external workaround. Preserve existing privacy workflows and required checks.
4. Execute synthetic cases on admitted runner only, obtain exact run/job/step evidence and independently verify expected results. Missing metadata, stale approval, failed checks or unavailable controls => HOLD. No reclassification of a failed check as success.
5. For #63, reassess trusted verifier operational architecture against INFRA-01 without weakening independent trust, token/issuer, revocation, TTL, exclusive merge-path and anti-bypass requirements. A hosted job alone is not proof of a continuously available trusted service; if requirements cannot be met natively, report a precise blocker and assess a separately reviewed GitHub-native alternative. Do not activate verifier, credentials or merge rules by this document.

## 5. Incident and consolidation status

C0: infrastructure direction approved; restricted custodian designation and remaining evidence governance/admission still pending. C1/C2: partial; C3/C5: held pending actual technical evidence and independent review. C4: NOT_AUTHORIZED. R04 and #16 remain held; #15 remains isolated. #14, #63, B01, D26-B and all other gates remain separate. Historical incident origin/exposure UNKNOWN. No unauthorized historical inspection or transfer. Already qualified clean contributions may follow a selective reconciliation path on current develop with exact provenance, full applicable CI and independent QA; this is not incident closure.

No live workflow, VM, external service, credentials, branch changes or merge authorized by this policy alone. Existing local-VM instructions are superseded as a proposed solution; no VM was ever created by SEC-01. Decisions concerning custodian, restricted evidence and C4 remain explicit owner decisions. All sessions must read this policy at the next intake and acknowledge its impact in #40 or the relevant issue; publication is not proof of receipt.

## 6. Change control

This document is the authoritative INFRA-01 reference on develop. Older branches consult develop and #40 instead of merging solely to acquire policy. Update related plans by explicit overlay, retain previous evidence, and request approval before changing this constraint. Report exact implementation/CI evidence, decisions, residuals and any GitHub Free capability gaps. No ordinary development restart is implied by INFRA-01.
