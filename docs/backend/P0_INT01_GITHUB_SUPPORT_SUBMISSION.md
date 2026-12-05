# GitHub Support — submission-ready sanitized request (Issue #14)

Status: NOT SUBMITTED. Owner/authorized maintainer submits via https://support.github.com/ and records case reference in #14. No raw logs, secrets, private data or historical content attached.

Subject: Repeated pull_request event base SHA differs from first parent of GitHub-generated merge commit

Repository: Rhaegal222/VaultFlow. GitHub-hosted ubuntu-latest; checkout action 11d5960a326750d5838078e36cf38b85af677262, fetch-depth 0, submodules disabled, persist-credentials false. Original target features/backend-development; draft PRs 11, 18, 19. Workflow .github/workflows/privacy-prevention.yml; project issue https://github.com/Rhaegal222/VaultFlow/issues/14.

Our security check requires the event base/head SHAs and ordered parents of the exact checked-out synthetic merge candidate to agree. Five original events failed closed with prevention_pr_parent_mismatch=1 (exit 2). The event base was d89d8ccf4459936d3b47998274a1bf90a101e876 in each case; the ordered first parent differed, while the second matched the event head. We do not assert the upstream cause.

| PR | Run | Job | Event head / second parent | Checked-out merge SHA | Actual first parent |
|---|---|---|---|---|---|
| 11 | 46526406368 | 142228479558 | 7c467013f230d62895da75e2a62df51751d8ecd8 | c84156edc98902f6cae905d05ead5a7ef4f02db8 | 7fbcf44eb32df1332d254ac5a56a6135bc1b5342 |
| 11 | 46527051048 | 142230731053 | f84740192c943a329141c03e380318c2eec76f4b | 967b559d74c5e3f6f94afcdc460a0decfeffa645 | cc554840dad1d525ff9ef643cd50f0eaa1de068c |
| 19 | 46527250742 | 142231434289 | cd15ee3466ecaca33c5b9c337823b30716d0f3cd | 761d4f65a6a3d54751bc554100789a0486ff403f | a0cf5e7fb633873d84b7c3b0af7de827ba88213d |
| 18 | 46527254008 | 142231441451 | 5fb35f72a2a61baa82de8923eab6de6a80cde1ae | d51e44aff2e7dd47313a191b780dad4333b17841 | a0cf5e7fb633873d84b7c3b0af7de827ba88213d |
| 18 | 46530515369 | 142242871816 | 7fdfda4227e7d12bdc5c01b724189df7f518ebdb | 29775a8cc7cf63ade1c4b80679b3165d93e65ece | f77ab188c7719181db6d7424afce98ccb3a359e1 |

Additional distinct failures: runs 46828681496/job143280036212, 46829765418/job143283631538, 46847364732/job143342964269 (direct emitted mismatch); 46777909081/job143108132517, 46844445013/job143333007361, 46846244205/job143339157354 (coordinator-reported). Ordered parent tuples for these six are not independently established. Exact original dossier: https://github.com/Rhaegal222/VaultFlow/blob/b4db243fe5a596bc742f2c0c275455c3b0aac8b9/docs/backend/P6_GITHUB_SUPPORT_PR_PARENT_MISMATCH.md . The historical parent metadata was verified by the earlier P6 reviewers, not freshly retrieved by P0.

Subsequent genuine PR events targeting develop passed the unchanged parent check and introduced-history scan (actual PR scope, zero path/content flags). Examples:

| PR | Privacy run/job | Checked-out candidate | Base | Head | Introduced commits |
|---|---|---|---|---|---|---:|
| 50 | 47510984895 / 145645948830 | 8ac963669a322eca662d4cc078b035762d1e20de | de46499dd59db5dd1a8b5c1b11b530365ba45311 | 654fa459194563028a8c850edcdb7bfe8b9c2931 | 722 |
| 55 | 47512998248 / 145652295020 | ce35e72b77c2d20768615cbe433c29bd8a5d2a3c | 0abd42e5c7f2ac805311814a096a523667b85072 | 6585510c92222b649493ae9d2707fa872cbac97b | 8 |
| 54 | 47523024543 / 145683330382 | b4db243fe5a596bc742f2c0c275455c3b0aac8b9 | 0abd42e5c7f2ac805311814a096a523667b85072 | 686e41416b0a1db4c5a0ea84ee44aea295696d2e | 220 |

These successes demonstrate coherent execution in specific later events, not diagnosis of the earlier problem. Please investigate:
1. What were the original server-side event payload base/head and ordered parents of the generated merge refs for the listed runs?
2. Can event base.sha legitimately differ from the merge first parent? If so, under what event snapshot timing or merge-ref generation conditions?
3. Why was the same older base present across distinct PRs, and can checkout timing or stale PR metadata explain this?
4. Which supported fresh-event procedure guarantees coherent immutable event and checked-out merge identities, without changing our fail-closed check, inferring replacement base values, or rewriting history?
5. Do reruns preserve original event context, and can they resolve the mismatch?
6. Is there a documented diagnostic or corrective procedure we should use to prevent recurrence and verify the exact candidate?

We request diagnosis and supported remediation, not bypass of security checks. Push success is not a substitute for PR candidate acceptance. Project issue stays open until owner/maintainer records the case/disposition and applicable verification. No ticket submitted by P0.
