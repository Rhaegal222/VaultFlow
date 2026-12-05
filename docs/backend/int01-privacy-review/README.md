# INT-01 privacy review preservation — NOT ACTIVE

Status: DETACHED_REVIEW_CANDIDATE / NO_EXECUTION / NO_MERGE_ADMISSION.
Current parent: b74b958215d3c63db79467e1d19efa34fb854e03.
Source #65: ddef100a75cb1937bbc67cb71dbe5c261e9b5304.
Source #67: da5ff9efafe4007388de88c29d7723c84f7b2322.

## Scope
Preserve 32 exact public source blobs as non-executable text references. The three overlapping R01/R02 policy and regression blobs are identical in #65 and #67 and represented only once here. No historical parent imported. No original runtime path, active workflow, Dockerfile, Compose file, Python import path or shell entrypoint is installed. No build, copying to operational locations, import, execution, deployment, secret loading, check publication, issuer registration or gate reliance is authorized. The original source README host/VM instructions are superseded by INFRA-01 and retained only as historical design evidence. Existing AGENTS, strict privacy scanner, workflows and application files are unchanged.

Prior 24 and 85 synthetic results apply to the original exact sources only, not this new tree. No assertion of executable qualification, new privacy exception, native authority, historical clearance or approval of TV03–08. C4 remains NOT_AUTHORIZED. #66 remains isolated. Obtain independent P0/P6 review of provenance, destination inertness and exact tree; then independently qualify fresh current-base Push/PR/Privacy and applicable CI before any merge. Review references do not substitute for a later operational design or tested executable package.

