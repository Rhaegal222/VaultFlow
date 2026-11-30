# GitHub Support — PR event base differs from synthetic merge first parent (#14)

Status: DRAFT FOR OWNER SUBMISSION; not submitted. 2026-11-30. This report contains only Git metadata, workflow identifiers and sanitized diagnostic categories. No logs, private source documents, credentials, or historical content findings are attached.

**Subject:** Repeated pull_request event base SHA mismatch against GitHub-generated merge commit, across three PRs

**Repository:** Rhaegal222/VaultFlow. Target branch features/backend-development; draft PRs #11, #18, #19. GitHub-hosted ubuntu-latest, actions/checkout pinned to 11d5960a326750d5838078e36cf38b85af677262, fetch-depth 0, submodules false, persist-credentials false. Workflow .github/workflows/privacy-prevention.yml blob 75bc5feab42c4df5087a0597db19add62704558d. Issue #14: https://github.com/Rhaegal222/VaultFlow/issues/14.

**Expected:** For a pull_request run, the event's base.sha and head.sha describe the two ordered parents of the merge commit identified by github.sha. The checkout and immutable event metadata must agree for our required security check. GitHub documentation describes pull_request GITHUB_SHA as the merge commit and GITHUB_REF as refs/pull/<number>/merge: https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows .

**Actual:** Five executed runs rejected the merge candidate with prevention_pr_parent_mismatch=1 (exit 2). The event base was always d89d8ccf4459936d3b47998274a1bf90a101e876, but the first parent independently retrieved from Git commit metadata was different. The second parent matched the event head every time. This is an observed inconsistency; we do not assert its upstream cause.

| PR | Run | Job | Event head / actual second parent | Observed merge SHA | Actual first parent |
|---|---|---|---|---|---|
| 11 | 46526406368 | 142228479558 | 7c467013f230d62895da75e2a62df51751d8ecd8 | c84156edc98902f6cae905d05ead5a7ef4f02db8 | 7fbcf44eb32df1332d254ac5a56a6135bc1b5342 |
| 11 | 46527051048 | 142230731053 | f84740192c943a329141c03e380318c2eec76f4b | 967b559d74c5e3f6f94afcdc460a0decfeffa645 | cc554840dad1d525ff9ef643cd50f0eaa1de068c |
| 19 | 46527250742 | 142231434289 | cd15ee3466ecaca33c5b9c337823b30716d0f3cd | 761d4f65a6a3d54751bc554100789a0486ff403f | a0cf5e7fb633873d84b7c3b0af7de827ba88213d |
| 18 | 46527254008 | 142231441451 | 5fb35f72a2a61baa82de8923eab6de6a80cde1ae | d51e44aff2e7dd47313a191b780dad4333b17841 | a0cf5e7fb633873d84b7c3b0af7de827ba88213d |
| 18 | 46530515369 | 142242871816 | 7fdfda4227e7d12bdc5c01b724189df7f518ebdb | 29775a8cc7cf63ade1c4b80679b3165d93e65ece | f77ab188c7719181db6d7424afce98ccb3a359e1 |

2026-12-01 COORD-05 overlay: #14 comment 7294662554 reports the same event base d89d8cc and matching event head, plus Backend PR 46530515406/job 142242871173 failure at exact checkout identity before PHP tests. P6 independently queried immutable ordered parents and both job step metadata: privacy prevention failed; Backend checkout identity failed and Tests skipped. Event values are corroborated from the orchestrator's sanitized report, not a new raw log retrieval. Both source checks are distinct from merged candidate evidence. No ticket submitted.

Example: https://github.com/Rhaegal222/VaultFlow/actions/runs/46527051048 . The event-derived BASE and PR_HEAD and HEAD_SHA are available in the job environment log. Independently query GET /repos/Rhaegal222/VaultFlow/git/commits/{observed_merge_sha} to compare ordered parents. Do not fetch raw blobs or download full logs for this report.

**Reproduction / investigation request:** Please inspect the original server-side event payload and merge-ref generation for these run IDs; confirm whether the event base SHA is expected to differ from the merge first parent, and why the same older base is supplied across distinct PRs. Distinguish stale PR metadata, event snapshot timing, synthetic merge generation, and checkout behavior. If a normal fresh event is needed, please specify the supported procedure that produces consistent immutable event and merge identities without weakening required checks, replacing the event base with an inferred value, or rewriting history. Please also advise whether reruns preserve the original event context and thus cannot resolve this discrepancy.

**Impact:** required PR checks correctly fail closed; source push CI is a separate check and cannot substitute for merged-result acceptance. Incremental integration is blocked. We seek a coherent event and actual passing checks, not a bypass. No request to change branch protections or mark failing checks as successful.

**Completion evidence:** fresh genuine PR event, exact checked-out SHA and two ordered parents equal event base/head, actual required Backend and privacy checks on that candidate. Historical/privacy clearance and independent project QA are separately required; support resolution alone does not approve any merge.

**Submission instructions:** Owner selects authorized account in https://support.github.com/ (Contact us), submits this draft as Actions troubleshooting if eligible. GitHub Free may route general troubleshooting to GitHub Community; do not post raw logs or sensitive material there. Record only the case reference and sanitized disposition on #14. No ticket number exists yet.
