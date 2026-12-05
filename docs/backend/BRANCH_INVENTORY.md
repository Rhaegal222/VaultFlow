# Branch and source inventory — 2026-11-29

Scope: all six visible VaultFlow branch heads, not all historical commits. Recursive trees returned untruncated. Excluded submodule personal from traversal; no access to VaultFlow-Personal. Counts include binary assets and repeated files; unique blobs deduplicated by Git SHA. Path-only inventory is not semantic review.

| Branch | Pinned commit | Blobs |
|---|---|---:|
| main | `73df44520d7abde564d48a0964f6b14c87ba6fd7` | 1433 |
| claude/optimistic-hamilton-q1ldsg | `f3a6bfaeb32d35e0b3e9df81b00c1c66ac39f7d0` | 1441 |
| develop | `de46499dd59db5dd1a8b5c1b11b530365ba45311` | 1489 |
| features/backend-development | `acff7fb52eaa4c36c55b329a13771a3928bd4074` | 1491 |
| feature/vaultflow-next | `b8450b7395399d600e5b696bb321bdf8ed6b7f59` | 1777 |
| le-mie-finanze | `e74ea0b34fc29bbdd104f487553561bd1290413c` | 1637 |

Unique content blobs: 1936.

## Root-level inventory
| Root | Distinct blobs (assigned to first encountered path) |
|---|---:|
| .agent | 14 |
| .env | 1 |
| .env.example | 1 |
| .github | 2 |
| .gitignore | 1 |
| .gitmodules | 1 |
| .vscode | 1 |
| AGENTS.md | 1 |
| README.md | 1 |
| VaultFlow.code-workspace | 1 |
| docker-compose.yml | 3 |
| docs | 19 |
| le_mie_finanze | 199 |
| vaultflow_app | 848 |
| vaultflow_backend | 276 |
| vaultflow_frontend | 332 |
| vaultflow_next | 235 |

## Coverage ledger
- Laravel: service, contract, controller, migration and test path inventory completed; full body/behavior review pending per rule.
- React and Next.js: domain engines and selected application hooks inspected; remaining hooks, validation, synchronization, subscription and UI-embedded business rules pending.
- Le mie finanze: architecture/feature maps inspected; main HTML function declarations indexed and selected function bodies inspected. Nested parser functions, full observation selection, alert producers and reporting/tool contracts need exhaustive review. Source contains real personal records: never merge whole branch or copy defaults, reports, screenshots, fixtures or state.
- Flutter: domain/entity/repository/use-case path inventory; semantic review pending for auth, policies, notifications, offline synchronization, finance features and API contracts. UI-only code excluded from backend scope.
- .agent and docs: tree inventory complete; standards and all historical design documents need semantic review.
- Security: no raw personal values in this report; existing historical exposure not certified remediated.

## Completion gate
Every unique relevant source must be inspected or explicitly excluded with reason; map each rule to backend code and executable synthetic tests. The inventory phase is not yet a complete business-rule census. No client development.