## Exact source mapping
| Original source path (#67) | Reference path | Blob SHA |
|---|---|---|
| .github/workflows/trusted-privacy-verifier-ci.yml | docs/backend/int01-privacy-review/workflow/trusted-privacy-verifier-ci.yml.review.txt | 4a8a45c43c78877e777192e8c41eb6322227f3ab |
| ops/trusted-privacy-verifier/.dockerignore | docs/backend/int01-privacy-review/.dockerignore.review.txt | c17374b92091ae7fb451e210bf8cecaeba510de3 |
| ops/trusted-privacy-verifier/Dockerfile | docs/backend/int01-privacy-review/Dockerfile.review.txt | c5f2d66d73873f1e01c006aee127b2120e16c2cc |
| ops/trusted-privacy-verifier/README.md | docs/backend/int01-privacy-review/README.md.review.txt | dbd364abcb3059927a5517ba769d3e6f215fd3cb |
| ops/trusted-privacy-verifier/auth.py | docs/backend/int01-privacy-review/auth.py.review.txt | df3c309a73e861a25c8b72861a3f9ccf30628178 |
| ops/trusted-privacy-verifier/broker.py | docs/backend/int01-privacy-review/broker.py.review.txt | 0ac9ac2d40297c43348d29abd751ed7032494d80 |
| ops/trusted-privacy-verifier/compose.yaml | docs/backend/int01-privacy-review/compose.yaml.review.txt | 868df8864d19f77e950ff6f28fcc04ad02622384 |
| ops/trusted-privacy-verifier/events.py | docs/backend/int01-privacy-review/events.py.review.txt | 7c65bcb75405998e0b4ca62193bbd10ffd530047 |
| ops/trusted-privacy-verifier/gitops.py | docs/backend/int01-privacy-review/gitops.py.review.txt | 4da09e89ef0cb726153237360aaf17ca9e96f2d7 |
| ops/trusted-privacy-verifier/nginx.conf.example | docs/backend/int01-privacy-review/nginx.conf.example.review.txt | 509ac6f1c75592d8f8a0deff25001e550e4ee0ec |
| ops/trusted-privacy-verifier/policy/git_content_audit.py | docs/backend/int01-privacy-review/policy/git_content_audit.py.review.txt | 6b793610ce94aa35163f42acf448b860d4e74489 |
| ops/trusted-privacy-verifier/policy/prevent_private_paths.py | docs/backend/int01-privacy-review/policy/prevent_private_paths.py.review.txt | a65d70974b781a2627041efe6fabecde916dbd0f |
| ops/trusted-privacy-verifier/policy/private_submodule_policy.py | docs/backend/int01-privacy-review/policy/private_submodule_policy.py.review.txt | a5e6056b71746432cf28b2c2152db7156c1af813 |
| ops/trusted-privacy-verifier/policy/test_prevent_private_paths.py | docs/backend/int01-privacy-review/policy/test_prevent_private_paths.py.review.txt | 9575408b12c821788d16dce41d57cc87f77cfac5 |
| ops/trusted-privacy-verifier/scanner.py | docs/backend/int01-privacy-review/scanner.py.review.txt | be19961ffec1d3c56a8cd41fa1a0cefa465f4304 |
| ops/trusted-privacy-verifier/test_container.sh | docs/backend/int01-privacy-review/test_container.sh.review.txt | 9615015c5f85cc5f4701b7f104185f3a59c5c989 |
| ops/trusted-privacy-verifier/test_v2.py | docs/backend/int01-privacy-review/test_v2.py.review.txt | 1861dbd5fd4f74963dadd4be225bf04c2a55b801 |
| ops/trusted-privacy-verifier/test_verifier.py | docs/backend/int01-privacy-review/test_verifier.py.review.txt | a41cfc520c88b229514777700831572bb4d4bf06 |
| ops/trusted-privacy-verifier/v2/__init__.py | docs/backend/int01-privacy-review/v2/__init__.py.review.txt | c6fc947215a8249180d9c4062250a7087cd2669d |
| ops/trusted-privacy-verifier/v2/attest.py | docs/backend/int01-privacy-review/v2/attest.py.review.txt | d87a2a0f8b4ef9891df30f9f3d798364b29eaf20 |
| ops/trusted-privacy-verifier/v2/authority.py | docs/backend/int01-privacy-review/v2/authority.py.review.txt | 4148fdb7fdc995b7eb9b625cb1f836068fb9ff87 |
| ops/trusted-privacy-verifier/v2/core.py | docs/backend/int01-privacy-review/v2/core.py.review.txt | 90aaadb646ddc7c88ccc817c3f8ebbe5fb29c941 |
| ops/trusted-privacy-verifier/v2/gate.py | docs/backend/int01-privacy-review/v2/gate.py.review.txt | 463c4ea8ba03bcc135d696e972b3b86e74d69405 |
| ops/trusted-privacy-verifier/v2/ingress.py | docs/backend/int01-privacy-review/v2/ingress.py.review.txt | 3ad9c7dd58c42989853c129b1b1ea2606a95d74d |
| ops/trusted-privacy-verifier/v2/intake.py | docs/backend/int01-privacy-review/v2/intake.py.review.txt | 5c7548e3fafb8fa26d2b1c42f817c04f4693fa7b |
| ops/trusted-privacy-verifier/v2/manifest.py | docs/backend/int01-privacy-review/v2/manifest.py.review.txt | 64e43ce8585dcc795153ef760d4def1aed9e0e58 |
| ops/trusted-privacy-verifier/v2/publisher.py | docs/backend/int01-privacy-review/v2/publisher.py.review.txt | 554a68989a4bd317f832f07ce5d58d075b10f768 |
| ops/trusted-privacy-verifier/v2/recovery.py | docs/backend/int01-privacy-review/v2/recovery.py.review.txt | 803e0d3f05b03e153cce58ba4f8e7e5d1e0a007b |
| ops/trusted-privacy-verifier/v2/remote.py | docs/backend/int01-privacy-review/v2/remote.py.review.txt | 5757e050037efff4ae8b0ef80c4c23051424b8de |
| ops/trusted-privacy-verifier/v2/scanjob.py | docs/backend/int01-privacy-review/v2/scanjob.py.review.txt | 50eb9f65ec2155f82314cea24a92973276342923 |
| ops/trusted-privacy-verifier/v2/service.py | docs/backend/int01-privacy-review/v2/service.py.review.txt | 21758e55fcf49f56d36f7b89764708c47aa00cf6 |
| ops/trusted-privacy-verifier/worker.py | docs/backend/int01-privacy-review/worker.py.review.txt | 8deadc47ad2d6370fdd4a892bfe1eef741ab26b6 |

## References
- #65 review: https://github.com/Rhaegal222/VaultFlow/pull/65#issuecomment-7442754418
- #67 review: https://github.com/Rhaegal222/VaultFlow/pull/67#issuecomment-7442755126
- P0 final: https://github.com/Rhaegal222/VaultFlow/issues/40#issuecomment-7442771331
- P6 inert proposal: https://github.com/Rhaegal222/VaultFlow/issues/63#issuecomment-7442716453
- INFRA-01: ../GITHUB_NATIVE_EXECUTION_POLICY.md
