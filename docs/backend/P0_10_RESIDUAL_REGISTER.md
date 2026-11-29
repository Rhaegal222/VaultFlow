# P0.10 residual register — cycle 46

Status: COMPLETED_WITH_RESIDUALS administrative baseline; this register is not semantic or implementation certification. P0_PROGRESS.md is the milestone decision. Snapshot 2026-11-29, base 0797032c668922b38d03662314bf97ce662aeea4. The historical matrix remains the authoritative alias ledger for its six pinned trees. Every B-ID is the full Git blob SHA, not a count of features. Current aliases are deterministically recoverable by matching SHA in the untruncated pinned trees below. Use only generic source and synthetic examples; never retrieve the personal gitlink or historical datasets. No real values or source bodies copied.

## Immutable pins

- main: `73df44520d7abde564d48a0964f6b14c87ba6fd7`
- develop: `de46499dd59db5dd1a8b5c1b11b530365ba45311`
- claude/optimistic-hamilton-q1ldsg: `f3a6bfaeb32d35e0b3e9df81b00c1c66ac39f7d0`
- feature/vaultflow-next: `b8450b7395399d600e5b696bb321bdf8ed6b7f59`
- le-mie-finanze: `e74ea0b34fc29bbdd104f487553561bd1290413c`
- features/backend-development: `0797032c668922b38d03662314bf97ce662aeea4`
- features/security-remediation: `9b1d7a55fecdad9824b3b60c56e0633c0bba3034`
- backend-historical-register: `3a751022bc0f543253db3f4880ff5d954eb4e244`

Historical matrix backend pin is backend-historical-register; other five pins unchanged. Historical alias checks: 7136/7136, no mismatches. Current selected scope: 1539 unique SHA / 8358 occurrences under the explicit TS/TSX, Dart and PHP application/test/route/migration predicate. The old selected register has a different predicate snapshot; do not equate these counts. 1 gitlink occurrences excluded from traversal. 144 nonallowlisted historical monolith-tree blob occurrences excluded from *this semantic candidate inventory*, not certified safe or erased; confidential material stays with P0.06. Other nonselected assets, binary data, lock/build and nonallowlisted paths are outside the candidate predicate, not semantic exclusions certified by body review; any source discovered there triggers the X gate. No full-history traversal beyond pins is asserted.

## Counts

```json
{
  "stateCount": {
    "UNREVIEWED": 1353,
    "REVIEWED": 41,
    "PARTIALLY_REVIEWED": 69,
    "EXCLUDED_WITH_REASON": 3
  },
  "baselineAliases": 7136,
  "baselineAliasMismatches": 0,
  "currentSelectedUnique": 1539,
  "currentSelectedOccurrences": 8358,
  "newSelected": 90,
  "additional": 203,
  "baselineResidual": 1422,
  "additionalResidual": 293,
  "monolithSymbols": 275,
  "reviewedIncrement": 28,
  "nonSelectedLMFOccurrences": 144,
  "gitlinks": 1,
  "perGroup": {
    "X": 660,
    "PLAT": 95,
    "AUTH": 125,
    "REPORT": 15,
    "SYNC": 18,
    "ALERT": 72,
    "PROJ": 66,
    "MARK": 68,
    "AI": 48,
    "LED": 49,
    "DOC": 159,
    "BUD": 89,
    "FISC": 17,
    "REC": 11,
    "STRAT": 59,
    "INC": 19,
    "DEBT": 12,
    "OPS": 78,
    "VAR": 55
  }
}
```

## Mandatory residual gates and accountability

All rows below remain open, not accepted. The risk, destination, condition and responsible role of each row are inherited from its group. The reason is explicit: baseline UNREVIEWED = no reconciled body evidence, PARTIALLY_REVIEWED = incomplete body/contract evidence, NEW_SELECTED_BLOB = new SHA since the original register, ADDITIONAL_SOURCE_CANDIDATE = outside original roots/extensions but potentially relevant. A name/path classification is only a conservative routing hint; it never certifies semantics, equivalence, or a low-risk exclusion. Existing reviewed and excluded rows remain in SOURCE_COVERAGE_MATRIX.md. Groups are not permissions to postpone critical checks until a late phase: before the first affected package design acceptance, implementation/reuse, external exposure or release (whichever is earliest), P0.11 coordinator and named lead must reclassify each applicable blob/symbol, compare source behavior and canonical contract, record exact immutable source, decision, test scenario and owner; unresolved security, conservation, financial correctness or privacy findings BLOCK the affected feature. No direct posting, qualified recommendation, AI processing, sync, report or live order until its gate passes. X/VAR require cross-domain triage at P2 intake; unresolved cross-domain findings block every possibly affected consumer until allocated. P1 supported-scope closure remains independent; newly found P1 deltas go to P1 owner as change requests before reuse; no automatic reopening. P0.06 and P0.11 statuses not changed by this register. If rule hints imply other packages, those package gates apply as well, regardless of path routing. Cross-domain X/VAR preliminary assignment is due at P2 intake before affected design, not after implementation. Scope outside the explicit predicate must be screened for reusable logic when encountered; any discovered source gets an exact SHA and gate before use. This is not a full historical commit scan. P6 validates no unresolved applicable critical/high gate. Unassigned human names are roles, not assertions that named staff accepted the work.

| Group | Risk | Destination | Function / mandatory review condition | Accountable role |
|---|---|---|---|---|
| DOC | CRITICAL | P1 owner / P2-C01,C05 / P3-C14 | Document parsing, review, posting evidence; before new issuer/layout or P2 import; preserve P1 supported-scope status | Document and reconciliation leads |
| REC | CRITICAL | P2-C01–C06 | Matching, coverage, provenance; before accepting reconciliation or posting interface | P2 lead |
| LED | CRITICAL | P2-C01,C02 / P3-C01,C02,C04,C09 | Ledger, transaction identity, conservation, period, audit; before any posting/import | P2/P3 ledger leads |
| BUD | HIGH | P3-C05,C06,C07,C12 | Budget, funds, vehicles; before allocation/availability commands | P3 budget lead |
| INC | HIGH | P2-C04 / P3-C10,C11,C14 | Income, savings, employment, payroll expectations; before due/receipt or employment assertions | P2/P3 income leads |
| DEBT | HIGH | P3-C08,C13 | Debt, credit, interest, installments; before balances/commitment analytics | P3 debt lead |
| MARK | HIGH | P4-C01,C05 | Valuation, instruments, quote/FX, stale data; before qualified opportunities | P4 market lead |
| PROJ | HIGH | P4-C02 / P3-C09 | Projection and wealth scenarios; before publishing estimates | P4 projection lead |
| STRAT | CRITICAL | P4-C03,C04,C05 / P5-C07 | Strategy, PAC, risk, paper execution, arbitrage; before evaluating/executing candidate; no real orders | P4 strategy lead |
| FISC | HIGH | P5-C12 / G-03 / P4-C05 | Fiscal year/jurisdiction, rounding, assumption interface; before qualified net calculation | P5 fiscal/P4 lead |
| AUTH | CRITICAL | P5-C01,C02,C03,C04 / G-04 | Auth, scope, session, entitlement, security; before any exposed consumer, not postponed to P5 | Platform security lead with P0.06 owner |
| SYNC | CRITICAL | P5-C05,C13 / P3-C01 | Sync, backup, offline, revisions; before any restore/write/replay | Platform sync and ledger leads |
| ALERT | CRITICAL | P5-C06,C07 / G-04 | Alert/notification lifecycle, consent, payload, channel scope; before any notification exposure | P5 alert/security leads |
| AI | CRITICAL | P5-C09,C10 / G-04 | Capture, assistant, provider consent and draft/confirm; before any AI call or posting | P5 AI/security leads |
| REPORT | CRITICAL | P5-C08 / P2-C05 | Reports, export, redaction, provenance; before any export or external share | P5 reporting lead |
| PLAT | HIGH | P5-C11,C13 / P6 | Profile, support, API/platform; before endpoint exposure or P6 acceptance, whichever first | P5 platform lead |
| X | CRITICAL | P2–P5 domain leads / G-01,G-02,G-03,G-04 / P6 | Unclassified or cross-domain source; triage before first affected package (start at P2 intake); no activation without explicit domain assignment | P0.11 coordinator plus first consuming domain lead |
| OPS | HIGH | P6 / G-04 | Build/runtime/dependency or infrastructure; before relevant deployment or earlier consumer use | P6 lead and security owner |
| VAR | CRITICAL | P2–P5 domain leads / P1 owner if document delta | Historical code/spec/test variant; compare before first affected package, starting P2 intake; never execute old code with personal data | P0.11 coordinator and domain leads |

### Baseline residuals (existing matrix aliases)

| Residual ID / SHA | Representative source | State | Group | Existing rule hint |
|---|---|---|---|---|
| B-df33e3012e9f6200c25bff5ea475a25f445bda4e | vaultflow_app/lib/app/bootstrap/app_initializer.dart | UNREVIEWED | X | — |
| B-7d56b88ec12680d5b6ed449654dad93565d5d841 | vaultflow_app/lib/app/bootstrap/bootstrap.dart | UNREVIEWED | X | — |
| B-ef94f4e168f51c573a26f661d5ddbdbeac0533c1 | vaultflow_app/lib/app/bootstrap/bootstrap_wrapper.dart | UNREVIEWED | X | — |
| B-1357b67ccaa848bc6493435f02e05ea9d7f0178e | vaultflow_app/lib/app/config/app_config.dart | UNREVIEWED | X | — |
| B-7e6a1d91564c3b6a551edeac7e71928b37738f23 | vaultflow_app/lib/app/config/app_defaults.dart | UNREVIEWED | X | — |
| B-e3d14bf2a333130d50ea7b53b99a985bdc929cf3 | vaultflow_app/lib/app/config/background_tasks_config.dart | UNREVIEWED | X | — |
| B-e80c0b70268e79151b60269e31fb51319726c696 | vaultflow_app/lib/app/config/feature_flags.dart | UNREVIEWED | X | — |
| B-b7795163d3f167506d4d0cafec325149fdd27f48 | vaultflow_app/lib/app/config/logging_profiles.dart | UNREVIEWED | PLAT | — |
| B-a05502813a9ed705549e59041cebdf8fe342ad5e | vaultflow_app/lib/app/constants/app_permissions.dart | UNREVIEWED | AUTH | — |
| B-eaacc08a5ceb8da710728b5020748ce340dbc6e1 | vaultflow_app/lib/app/data/adapters/app_task_logger.dart | UNREVIEWED | X | — |
| B-a4f2913a1c59d6f1af6069a5eb5e52e053ad3e41 | vaultflow_app/lib/app/data/database/app_database.dart | UNREVIEWED | X | — |
| B-df10a8c85ab14e2cc7173dd6083a52b4ded68174 | vaultflow_app/lib/app/data/database/app_database.g.dart | UNREVIEWED | X | — |
| B-7998b37afc224586baf683a4da32da2a79c1dc2c | vaultflow_app/lib/app/data/worker/app_foreground_task_handler.dart | UNREVIEWED | X | — |
| B-b5c3e5aa0f591ab405fee7da2f6ec3cf568dcdd9 | vaultflow_app/lib/app/data/worker/app_task_bootstrap.dart | UNREVIEWED | X | — |
| B-e0f7c96d2ce8acbf5043fdb924876ac8bfe3e244 | vaultflow_app/lib/app/data/worker/app_worker_entry_point.dart | UNREVIEWED | X | — |
| B-7d451c98b81ed16c24c9ae3606778bac43d41025 | vaultflow_app/lib/app/di/app_bindings.dart | UNREVIEWED | X | — |
| B-e44078bba43a4eb529c7b08c15a53b6f9ec27f20 | vaultflow_app/lib/app/di/app_modules.dart | UNREVIEWED | X | — |
| B-db3ce9663705544148baa6acbc15844c5600ec99 | vaultflow_app/lib/app/presentation/pages/app.dart | UNREVIEWED | X | — |
| B-1821d462391ce8c1d80f5605ec9b1e2518ec44bb | vaultflow_app/lib/app/presentation/pages/app_page.dart | UNREVIEWED | X | — |
| B-bb7ac95ce40a256ac3282c708b49349a0fdfb963 | vaultflow_app/lib/app/presentation/pages/app_shell.dart | UNREVIEWED | X | — |
| B-2cecc64afda07f91afbcdfc66a3e64c5e8d6d789 | vaultflow_app/lib/app/presentation/pages/loading_page.dart | UNREVIEWED | X | — |
| B-d0c433f2167ef06cff7a3b82770124f9de9775bb | vaultflow_app/lib/app/presentation/routing/app_route_node.dart | UNREVIEWED | X | — |
| B-5dc048b2e6d48442f5172bc821d58eae3b5f173d | vaultflow_app/lib/app/presentation/routing/app_router.dart | UNREVIEWED | X | — |
| B-3e00bb500bf83e2018219b9ee8cf014dc55f438b | vaultflow_app/lib/app/presentation/routing/app_routes.dart | UNREVIEWED | X | — |
| B-2758d74ec6ed04e5ae7800347fc5cb579d64abef | vaultflow_app/lib/app/presentation/routing/generated/app_pages.g.dart | UNREVIEWED | X | — |
| B-0a6a29dcd8547908ea4c89de211ec0f9454eb760 | vaultflow_app/lib/app/presentation/routing/generated/routing_manifest.g.dart | UNREVIEWED | X | — |
| B-d98518d5758cac27e0ad31dc1f84297b8bdce5d5 | vaultflow_app/lib/app/presentation/routing/generated/routing_tree.g.dart | UNREVIEWED | X | — |
| B-9050f205f27a144abea0dee8929f909f8321a185 | vaultflow_app/lib/app/presentation/routing/guards/builtin/auth_guard.dart | UNREVIEWED | AUTH | — |
| B-d76e4a968eeaca430c535f3ca6d63afc0c72bc59 | vaultflow_app/lib/app/presentation/routing/guards/builtin/dev_only_guard.dart | UNREVIEWED | X | — |
| B-20c0c1275076abd5fffbdacf92616691ef9ff896 | vaultflow_app/lib/app/presentation/routing/guards/builtin/feature_flag_guard.dart | UNREVIEWED | X | — |
| B-1cf3d4d5a430299bc7b1f82162b0c9c4de6fd611 | vaultflow_app/lib/app/presentation/routing/guards/builtin/permission_guard.dart | UNREVIEWED | AUTH | — |
| B-3195cdca2e7096a16bf667385800cfe8d8bd2931 | vaultflow_app/lib/app/presentation/routing/guards/builtin/role_guard.dart | UNREVIEWED | X | — |
| B-9a8d202037ffbf1968be26f3c7c8624719f81812 | vaultflow_app/lib/app/presentation/routing/guards/builtin/system_guard.dart | UNREVIEWED | X | — |
| B-56d84707fff65dcb4ace9b52aa6eb49210939d6a | vaultflow_app/lib/app/presentation/routing/guards/core/guard_context.dart | UNREVIEWED | X | — |
| B-c38885ba79f36061f2ebc7281847bef7a5838a6a | vaultflow_app/lib/app/presentation/routing/guards/core/guard_engine.dart | UNREVIEWED | X | — |
| B-df6da934aeae8c1d9d424654f597691a6d53a724 | vaultflow_app/lib/app/presentation/routing/guards/core/guard_interface.dart | UNREVIEWED | X | — |
| B-5358d77d5ab78cc8a675c720ebf90385d0d8ac38 | vaultflow_app/lib/app/presentation/routing/guards/core/guard_registry.dart | UNREVIEWED | X | — |
| B-2fe3e691d506a6151d4c4d3f8a3951ff391ee9c9 | vaultflow_app/lib/app/presentation/routing/guards/core/guard_result.dart | UNREVIEWED | X | — |
| B-02844e948b8d35532e0a8245b58f0a676c4da1b8 | vaultflow_app/lib/app/presentation/routing/guards/core/guards.dart | UNREVIEWED | X | — |
| B-65da8ac0d70af359775ead8fbef56c3ce435a9aa | vaultflow_app/lib/app/presentation/routing/navigation/navigation_context.dart | UNREVIEWED | X | — |
| B-d6a50d65d5283286de01361f5b9fd349513687af | vaultflow_app/lib/app/presentation/routing/navigation/navigation_service.dart | UNREVIEWED | X | — |
| B-6c9c11502937f7fd499a9bc1737ae92065ab7da4 | vaultflow_app/lib/app/presentation/routing/navigation/tab_switch_animation.dart | UNREVIEWED | X | — |
| B-506cba67ce68ece459c7ffeea3533e95cb7107ba | vaultflow_app/lib/app/presentation/widgets/app_shell_nav_bar.dart | UNREVIEWED | X | — |
| B-14f8286cf24f4617ab1ac3f86eb8082f33657398 | vaultflow_app/lib/app/presentation/widgets/app_theme_builder.dart | UNREVIEWED | X | — |
| B-9915ad6022528b54cb20c3e7d7e6dbd81a107545 | vaultflow_app/lib/app/presentation/widgets/debug_access_dialog.dart | UNREVIEWED | X | — |
| B-71198719e87e98a858e9228585d6ec26382e19e3 | vaultflow_app/lib/common/extensions/widget_policy_extension.dart | UNREVIEWED | AUTH | — |
| B-3d3384607548330a23b3cc8125c624866529c446 | vaultflow_app/lib/common/models/lookup.dart | UNREVIEWED | X | — |
| B-8ba4ba6f571395c2c80342e346aa53b87d5df093 | vaultflow_app/lib/common/models/lookups.dart | UNREVIEWED | X | — |
| B-995bba6a69684b822e9cdeda860f1322730770f3 | vaultflow_app/lib/common/models/named_lookup.dart | UNREVIEWED | X | — |
| B-9f9ec3ec4aa3daaf1148dd32ab7828dbbc962ccd | vaultflow_app/lib/common/models/paginated_result.dart | UNREVIEWED | X | — |
| B-66141de0908a5ca983961971ca6b486c3c6feca9 | vaultflow_app/lib/common/pages/access_denied_page.dart | UNREVIEWED | X | — |
| B-abd2c19cf28175a0b53a06ff0d0243864722fb2f | vaultflow_app/lib/common/widgets/access/access.dart | UNREVIEWED | X | — |
| B-c1befb6ae93284eaeddd7142e42cbbd7a3ecb63a | vaultflow_app/lib/common/widgets/access/policy_gate.dart | UNREVIEWED | AUTH | — |
| B-02fac5819558c0e144963d0c7a4e3a89435eb42d | vaultflow_app/lib/common/widgets/access/with_permission.dart | UNREVIEWED | AUTH | — |
| B-76149f7e3dcf02e0728fa4d506a4c8484b193dc1 | vaultflow_app/lib/common/widgets/app_bars/modern_app_bar.dart | UNREVIEWED | X | — |
| B-d2f72875f9e0299d21c04ebd5f7fc8c5d4e5453d | vaultflow_app/lib/common/widgets/brand/vaultflow_logo.dart | UNREVIEWED | X | — |
| B-9cff3083160779627c8fe2e576f8834734bac53d | vaultflow_app/lib/common/widgets/buttons/circular_action_button.dart | UNREVIEWED | X | — |
| B-983d84516729aac2dce1bef6c60c25da5231cf19 | vaultflow_app/lib/common/widgets/buttons/slide_to_action.dart | UNREVIEWED | X | — |
| B-c76cae674c738529ca1da38948fc838a959b4a96 | vaultflow_app/lib/common/widgets/common_widgets.dart | UNREVIEWED | X | — |
| B-9e152a84f71cab7256695ca44f245cdb28be180c | vaultflow_app/lib/common/widgets/containers/bordered_box.dart | UNREVIEWED | X | — |
| B-bc8dabf685e43be928a5774e5d57e8cd50b2c923 | vaultflow_app/lib/common/widgets/containers/containers.dart | UNREVIEWED | X | — |
| B-db528f20c9948b396bc4e8d33137116eb23e46c6 | vaultflow_app/lib/common/widgets/containers/expandable_card.dart | UNREVIEWED | X | — |
| B-beaba48f5cf6db89a47ed73d1fa80ef432487c1a | vaultflow_app/lib/common/widgets/containers/offcanvas.dart | UNREVIEWED | X | — |
| B-84a875957b8d6004c4120aaddb00d994c4c4ba87 | vaultflow_app/lib/common/widgets/containers/section.dart | UNREVIEWED | X | — |
| B-f0fbc7d248dcae633d2ec5280b6ed6a7c58bb61b | vaultflow_app/lib/common/widgets/controls/actions/arrow_up_control.dart | UNREVIEWED | X | — |
| B-993d3ab83ac5d0b5e8654cce04ac70e6bcaa6d50 | vaultflow_app/lib/common/widgets/controls/actions/base_tile_control.dart | UNREVIEWED | X | — |
| B-ed292225a3dda1406592673c4330d89f6c94d4cd | vaultflow_app/lib/common/widgets/controls/actions/button_control.dart | UNREVIEWED | X | — |
| B-f74a06fb2dd0b354cc379bdf8e5126dc691cb28e | vaultflow_app/lib/common/widgets/controls/actions/detail_button_control.dart | UNREVIEWED | X | — |
| B-fcf4127d7d1e4270d0009c73abdf94ce65c8ae6c | vaultflow_app/lib/common/widgets/controls/actions/navigation_control.dart | UNREVIEWED | X | — |
| B-0e617b9256dab5ea8e323b3ee38275181c828802 | vaultflow_app/lib/common/widgets/controls/actions/pill_switch_control.dart | UNREVIEWED | X | — |
| B-1ffef7550237db9b80d2ecdfb69d867d1fbab99c | vaultflow_app/lib/common/widgets/controls/actions/progress_control.dart | UNREVIEWED | X | — |
| B-ec0e479e3d6b562adbb459226ff95048882cfd2d | vaultflow_app/lib/common/widgets/controls/actions/swipe_control.dart | UNREVIEWED | X | — |
| B-06ebfeb551373c4c677751d26b26bcf968226636 | vaultflow_app/lib/common/widgets/controls/base/access_policy.dart | UNREVIEWED | AUTH | — |
| B-117d9b933558c955b52f6ae44e511dc8dda159c1 | vaultflow_app/lib/common/widgets/controls/base/control_decoration.dart | UNREVIEWED | X | — |
| B-b99fe65720118fbbe7b177c95d616a9b522b5d46 | vaultflow_app/lib/common/widgets/controls/base/control_size.dart | UNREVIEWED | X | — |
| B-6ce74b311d0b7f876284ea06a8d5cfeece8d56aa | vaultflow_app/lib/common/widgets/controls/base/ui_control.dart | UNREVIEWED | X | — |
| B-a2d72a941173b08a5e8d8545105271894f327c29 | vaultflow_app/lib/common/widgets/controls/chips/action_chips_control.dart | UNREVIEWED | X | — |
| B-5f9cf43ec26df5785ba3b0bb48d213280b2a1d47 | vaultflow_app/lib/common/widgets/controls/chips/chip_config.dart | UNREVIEWED | X | — |
| B-bea99d0d186fbcd19ee72a3552a3d339de798791 | vaultflow_app/lib/common/widgets/controls/chips/chip_control.dart | UNREVIEWED | X | — |
| B-d34f89ea4f7de8635e78762712e50da4cb4bbe88 | vaultflow_app/lib/common/widgets/controls/chips/chip_group_control.dart | UNREVIEWED | X | — |
| B-612ab11a57093b83c126cb7e7830fabb7dd14335 | vaultflow_app/lib/common/widgets/controls/chips/chips.dart | UNREVIEWED | X | — |
| B-89f8c85913a0c932d7f08463b524fb4eaff74947 | vaultflow_app/lib/common/widgets/controls/chips/filter_chip_control.dart | UNREVIEWED | X | — |
| B-ae88b53d23a466e3dc7ce986217e3d49b04ae73f | vaultflow_app/lib/common/widgets/controls/controls.dart | UNREVIEWED | X | — |
| B-f7eed77681bbb9ad365ebc00cd0d73f15a1aa94a | vaultflow_app/lib/common/widgets/controls/custom_control.dart | UNREVIEWED | X | — |
| B-1dff17f5047ddbaa67333b4fec09bd15ffc22c27 | vaultflow_app/lib/common/widgets/controls/dialogs/control_dialog.dart | UNREVIEWED | X | — |
| B-d11f4121dfedf679f4a5e517e68e1acd9a14107d | vaultflow_app/lib/common/widgets/controls/dialogs/custom_dialog_body.dart | UNREVIEWED | X | — |
| B-3030c815f25591a590b0ad51fe5ef0ed304281b7 | vaultflow_app/lib/common/widgets/controls/dialogs/message_dialog_body.dart | UNREVIEWED | X | — |
| B-c88108375026ef07984c690eab5d865af07267f1 | vaultflow_app/lib/common/widgets/controls/dialogs/text_input_dialog_body.dart | UNREVIEWED | X | — |
| B-e87b70e5a15842131da91df19a46695bb2426e2f | vaultflow_app/lib/common/widgets/controls/display/activity/calendar_widgets.dart | UNREVIEWED | X | — |
| B-5ce2e0d8001697e8d0aaeea82699bc9376ca0537 | vaultflow_app/lib/common/widgets/controls/display/activity/detail_widgets.dart | UNREVIEWED | X | — |
| B-73a38f8e097acb33de01e8cca8226643f6b80412 | vaultflow_app/lib/common/widgets/controls/display/activity/horizontal_date_selector_control.dart | UNREVIEWED | X | — |
| B-53bddb5b5d776cec2af9b0181dc867bce655d867 | vaultflow_app/lib/common/widgets/controls/display/activity/navigation_widgets.dart | UNREVIEWED | X | — |
| B-d54509787d8c065ace78303db40fae02eda0fdfe | vaultflow_app/lib/common/widgets/controls/display/avatar_group_control.dart | UNREVIEWED | X | — |
| B-85c0d6a3b35ee07e000c7042efc2cfa66231223f | vaultflow_app/lib/common/widgets/controls/display/bento_card.dart | UNREVIEWED | X | — |
| B-d780ffdb601a1970a9631e26f4f54eec69bdcf16 | vaultflow_app/lib/common/widgets/controls/display/empty_state_control.dart | UNREVIEWED | X | — |
| B-bb255cc4867c61ec082dcf0a5d79f4959e885f56 | vaultflow_app/lib/common/widgets/controls/display/filter_icon.dart | UNREVIEWED | X | — |
| B-5ced345115425bf7dc8f4e8c622973c31e25a2de | vaultflow_app/lib/common/widgets/controls/display/kanban_header_control.dart | UNREVIEWED | X | — |
| B-b77e4afe3f891588e784997e495cad4ec181ce43 | vaultflow_app/lib/common/widgets/controls/display/status_badge_control.dart | UNREVIEWED | X | — |
| B-354f77d0cf090d7130e232c0a40aecb3d7743011 | vaultflow_app/lib/common/widgets/controls/display/task_card_control.dart | UNREVIEWED | X | — |
| B-52813a894acc027aa21eb4d45dd7d8b54fb8e7a7 | vaultflow_app/lib/common/widgets/controls/display/timeline_section_control.dart | UNREVIEWED | X | — |
| B-e08954435ba0b1d5f8a15fd4d48adf464f552861 | vaultflow_app/lib/common/widgets/controls/inputs/control_sheet.dart | UNREVIEWED | X | — |
| B-cfa9dd476888939cbf28c71fd2e4c85f88259a77 | vaultflow_app/lib/common/widgets/controls/inputs/file_control.dart | UNREVIEWED | X | — |
| B-775ce7b4bb6acc92d22172cbcd44912ddb693896 | vaultflow_app/lib/common/widgets/controls/inputs/multi_selector_sheet.dart | UNREVIEWED | X | — |
| B-52ab2c658eeaed7a8ac62188b9fcaa82c7a5a907 | vaultflow_app/lib/common/widgets/controls/inputs/password_control.dart | UNREVIEWED | X | — |
| B-59917f75b6c44a7518584fddc606b8cc0a90da25 | vaultflow_app/lib/common/widgets/controls/inputs/pin_code_control.dart | UNREVIEWED | X | — |
| B-6c09290401ee46720d8b2ea9347aea7bf8355369 | vaultflow_app/lib/common/widgets/controls/inputs/standard_selector.dart | UNREVIEWED | X | — |
| B-138dbe3f07afbbeb32c4f5d61e4dc5407a453102 | vaultflow_app/lib/common/widgets/controls/inputs/text_control.dart | UNREVIEWED | X | — |
| B-1ccb8fa8742b3e799a062209c7a8dd5f112fb2e5 | vaultflow_app/lib/common/widgets/controls/inputs/toggle_control.dart | UNREVIEWED | X | — |
| B-1e0d8bc65a57ce80845fec579612b47420339bbf | vaultflow_app/lib/common/widgets/controls/loaders/animated_dots_loader.dart | UNREVIEWED | X | — |
| B-18f53165024382709fa2b04e80ff6cd8e75f83da | vaultflow_app/lib/common/widgets/controls/loaders/circular_loader_control.dart | UNREVIEWED | X | — |
| B-1e7ffe5fad7b264b9e2e4588f0e15fc3364065c3 | vaultflow_app/lib/common/widgets/controls/loaders/linear_loader_control.dart | UNREVIEWED | X | — |
| B-b644fe9dd671e6dc46bac0d6e53eae9c7753cff6 | vaultflow_app/lib/common/widgets/controls/pickers/date_control.dart | UNREVIEWED | X | — |
| B-8aada92d397636d116c714d2daba0386e64340a8 | vaultflow_app/lib/common/widgets/controls/pickers/date_picker.dart | UNREVIEWED | X | — |
| B-2b6eeb87105ad4b169dc706e4ce2d1530b670117 | vaultflow_app/lib/common/widgets/controls/pickers/picker_adapters.dart | UNREVIEWED | X | — |
| B-0fbc340cd7bfe2e26c5263aeb12cd126597feaa7 | vaultflow_app/lib/common/widgets/controls/pickers/pickers.dart | UNREVIEWED | X | — |
| B-9842d946201bbe20f6ff8597a63446e8fdc60d4b | vaultflow_app/lib/common/widgets/controls/pickers/time_control.dart | UNREVIEWED | X | — |
| B-8664ea711d98cf01fef8b1d2b54f093050c7ca0b | vaultflow_app/lib/common/widgets/controls/pickers/time_picker.dart | UNREVIEWED | X | — |
| B-90306055b29a2da5181e101c3e774976283c2c3c | vaultflow_app/lib/common/widgets/feedback/error_notice.dart | UNREVIEWED | X | — |
| B-0a615457a437b1a070cb198f2235f394d6e0136a | vaultflow_app/lib/common/widgets/feedback/highlight_wrapper.dart | UNREVIEWED | X | — |
| B-65d7648f1074ca173f81d848827a1afa4c83a13b | vaultflow_app/lib/common/widgets/feedback/page_banner_widget.dart | UNREVIEWED | X | — |
| B-3a4aa525dce212f34cacae4bc4385e7479a6f2b8 | vaultflow_app/lib/common/widgets/layouts/calendar_layout.dart | UNREVIEWED | X | — |
| B-5e1f0e5054a6ce01a19251dad3d5d0ce03a1d1d1 | vaultflow_app/lib/common/widgets/layouts/card_control.dart | UNREVIEWED | X | — |
| B-7fd8fbc9b00a9ab022dbfdb744f9ab68635eefa3 | vaultflow_app/lib/common/widgets/layouts/constants.dart | UNREVIEWED | X | — |
| B-cbfce6582e63df021c68bbe0758f443dcc8f099c | vaultflow_app/lib/common/widgets/layouts/horizontal_section.dart | UNREVIEWED | X | — |
| B-2819ccaa73779e5b2d095e00d2a781728feda65a | vaultflow_app/lib/common/widgets/layouts/layouts.dart | UNREVIEWED | X | — |
| B-82312e9191ae2c89dd0579ecba1aafcc4a0abebb | vaultflow_app/lib/common/widgets/layouts/row_layout.dart | UNREVIEWED | X | — |
| B-e218c47e3c4ea62c0e4cd21454b318add2dc901d | vaultflow_app/lib/common/widgets/layouts/tiled_body.dart | UNREVIEWED | X | — |
| B-c8aad7502d12795b0dbf697f33228deaa9bc2a8f | vaultflow_app/lib/common/widgets/layouts/tiled_content.dart | UNREVIEWED | X | — |
| B-496e655742d121fabe2493c3007d262d4ebe1375 | vaultflow_app/lib/common/widgets/layouts/vaultflow_card.dart | UNREVIEWED | X | — |
| B-d961c752d01e1f078774720f5572a2899053c1d5 | vaultflow_app/lib/common/widgets/mockups/realistic_phone_mockup.dart | UNREVIEWED | X | — |
| B-8d61677ae203c04ca14f5c8a65a108cc68c8336f | vaultflow_app/lib/common/widgets/navigation_bars/nav_bar.dart | UNREVIEWED | X | — |
| B-5b85f6b4f0de3c685283a1c794caa24539d3fad7 | vaultflow_app/lib/common/widgets/navigation_bars/nav_bar_item.dart | UNREVIEWED | X | — |
| B-3c5bb1792ed9cd2ca6f1836166531cae0ebf7762 | vaultflow_app/lib/common/widgets/navigation_bars/nav_bar_style.dart | UNREVIEWED | X | — |
| B-f053de161ed92619b722700eaf9f0b5e69d072ec | vaultflow_app/lib/common/widgets/navigation_bars/nav_constants.dart | UNREVIEWED | X | — |
| B-ed9e5b43e0c95d726b1b32b4575d4d1e1c2508d4 | vaultflow_app/lib/common/widgets/navigation_bars/skins/attached_nav_bar.dart | UNREVIEWED | X | — |
| B-1df4b6b17adeda9a72f4d48890f326954cd3a280 | vaultflow_app/lib/common/widgets/navigation_bars/skins/rounded_nav_bar.dart | UNREVIEWED | X | — |
| B-23f9f3095f264cde356c2c31c7cbaf4bcf2ad5f8 | vaultflow_app/lib/common/widgets/scaffolds/smart_menu_scaffold.dart | UNREVIEWED | X | — |
| B-c845c515c309d4badcb4fea678214706a62fdcd0 | vaultflow_app/lib/common/widgets/theme/colors/colors.dart | UNREVIEWED | X | — |
| B-72696874275ca59e5553f819d9f6c694085504b3 | vaultflow_app/lib/common/widgets/theme/colors/feature_colors.dart | UNREVIEWED | X | — |
| B-eee5e50c8cfa27f4f50ea9076434fe72f8d572c0 | vaultflow_app/lib/common/widgets/theme/colors/vaultflow_colors.dart | UNREVIEWED | X | — |
| B-74efe2219e5e3e9b113efc80396528503487f722 | vaultflow_app/lib/common/widgets/theme/decorators/config/acrylic_config.dart | UNREVIEWED | X | — |
| B-9586a5c31fea8f92b9563679ddbeb4e710e05664 | vaultflow_app/lib/common/widgets/theme/decorators/config/aurora_config.dart | UNREVIEWED | X | — |
| B-85a075a3ba209476264e104140c73e17e63b0217 | vaultflow_app/lib/common/widgets/theme/decorators/config/clay_config.dart | UNREVIEWED | X | — |
| B-2df5f60e23817fc324a7b6957efd0da0b6225fa5 | vaultflow_app/lib/common/widgets/theme/decorators/config/glass_config.dart | UNREVIEWED | X | — |
| B-c20805cf088aa8abe023129b26e16d72ec40d170 | vaultflow_app/lib/common/widgets/theme/decorators/config/neumorphic_config.dart | UNREVIEWED | X | — |
| B-1c21a3fb008d214aa86e0b621285ab77c566ab4e | vaultflow_app/lib/common/widgets/theme/decorators/core/decorator_base.dart | UNREVIEWED | X | — |
| B-a850a9d3f0d82ea35a9b3067b2ac7052591b5209 | vaultflow_app/lib/common/widgets/theme/decorators/core/decorator_interfaces.dart | UNREVIEWED | X | — |
| B-aba4bca69e21e5cd20e1dd6528c0944eee82daf0 | vaultflow_app/lib/common/widgets/theme/decorators/core/decorator_metrics.dart | UNREVIEWED | X | — |
| B-9bc399d5495912dc596445b2eaca343e2656eb23 | vaultflow_app/lib/common/widgets/theme/decorators/core/decorator_notifier.dart | UNREVIEWED | X | — |
| B-1d2dabaddf25b02f8921fbed317f7fbc7366c135 | vaultflow_app/lib/common/widgets/theme/decorators/core/decorator_registry.dart | UNREVIEWED | X | — |
| B-eb47748568a92ab9794bf4ce58a24d5b8bbcfe7f | vaultflow_app/lib/common/widgets/theme/decorators/core/generated_registry.dart | UNREVIEWED | X | — |
| B-2cb5df5d0e59838a1a5561ced17319a9795d389a | vaultflow_app/lib/common/widgets/theme/decorators/effects/acrylic_effect.dart | UNREVIEWED | X | — |
| B-c637b86b27257398a6a3218ee3c5dd11511c1b10 | vaultflow_app/lib/common/widgets/theme/decorators/effects/aurora_effect.dart | UNREVIEWED | X | — |
| B-70bffb19efb7c9c14f28d5d25a6d51ca8d7c0389 | vaultflow_app/lib/common/widgets/theme/decorators/effects/clay_effect.dart | UNREVIEWED | X | — |
| B-6b9b05e7c4f80542054d561fb5cc9aaff770859f | vaultflow_app/lib/common/widgets/theme/decorators/effects/glass_effect.dart | UNREVIEWED | X | — |
| B-dc897fec044fcb5e5009cc60c6de9170d015873b | vaultflow_app/lib/common/widgets/theme/decorators/effects/neumorphic_effect.dart | UNREVIEWED | X | — |
| B-5053e3b620f1a2e299431ed2e3ad2f00f25d28f6 | vaultflow_app/lib/common/widgets/theme/decorators/exports/decorators.dart | UNREVIEWED | REPORT | — |
| B-935f3b3701f14f64d8aa8f0881f52d2a0821a224 | vaultflow_app/lib/common/widgets/theme/decorators/extensions/dynamic_decorator_extensions.dart | UNREVIEWED | X | — |
| B-bf6cfa171dedec4494b010fe166e6a646dbbe4c0 | vaultflow_app/lib/common/widgets/theme/decorators/utilities/color_converter.dart | UNREVIEWED | X | — |
| B-efab4b50db38211af0369cc494b31e99403f4bb6 | vaultflow_app/lib/common/widgets/theme/decorators/utilities/decorator_mixin.dart | UNREVIEWED | X | — |
| B-fdd5c50a83c98de414e3b455630f6a1de76cad79 | vaultflow_app/lib/common/widgets/theme/decorators/utilities/decorator_utils.dart | UNREVIEWED | X | — |
| B-861617acf971ded3c5df9ea36fcd3873c0337705 | vaultflow_app/lib/common/widgets/theme/decorators/utilities/icon_registry.dart | UNREVIEWED | X | — |
| B-2aacb19dc37f0a831fd8323f1e0d89a2af589cb5 | vaultflow_app/lib/common/widgets/theme/decorators/widgets/decorator_color_picker_widget.dart | UNREVIEWED | X | — |
| B-21199e55111c6968e4bfb5472af060e3ac2aef3f | vaultflow_app/lib/common/widgets/theme/decorators/widgets/decorator_panel_widget.dart | UNREVIEWED | X | — |
| B-e5a7b0ee7d43131dd18a45e8562dcf58bfaca67b | vaultflow_app/lib/common/widgets/theme/decorators/widgets/decorator_selector_widget.dart | UNREVIEWED | X | — |
| B-fe5c608a7c95b75c97b2cfc308710c15ce3971ae | vaultflow_app/lib/common/widgets/theme/theme.dart | UNREVIEWED | X | — |
| B-d2433ea20af6b2c52d4d63b9e37d701f35a0084d | vaultflow_app/lib/common/widgets/theme/typography_extension.dart | UNREVIEWED | X | — |
| B-498db61120be37aeacd18f4e0c82b7dee0031827 | vaultflow_app/lib/core/config/config_loader.dart | UNREVIEWED | X | — |
| B-0120b4ed50203515ec32143da6a0c77fe07897e4 | vaultflow_app/lib/core/db/core/db_config.dart | UNREVIEWED | X | — |
| B-f35bad9e879d26718de41eb4d705504563a878de | vaultflow_app/lib/core/db/core/db_repository.dart | UNREVIEWED | X | — |
| B-1489b62e53a50b8a19e872e976236429d4e50ef0 | vaultflow_app/lib/core/db/core/migration_metadata.dart | UNREVIEWED | X | — |
| B-244c39e6cd5624bbf965a26f5a39560e611acaf0 | vaultflow_app/lib/core/db/core/repository_registration.dart | UNREVIEWED | X | — |
| B-961be3959e3639ee569423455c13d133b581373c | vaultflow_app/lib/core/db/engine/introspection.dart | UNREVIEWED | X | — |
| B-6ca2edd0e9a368841046bdcf99eb90fc1327ca99 | vaultflow_app/lib/core/db/offline/sync_manager.g.dart | UNREVIEWED | SYNC | — |
| B-d82994d892a4815867ba40d054cf274eeafc3b99 | vaultflow_app/lib/core/db/registry/repository_registry.dart | UNREVIEWED | X | — |
| B-6cafbeba744e310e51112bc2e901e59adef02f31 | vaultflow_app/lib/core/db/registry/table_registry.dart | UNREVIEWED | X | — |
| B-54a704679ecaacd3bd13c9a9899b0253dd4cca3c | vaultflow_app/lib/core/db/schema_migrations.dart | UNREVIEWED | X | — |
| B-30fa39290f958d2ebb72d7b74572b77a391a313a | vaultflow_app/lib/core/db/schema_repositories.dart | UNREVIEWED | X | — |
| B-059aa7d1a17b3ff528e1c349663e1bb35fa18d17 | vaultflow_app/lib/core/domain/paginated_result.dart | UNREVIEWED | X | — |
| B-fd0e9f20a62d7c89456795e5060f311e02f422e4 | vaultflow_app/lib/core/error/exception.dart | UNREVIEWED | X | — |
| B-f22045c41982905daece66189b7c3517e1b02449 | vaultflow_app/lib/core/error/failure.dart | UNREVIEWED | X | — |
| B-ed4e18354ede5ddb6d3dd8a7bc41d118d5c2655c | vaultflow_app/lib/core/extensions/string_extension.dart | UNREVIEWED | X | — |
| B-6e33ad1dbb3ec0246707b1eeb2f0480265096818 | vaultflow_app/lib/core/fonts/font_config.dart | UNREVIEWED | X | — |
| B-298327bad48ca6236ee4449821bacdd6f563201e | vaultflow_app/lib/core/fonts/font_cubit.dart | UNREVIEWED | X | — |
| B-d6ba942cb6cffecdca4801cf90813073a9ab60e9 | vaultflow_app/lib/core/fonts/font_repository.dart | UNREVIEWED | X | — |
| B-497f050372d116541b05241c2f15ceefb84e912a | vaultflow_app/lib/core/fonts/font_state.dart | UNREVIEWED | X | — |
| B-b48514adf846180463334392809178e4f1f87e7b | vaultflow_app/lib/core/infrastructure/battery_optimization_service.dart | UNREVIEWED | X | — |
| B-3cc1cf4eed9fd78e109c09a2197eaa46d8c02462 | vaultflow_app/lib/core/infrastructure/data/services/file_picker_service_impl.dart | UNREVIEWED | X | — |
| B-49bc449d6acc92ef77b6149caaaecf734f4854eb | vaultflow_app/lib/core/infrastructure/data/services/system_settings_service_impl.dart | UNREVIEWED | X | — |
| B-5ba360fecb78046fc4bc602f073aeb465a478f3f | vaultflow_app/lib/core/infrastructure/data/services/url_service_impl.dart | UNREVIEWED | X | — |
| B-fe896554160a8d7fcfd041fe6e64b133fa3a97a6 | vaultflow_app/lib/core/infrastructure/di/infrastructure_module.dart | UNREVIEWED | X | — |
| B-4c7294b6f3105f6882f05dbb9b767ad37718cd0e | vaultflow_app/lib/core/infrastructure/domain/entities/picked_file.dart | UNREVIEWED | X | — |
| B-f1dcf8de5144d18c51ef47a93bf0cfc70a04e835 | vaultflow_app/lib/core/infrastructure/domain/services/device_info_service.dart | UNREVIEWED | X | — |
| B-7180bd6c836aea4400607a82bcbeb8d4c92c85d8 | vaultflow_app/lib/core/infrastructure/domain/services/file_picker_service.dart | UNREVIEWED | X | — |
| B-f3810a10a24dba80a8ea05c0fab5f6f32c7e8bd1 | vaultflow_app/lib/core/infrastructure/domain/services/system_settings_service.dart | UNREVIEWED | X | — |
| B-39b98c80a166dbd65499496478bdcb7ac0fbd673 | vaultflow_app/lib/core/infrastructure/domain/services/url_service.dart | UNREVIEWED | X | — |
| B-37a1f3017c08c62c19373aedb5f484937fe4f942 | vaultflow_app/lib/core/localization/di/localization_module.dart | UNREVIEWED | X | — |
| B-6c0009a6c88522459f111ba0850fe0f531eac335 | vaultflow_app/lib/core/localization/l10n_extensions.dart | UNREVIEWED | X | — |
| B-3f9f7f8348ca8ca9376694ec235a240d3f715725 | vaultflow_app/lib/core/localization/locale_cubit.dart | UNREVIEWED | X | — |
| B-3d00e57b7555554c4f773112c03cddc809ecca98 | vaultflow_app/lib/core/localization/locale_repository.dart | UNREVIEWED | X | — |
| B-68720f038a84a1cdfeedc642f9841f8b85833bad | vaultflow_app/lib/core/localization/locale_repository_impl.dart | UNREVIEWED | X | — |
| B-9c25d951bfb583768189c59a3bc11eed2a95f1a0 | vaultflow_app/lib/core/localization/locale_resolution.dart | UNREVIEWED | X | — |
| B-58979b0c719cf04016f614dd84c4d22f0a7209cc | vaultflow_app/lib/core/localization/locale_state.dart | UNREVIEWED | X | — |
| B-f050ae1ee36cd100df05f0df59ab113583601d39 | vaultflow_app/lib/core/location/data/datasources/location_datasource.dart | UNREVIEWED | X | — |
| B-d6ce7cb303534103e063b4fce42a6f2ab8bb3718 | vaultflow_app/lib/core/location/data/models/user_position_model.dart | UNREVIEWED | X | — |
| B-59cf31ff837f69c6c3ccd9f63825a9cc27d81815 | vaultflow_app/lib/core/location/data/repositories/location_repository_impl.dart | UNREVIEWED | X | — |
| B-c08da398df45c08f00dc888aebbbb9079d67b579 | vaultflow_app/lib/core/location/di/location_module.dart | UNREVIEWED | X | — |
| B-f70b2217952a29f42f9b64b3cbc432b9563bdf65 | vaultflow_app/lib/core/location/domain/entities/location_params.dart | UNREVIEWED | X | — |
| B-8c201e80dd5a724ec1041728054ce6ea10ea6d30 | vaultflow_app/lib/core/location/domain/entities/user_position.dart | UNREVIEWED | X | — |
| B-af7447285302c787766206617639c8d7f8f3898c | vaultflow_app/lib/core/location/domain/repositories/location_repository.dart | UNREVIEWED | X | — |
| B-238496033ffa8d4db1c1d5adfc1a845f92a91e04 | vaultflow_app/lib/core/location/domain/usecases/check_location_permission_usecase.dart | UNREVIEWED | AUTH | — |
| B-bdf1fdd9bda9a6a43e92c4c1e273a61e49cc9ec2 | vaultflow_app/lib/core/location/domain/usecases/get_current_position_usecase.dart | UNREVIEWED | X | — |
| B-c0379aeaa4935c25e28c326e9b3107f61a216efa | vaultflow_app/lib/core/location/domain/usecases/listen_location_updates_usecase.dart | UNREVIEWED | X | — |
| B-fde8aa29589f1b06868d3aeaabf5ae5dd7932e9d | vaultflow_app/lib/core/logging/data/datasources/log_console_datasource.dart | UNREVIEWED | X | — |
| B-2cd8e77c23ec21c2b4fc77a31e4cffef6fdd82bb | vaultflow_app/lib/core/logging/data/datasources/log_file_datasource.dart | UNREVIEWED | X | — |
| B-de9db844063ce9f508b3b9b44dc2187ab9879fee | vaultflow_app/lib/core/logging/data/datasources/log_remote_datasource.dart | UNREVIEWED | X | — |
| B-1cb774056220808f0efd78db993b2f449e65d709 | vaultflow_app/lib/core/logging/data/datasources/worker_log_database_datasource.dart | UNREVIEWED | X | — |
| B-b550c58251cac726dcc6c2b60043da2cb1419c78 | vaultflow_app/lib/core/logging/data/datasources/worker_log_file_datasource.dart | UNREVIEWED | X | — |
| B-1fb1fe2ac5916e52881a11f1c4970825578f6ed5 | vaultflow_app/lib/core/logging/data/datasources/worker_log_isolate_datasource.dart | UNREVIEWED | X | — |
| B-29080d988f259c771f999f4df212edf7064eea35 | vaultflow_app/lib/core/logging/data/local/daos/log_dao.dart | UNREVIEWED | X | — |
| B-330073246ae4717f7d9c19badef308d047330928 | vaultflow_app/lib/core/logging/data/local/daos/log_dao.g.dart | UNREVIEWED | X | — |
| B-3e38939839709f6614b4c7cbaeb7271646b70d1d | vaultflow_app/lib/core/logging/data/local/database/logging_db_module.dart | UNREVIEWED | X | — |
| B-8af616ebcaa3cffd6ed9801e1a6348756313da09 | vaultflow_app/lib/core/logging/data/local/tables/logs_table.dart | UNREVIEWED | X | — |
| B-d7c31b07ab9eda283f668aed9658f30a02e07d13 | vaultflow_app/lib/core/logging/data/repositories/log_repository_impl.dart | UNREVIEWED | X | — |
| B-9b46453ba84444e5d2f946e272a968f2cd609eda | vaultflow_app/lib/core/logging/data/repositories/log_routing_repository_impl.dart | UNREVIEWED | X | — |
| B-ce1684cd81c189225443c3b9cc81ed3541ba204c | vaultflow_app/lib/core/logging/data/utils/log_buffer.dart | UNREVIEWED | X | — |
| B-00537731bb12e0738e3e033e93c0734c95e4017f | vaultflow_app/lib/core/logging/data/utils/log_compressor.dart | UNREVIEWED | X | — |
| B-581d58af23b63a1957f0ad492b43564f2cb2d6c0 | vaultflow_app/lib/core/logging/data/utils/log_redactor.dart | UNREVIEWED | X | — |
| B-fbee474a870c83544568c64c873b1a0b6887ba41 | vaultflow_app/lib/core/logging/di/logging_module.dart | UNREVIEWED | X | — |
| B-33883758dea6ccac6be10c8a1451d88f66f5b134 | vaultflow_app/lib/core/logging/domain/entities/log_entry.dart | UNREVIEWED | X | — |
| B-8bf902427760371e725c017293cfb2317b7039bc | vaultflow_app/lib/core/logging/domain/entities/log_sink_descriptor.dart | UNREVIEWED | X | — |
| B-92c989e33001e4715e850a37655bb0592d9ed481 | vaultflow_app/lib/core/logging/domain/enums/log_level.dart | UNREVIEWED | X | — |
| B-9cf3154a8cc3ff534ae8efab5e34c4e1e304bd19 | vaultflow_app/lib/core/logging/domain/enums/log_origin.dart | UNREVIEWED | X | — |
| B-c6cca9ae7d261e3d3fa39aa43f498386e7faeb1f | vaultflow_app/lib/core/logging/domain/extensions/logger_extensions.dart | UNREVIEWED | X | — |
| B-98590251449e7c248ad15f459874d302943b7b1d | vaultflow_app/lib/core/logging/domain/repositories/log_repository.dart | UNREVIEWED | X | — |
| B-c645175314ce783f7a2379504b029f885fe1b408 | vaultflow_app/lib/core/logging/domain/repositories/log_routing_repository.dart | UNREVIEWED | X | — |
| B-cf00c69b2ea3a017cdc9fd619c6bed9983bb2076 | vaultflow_app/lib/core/logging/domain/services/worker_log_service.dart | UNREVIEWED | X | — |
| B-a6758aaf967e29a8958a279a459b31f50f1f6fad | vaultflow_app/lib/core/logging/domain/usecases/export_logs_usecase.dart | UNREVIEWED | REPORT | — |
| B-9c8d2157d9121958fc27771ba995980ba45f5087 | vaultflow_app/lib/core/logging/domain/usecases/flush_logs_usecase.dart | UNREVIEWED | X | — |
| B-574d210419f5e850ad1c224bab675d6980b47c67 | vaultflow_app/lib/core/logging/domain/usecases/log_message_usecase.dart | UNREVIEWED | X | — |
| B-d82863b213cb3566ed63518fd45e702ac6d9afed | vaultflow_app/lib/core/logging/domain/usecases/prune_logs_usecase.dart | UNREVIEWED | X | — |
| B-854830e9ff6f85a4b9310b04ada822a49f426551 | vaultflow_app/lib/core/logging/logging_config.dart | UNREVIEWED | X | — |
| B-a012d43ee3e0dc4b56c565996056e826eff1d709 | vaultflow_app/lib/core/logging/worker/log_worker_bootstrap.dart | UNREVIEWED | X | — |
| B-ee33bb7f04228a25d11fbe4e6d77bb737a9882df | vaultflow_app/lib/core/module/feature_module.dart | UNREVIEWED | X | — |
| B-474232d9eeb14f3c0b635cdb5760ed4b4ce0a846 | vaultflow_app/lib/core/monitoring/app_observer.dart | UNREVIEWED | X | — |
| B-baa4b4b3f14a348d04e124d6f0a27c60c652860c | vaultflow_app/lib/core/monitoring/core/adaptive_timer_observer.dart | UNREVIEWED | X | — |
| B-53691fb4f2f9d29299a1610461c8c608c8761346 | vaultflow_app/lib/core/monitoring/core/event_bridge.dart | UNREVIEWED | X | — |
| B-5a0fd39cc71100840361cc71c1fc1b32343a4328 | vaultflow_app/lib/core/monitoring/core/observer_bus.dart | UNREVIEWED | X | — |
| B-59d321446c1eba57ed53c6fd835067eb1c7a25e7 | vaultflow_app/lib/core/monitoring/core/observer_config.dart | UNREVIEWED | X | — |
| B-ef1f4ea3cce12a6352cd1c8237be5744dd885716 | vaultflow_app/lib/core/monitoring/core/observer_contract.dart | UNREVIEWED | X | — |
| B-275399e984fa8f8ae64ab6a17726c16016f3af72 | vaultflow_app/lib/core/monitoring/core/observer_event.dart | UNREVIEWED | X | — |
| B-91b17986a48fa02be13edd5d9ba50768a272c387 | vaultflow_app/lib/core/monitoring/core/observer_manager.dart | UNREVIEWED | X | — |
| B-637fea2ece7c5171d64aa30d84c2374f5655dfc9 | vaultflow_app/lib/core/monitoring/core/observer_registry.dart | UNREVIEWED | X | — |
| B-aad15b1c54dba3c145e62d3c9fae2cc11bf9df4c | vaultflow_app/lib/core/monitoring/di/monitoring_module.dart | UNREVIEWED | X | — |
| B-9db38ff93e3f438d091c65a532aa6878cf58ea38 | vaultflow_app/lib/core/monitoring/diagnostics/observer_diagnostics.dart | UNREVIEWED | X | — |
| B-e9118b86e1c90926f1e65d04305c62ff72dd6005 | vaultflow_app/lib/core/monitoring/observers/connectivity_observer.dart | UNREVIEWED | PLAT | — |
| B-267de03405bffe0c118c9e1fd5b62d3b3a1f5701 | vaultflow_app/lib/core/monitoring/observers/lifecycle_observer.dart | UNREVIEWED | X | — |
| B-f45e7699de0c5f62393c3511425b3877a6cbe801 | vaultflow_app/lib/core/monitoring/observers/location_observer.dart | UNREVIEWED | X | — |
| B-47b2a259fb161f72225aa09f5089f2becee09b18 | vaultflow_app/lib/core/network/connectivity/connectivity.dart | UNREVIEWED | PLAT | — |
| B-4443a3f3bb2948808186024bc7b98c8890e4eca0 | vaultflow_app/lib/core/network/connectivity/connectivity_adapter.dart | UNREVIEWED | PLAT | — |
| B-e4841bc3e3077b893b88761eb612e05c65226922 | vaultflow_app/lib/core/network/connectivity/connectivity_state.dart | UNREVIEWED | PLAT | — |
| B-99b1d670a3eef896846a89065b014496d89eeb8a | vaultflow_app/lib/core/network/connectivity/connectivity_types.dart | UNREVIEWED | PLAT | — |
| B-38c71886e77fe5ee15cfcd62a101d75fe49d1626 | vaultflow_app/lib/core/network/data/datasources/connectivity_datasource.dart | UNREVIEWED | PLAT | — |
| B-542803ede51d8820f2bd976b9de00955012a6e9c | vaultflow_app/lib/core/network/data/repositories/connectivity_repository_impl.dart | UNREVIEWED | PLAT | — |
| B-10bcb9951f68a1d1b7c5fe5e5ad4a35dc90cf4d0 | vaultflow_app/lib/core/network/di/network_module.dart | UNREVIEWED | PLAT | — |
| B-0cc4f93e7498bcffce87ab94c30d908f875a4cdf | vaultflow_app/lib/core/network/domain/entities/connectivity_status.dart | UNREVIEWED | PLAT | — |
| B-810610690a35c6b06baad642201ba22a1bd3fa27 | vaultflow_app/lib/core/network/domain/repositories/connectivity_repository.dart | UNREVIEWED | PLAT | — |
| B-68a3b09575479e0b2e330d3f4f70035f4081cecd | vaultflow_app/lib/core/network/interceptors/circuit_breaker_interceptor.dart | PARTIALLY_REVIEWED | PLAT | BR-20 MOB-06 |
| B-6dfbe46f2a8a650e226c75df33333d8b9a6db8e0 | vaultflow_app/lib/core/network/interceptors/server_unreachable_interceptor.dart | UNREVIEWED | PLAT | — |
| B-1fb6bb21ee1197144af0b5f44e0f6a65695285ae | vaultflow_app/lib/core/network/interceptors/tracing_interceptor.dart | UNREVIEWED | PLAT | — |
| B-abbeed77305fab561fd38b66fbefbe4ddef01665 | vaultflow_app/lib/core/notifications/analytics/notification_analytics.dart | UNREVIEWED | ALERT | — |
| B-3de707decca2b858231db587b34957b74198cda3 | vaultflow_app/lib/core/notifications/analytics/notification_trace.dart | UNREVIEWED | ALERT | — |
| B-e8ce56edc6310aab213ded1f3b55b68f57fd7d0b | vaultflow_app/lib/core/notifications/config/notification_remote_config_adapter.dart | UNREVIEWED | ALERT | — |
| B-22b6b20557c4e325803a194641f8ca50eb022ca6 | vaultflow_app/lib/core/notifications/data/constants/fcm_endpoints.dart | UNREVIEWED | ALERT | — |
| B-b8789baf5999883133c274dab972117dd7b84250 | vaultflow_app/lib/core/notifications/data/datasources/notification_preferences_local_datasource.dart | UNREVIEWED | ALERT | — |
| B-6bb8941e1077e84085d66cb11493ca00dcaf312b | vaultflow_app/lib/core/notifications/di/notification_module.dart | UNREVIEWED | ALERT | — |
| B-a3dd28ecea4170bf013661f40324433645227f55 | vaultflow_app/lib/core/notifications/domain/models/notification_action.dart | UNREVIEWED | ALERT | — |
| B-51ead46cf45031dd720924d8925ff7871aa16182 | vaultflow_app/lib/core/notifications/domain/models/notification_payload.dart | UNREVIEWED | ALERT | — |
| B-d9bb53a0a1375b93a8c10339007e8e15f01e9b47 | vaultflow_app/lib/core/notifications/domain/models/pending_notification.dart | UNREVIEWED | ALERT | — |
| B-a204cdfbfe8f88dd7bf161b3f336cbe5afef1889 | vaultflow_app/lib/core/notifications/domain/repositories/notification_preferences_repository.dart | UNREVIEWED | ALERT | — |
| B-a69990b750af40fd461d18731ad2dc4b10111a1e | vaultflow_app/lib/core/notifications/domain/repositories/push_repository.dart | UNREVIEWED | ALERT | — |
| B-3c5725c674dbb8d419accbc60c1edc455412819f | vaultflow_app/lib/core/notifications/domain/usecases/get_notification_preferences_usecase.dart | UNREVIEWED | ALERT | — |
| B-b81485940626ef30eeb99401a5aa4274a87ce8f5 | vaultflow_app/lib/core/notifications/domain/usecases/save_notification_preferences_usecase.dart | UNREVIEWED | ALERT | — |
| B-9ca511804c181fa0d4099ed81d482880e007a2e9 | vaultflow_app/lib/core/notifications/errors/notification_exceptions.dart | UNREVIEWED | ALERT | — |
| B-ea7e892a150ffe2261dd371d2939700e4292f1a1 | vaultflow_app/lib/core/notifications/handlers/background_message_handler.dart | UNREVIEWED | ALERT | — |
| B-43c2cbb989126d11d04b9c21bd44ba9d9abd5443 | vaultflow_app/lib/core/notifications/handlers/firebase_message_handler.dart | UNREVIEWED | ALERT | — |
| B-94f8ee63017e95969b5420f4c9e115be89abf155 | vaultflow_app/lib/core/notifications/handlers/notification_click_handler.dart | UNREVIEWED | ALERT | — |
| B-7e748070a84e3a340c6fd15f307c8477152b4095 | vaultflow_app/lib/core/notifications/handlers/reverb_subscription_manager.dart | PARTIALLY_REVIEWED | AUTH | MOB-09 MOB-11 |
| B-809ec4384e5584896673633239403a6b548091e5 | vaultflow_app/lib/core/notifications/local/local_notification_datasource.dart | UNREVIEWED | ALERT | — |
| B-5a5e7d304903bbc71619dd674f6bac70fc0eea8e | vaultflow_app/lib/core/notifications/notification_config.dart | UNREVIEWED | ALERT | — |
| B-72fec0690873de7459f34aaf1e87664f065cc499 | vaultflow_app/lib/core/notifications/permission/notification_permission_service.dart | PARTIALLY_REVIEWED | ALERT | MOB-10 |
| B-72c150e0f40bcac52d6b1eca05af4425ceb7612b | vaultflow_app/lib/core/notifications/ports/domain_notification_usecases.dart | UNREVIEWED | ALERT | — |
| B-6f91d4892cba533b0a8331f4381039901f803853 | vaultflow_app/lib/core/notifications/ports/notification_message_handler.dart | UNREVIEWED | ALERT | — |
| B-f27443f68bfd1225565c6e12b07c37f1b6b4a16b | vaultflow_app/lib/core/notifications/ports/notification_port.dart | UNREVIEWED | ALERT | — |
| B-fe50ea8bc707a22f7b051a99e0f540df740eaacf | vaultflow_app/lib/core/notifications/ports/push_token_port.dart | UNREVIEWED | AUTH | — |
| B-bf5d09bbfe24f0f6547fb8cb935bd0b3dcbcef17 | vaultflow_app/lib/core/notifications/push/push_token_datasource.dart | UNREVIEWED | AUTH | — |
| B-a941060a5be555ec27c08847529608699fa79de3 | vaultflow_app/lib/core/notifications/push/push_token_refresh_handler.dart | UNREVIEWED | AUTH | — |
| B-4c6fc74e26eeac7047b77e3d9f626607b9e5b599 | vaultflow_app/lib/core/notifications/push/register_push_token_usecase.dart | PARTIALLY_REVIEWED | AUTH | MOB-09 MOB-11 |
| B-1ef630b235be8303fef21bd36fd72dc526b26c78 | vaultflow_app/lib/core/notifications/resilience/local_fallback_strategy.dart | UNREVIEWED | ALERT | — |
| B-10e600803b2ec8d9bf5ef4cd3b0fe98ac6f8ac5c | vaultflow_app/lib/core/notifications/resilience/platform_constraints_handler.dart | UNREVIEWED | ALERT | — |
| B-403fd19ef1ca71426b6688ab6595ff19f000f79d | vaultflow_app/lib/core/notifications/reverb/mixins/reverb_subscription_mixin.dart | UNREVIEWED | AUTH | — |
| B-a70776e34f32b3b10ad1d2edcb0bddbf6ca035b6 | vaultflow_app/lib/core/notifications/reverb/reverb_auth_handler.dart | UNREVIEWED | AUTH | — |
| B-bb93bfc222452699233d027985380bb5f9b0b1fa | vaultflow_app/lib/core/notifications/reverb/reverb_channel_service.dart | PARTIALLY_REVIEWED | ALERT | MOB-09 MOB-11 |
| B-5e69d2d8a778e572349bc0dceb2c9648201f0636 | vaultflow_app/lib/core/notifications/reverb/reverb_channels.dart | UNREVIEWED | ALERT | — |
| B-209204f522c286aeb301788067c3eefded5ecbc7 | vaultflow_app/lib/core/notifications/reverb/reverb_client.dart | UNREVIEWED | ALERT | — |
| B-353ac24d55522ff6f5662d7db04f994b7a649d81 | vaultflow_app/lib/core/notifications/reverb/reverb_config.dart | UNREVIEWED | ALERT | — |
| B-00ff11ea0b98c91bcad1a0bcf62aca0122d4905d | vaultflow_app/lib/core/notifications/reverb/reverb_connection_manager.dart | UNREVIEWED | ALERT | — |
| B-b08edd08a3620da05c98ecedac984bbebcccf804 | vaultflow_app/lib/core/notifications/reverb/reverb_event_mapper.dart | UNREVIEWED | ALERT | — |
| B-5bc94dcf23c5ce88406f1c8e6bfa91b52b01b7f8 | vaultflow_app/lib/core/notifications/reverb/reverb_metrics.dart | UNREVIEWED | ALERT | — |
| B-5cbd6ce55ff145a3325b67fcea0fa2996be2ec73 | vaultflow_app/lib/core/notifications/reverb/reverb_notification_integrator.dart | UNREVIEWED | ALERT | — |
| B-629dd6a5d0002755ad4e688b7fb1fcc597e5f699 | vaultflow_app/lib/core/notifications/reverb/reverb_resilience_strategy.dart | UNREVIEWED | ALERT | — |
| B-f506c79a25471ae3beb059aa52df1faac839d02a | vaultflow_app/lib/core/notifications/routing/notification_router.dart | UNREVIEWED | ALERT | — |
| B-2b8ee88a55b3ad5452f77f390d77d3fdf7fc896a | vaultflow_app/lib/core/notifications/security/multi_tenant_notification_strategy.dart | UNREVIEWED | AUTH | — |
| B-79526d2759ee8aa84b7144b34764f5d04c7e7208 | vaultflow_app/lib/core/notifications/ui/notification_settings_entry.dart | UNREVIEWED | ALERT | — |
| B-ddc30e5716eca47cd4b24c9da57d7be5c5acaea6 | vaultflow_app/lib/core/presentation/error_listener_builder.dart | UNREVIEWED | X | — |
| B-6ecc67231ff93aad4f923b247ad21ccd6c156782 | vaultflow_app/lib/core/routing/observers/analytics_route_observer.dart | UNREVIEWED | PROJ | — |
| B-619a7ef924568de0d344a679e21e2f73274f0f3e | vaultflow_app/lib/core/tasks/data/datasources/task_storage_datasource.dart | UNREVIEWED | X | — |
| B-417abaa477f9e83448b97e8ad65da9390bfea9ba | vaultflow_app/lib/core/tasks/data/datasources/workmanager_datasource.dart | UNREVIEWED | X | — |
| B-9262a7f9f96559fece08499a2893492c2d949492 | vaultflow_app/lib/core/tasks/data/repositories/background_task_repository_impl.dart | UNREVIEWED | X | — |
| B-d41c41f0fddf6b6496c63a56a4b402c9e761b019 | vaultflow_app/lib/core/tasks/data/services/communication_service_impl.dart | UNREVIEWED | X | — |
| B-1e6986a0530ccdabd1b052f2f78249e28e3dd64c | vaultflow_app/lib/core/tasks/data/services/foreground_service_impl.dart | UNREVIEWED | X | — |
| B-3e8e49070c424523940a98f31f1df982eb566d65 | vaultflow_app/lib/core/tasks/di/tasks_module.dart | UNREVIEWED | X | — |
| B-8633053c98d917414ef25fca531920f6fa4df267 | vaultflow_app/lib/core/tasks/domain/entities/background_task.dart | UNREVIEWED | X | — |
| B-eb670c1390c344483457dceeedee1421ee689ca8 | vaultflow_app/lib/core/tasks/domain/entities/task_constraints.dart | UNREVIEWED | X | — |
| B-e64287c30584a8d743d97b5c2da06483e7ce5cf6 | vaultflow_app/lib/core/tasks/domain/entities/task_result.dart | UNREVIEWED | X | — |
| B-80077fcdc0e81dfb4a160c4b18f38ab857925a80 | vaultflow_app/lib/core/tasks/domain/ports/task_logger_port.dart | UNREVIEWED | X | — |
| B-0c912521138321c00e8cb64dc1d357f5e9fe8318 | vaultflow_app/lib/core/tasks/domain/repositories/background_task_repository.dart | UNREVIEWED | X | — |
| B-cde9b70daff6ea0901add0cf3442a0c39984150a | vaultflow_app/lib/core/tasks/domain/services/communication_service.dart | UNREVIEWED | X | — |
| B-9da38a4bd02cdb4b6854227d3a60d9bd371cf145 | vaultflow_app/lib/core/tasks/domain/services/foreground_service.dart | UNREVIEWED | X | — |
| B-46ef02ea5114b49dfb981685a90f6cee061f2366 | vaultflow_app/lib/core/tasks/infrastructure/background_task_service.dart | UNREVIEWED | X | — |
| B-3a1018495fd4ff4574d7c2124129acc694416eef | vaultflow_app/lib/core/theme/di/theme_module.dart | UNREVIEWED | X | — |
| B-782a257340cbd52bf3c57b469299f9c5426d7f83 | vaultflow_app/lib/core/usecases/usecase.dart | UNREVIEWED | X | — |
| B-1a064a12aafdb94a971cbbe7226b4d7e10ebf389 | vaultflow_app/lib/core/utils/date/date_time_utils.dart | UNREVIEWED | X | — |
| B-0ef3dfec9e157fa88853c835c914d4b15d427d0f | vaultflow_app/lib/core/utils/stream_listenable.dart | UNREVIEWED | X | — |
| B-a56d169a5c6e5d3c20ea136b675fe1ae3ce929d6 | vaultflow_app/lib/core/utils/utils.dart | UNREVIEWED | X | — |
| B-17dec9839132a17540928c6209b028bf4211cea9 | vaultflow_app/lib/features/assets/data/repositories/asset_repository_impl.dart | PARTIALLY_REVIEWED | MARK | MOB-06 BR-09 |
| B-4b31a2dc60e35f39e7c9396ee5a84bba8f58a3c6 | vaultflow_app/lib/features/assets/domain/entities/asset_entity.dart | UNREVIEWED | MARK | — |
| B-e6d6e9038280a49b682dc21c46d95ae718529e20 | vaultflow_app/lib/features/assets/domain/repositories/asset_repository.dart | UNREVIEWED | MARK | — |
| B-f0c25e1c79e5415658a5800a82a7af3360836787 | vaultflow_app/lib/features/assets/presentation/pages/assets_page.dart | UNREVIEWED | MARK | — |
| B-2c9182df3ca23dce77493d25ff11bfbc1a5efe7d | vaultflow_app/lib/features/auth/auth_config.dart | UNREVIEWED | AUTH | — |
| B-1745e22433ad075d1918d5ed13263d1320df105c | vaultflow_app/lib/features/auth/data/constants/auth_endpoints.dart | UNREVIEWED | AUTH | — |
| B-3ce9dbd61d6e5e20c68425f4a691c435b2511a96 | vaultflow_app/lib/features/auth/data/models/company_model.dart | UNREVIEWED | AUTH | — |
| B-354975dba72b243579830d7e53e6e9a0bb709e96 | vaultflow_app/lib/features/auth/data/models/employee_model.dart | UNREVIEWED | AUTH | — |
| B-ae7cc46371a43af69dfd9ee43087f55f1e633541 | vaultflow_app/lib/features/auth/data/models/work_schedule_model.dart | UNREVIEWED | AUTH | — |
| B-8dcee579999f3aef3784f77c41c4262fc2262989 | vaultflow_app/lib/features/auth/di/auth_module.dart | UNREVIEWED | AUTH | — |
| B-44b247c5dfba4178a3c2dc36ef679ae2c85eeb46 | vaultflow_app/lib/features/auth/domain/entities/auth_result_entity.dart | UNREVIEWED | AUTH | — |
| B-03f763e2160fba916d225c487cc969e4384f9eda | vaultflow_app/lib/features/auth/domain/entities/policy.dart | UNREVIEWED | AUTH | — |
| B-69a8cdb266208ff27011d767fa31848e76b29d80 | vaultflow_app/lib/features/auth/domain/entities/user_entity.dart | UNREVIEWED | AUTH | — |
| B-d18259f272bc0d71501a57bedee8b5f97a007a3a | vaultflow_app/lib/features/auth/domain/entities/work_schedule.dart | UNREVIEWED | AUTH | — |
| B-cb5929bdd11f43d8c0ef29542b11128941aba3a6 | vaultflow_app/lib/features/auth/domain/repositories/auth_repository.dart | UNREVIEWED | AUTH | — |
| B-85d7d1ff47b9e247d7ce8f207b4584255c7be529 | vaultflow_app/lib/features/auth/domain/usecases/check_auth_usecase.dart | UNREVIEWED | AUTH | — |
| B-34d3431cd74a31f8d2e308275312618f782c0d53 | vaultflow_app/lib/features/auth/domain/usecases/check_permission_usecase.dart | UNREVIEWED | AUTH | — |
| B-5d7397d7d7f4aea43ec11357ca2161ce6bb1423f | vaultflow_app/lib/features/auth/domain/usecases/desktop_authorization_usecase.dart | UNREVIEWED | AUTH | — |
| B-f8f385bf76621d5a69b32e00064283cb739af573 | vaultflow_app/lib/features/auth/domain/usecases/desktop_login_usecase.dart | UNREVIEWED | AUTH | — |
| B-e149da620705f6d23d27e71d7fb376d6158ba9eb | vaultflow_app/lib/features/auth/domain/usecases/forgot_password_usecase.dart | UNREVIEWED | AUTH | — |
| B-e2e59d9704be16f3a383dd45793b4ebe5e5dbfe6 | vaultflow_app/lib/features/auth/domain/usecases/get_current_user_usecase.dart | UNREVIEWED | AUTH | — |
| B-6ab30f4567173995753e22de6a1f6d988bc1594c | vaultflow_app/lib/features/auth/domain/usecases/get_last_email_usecase.dart | UNREVIEWED | AUTH | — |
| B-8e6c2ff681f765379f4a0ca25b575255c7251407 | vaultflow_app/lib/features/auth/domain/usecases/login_usecase.dart | UNREVIEWED | AUTH | — |
| B-d2e4c9616226b6af7e97b03fbd2c7dee7a9264e0 | vaultflow_app/lib/features/auth/domain/usecases/logout_usecase.dart | UNREVIEWED | AUTH | — |
| B-4fc526616ac0a5f43443dcc8462335978e229aef | vaultflow_app/lib/features/auth/domain/usecases/refresh_token_usecase.dart | UNREVIEWED | AUTH | — |
| B-54ee3eec51984f967e1a8bf008e5cdbacf97dfbc | vaultflow_app/lib/features/auth/domain/usecases/resend_2fa_usecase.dart | UNREVIEWED | AUTH | — |
| B-7734fd4f7cba2c88ef76bab18933b5a7589d46be | vaultflow_app/lib/features/auth/domain/usecases/reset_password_usecase.dart | UNREVIEWED | AUTH | — |
| B-bca1dbfcaff61dde30cfcd609e8911e777f2905b | vaultflow_app/lib/features/auth/domain/usecases/save_last_email_usecase.dart | UNREVIEWED | AUTH | — |
| B-dd4729b1027e1a05faccb5b5ba3bcb553aeb5d88 | vaultflow_app/lib/features/auth/domain/usecases/verify_2fa_usecase.dart | UNREVIEWED | AUTH | — |
| B-f83810e4b0b772b89f1558a0238ef75a6ad66282 | vaultflow_app/lib/features/auth/domain/usecases/verify_reset_code_usecase.dart | UNREVIEWED | AUTH | — |
| B-40649b9473137370f30ec4cc7297c3080abb38c6 | vaultflow_app/lib/features/auth/presentation/cubit/app_shell_user_cubit.dart | UNREVIEWED | AUTH | — |
| B-6333a1ac48c1e6c44246928065a44ef1c8f92bd5 | vaultflow_app/lib/features/auth/presentation/cubit/auth_cubit.dart | UNREVIEWED | AUTH | — |
| B-ac3664de652e44167cd43f692c0336adef16b8ea | vaultflow_app/lib/features/auth/presentation/cubit/auth_state.dart | UNREVIEWED | AUTH | — |
| B-feab38884baf462b75e17643aefec9d3df32efe3 | vaultflow_app/lib/features/auth/presentation/cubit/desktop_authorization_cubit.dart | UNREVIEWED | AUTH | — |
| B-75a5c58e721f2d46c366970b2334513d71bc15c3 | vaultflow_app/lib/features/auth/presentation/cubit/desktop_login_cubit.dart | UNREVIEWED | AUTH | — |
| B-aeccb4ea3c73c1e51e21f9bd8c204528a02f58ac | vaultflow_app/lib/features/auth/presentation/cubit/forgot_password_cubit.dart | UNREVIEWED | AUTH | — |
| B-75f7061afd1d865a6dc7923bf6a5d350b7e0bf5d | vaultflow_app/lib/features/auth/presentation/cubit/forgot_password_state.dart | UNREVIEWED | AUTH | — |
| B-95f1841dd0d08182faa2f31e82f38d2a56c68871 | vaultflow_app/lib/features/auth/presentation/cubit/login_cubit.dart | UNREVIEWED | AUTH | — |
| B-c1b14275a8c70fc9d80a3aa89a7662a6dc2079bc | vaultflow_app/lib/features/auth/presentation/cubit/login_state.dart | UNREVIEWED | AUTH | — |
| B-1022ac94823742d3c3b656c7e67e95cd44157f9b | vaultflow_app/lib/features/auth/presentation/cubit/two_factor_verify_cubit.dart | UNREVIEWED | AUTH | — |
| B-1719f9fab0737a46d940e3300cfb7c023d54e41c | vaultflow_app/lib/features/auth/presentation/cubit/two_factor_verify_state.dart | UNREVIEWED | AUTH | — |
| B-b84017236c74ef88ac0668d2fcde5de95e36e875 | vaultflow_app/lib/features/auth/presentation/cubit/user_profile/user_profile_cubit.dart | UNREVIEWED | AUTH | — |
| B-03c5f049be1793b5f4506d151ca3656aa1172c69 | vaultflow_app/lib/features/auth/presentation/cubit/user_profile/user_profile_state.dart | UNREVIEWED | AUTH | — |
| B-79cf5ceba9b7827653f5ac45b7a9d54f50cc818b | vaultflow_app/lib/features/auth/presentation/pages/desktop_authorization_qr_page.dart | UNREVIEWED | AUTH | — |
| B-92d0c073196bcf5646aa5b87555d0de6b9fac8f1 | vaultflow_app/lib/features/auth/presentation/pages/desktop_login_qr_page.dart | UNREVIEWED | AUTH | — |
| B-9a5a09d1d6a60f109ad4d6755c037dca92025110 | vaultflow_app/lib/features/auth/presentation/pages/forgot_password/forgot_password_page.dart | UNREVIEWED | AUTH | — |
| B-8690686043cd43a5c2103b1ef00bd166af27f203 | vaultflow_app/lib/features/auth/presentation/pages/forgot_password/steps/forgot_password_email_step.dart | UNREVIEWED | AUTH | — |
| B-795a7256620f46347de9466969b4c6ffccebc41b | vaultflow_app/lib/features/auth/presentation/pages/forgot_password/steps/forgot_password_otp_step.dart | UNREVIEWED | AUTH | — |
| B-df5034f9e6019b1cdb6c89a73f58e42195f36239 | vaultflow_app/lib/features/auth/presentation/pages/forgot_password/steps/forgot_password_reset_step.dart | UNREVIEWED | AUTH | — |
| B-8b2994df6b6fa00cb1ad86df133cbae83abce76d | vaultflow_app/lib/features/auth/presentation/pages/forgot_password/steps/forgot_password_success_step.dart | UNREVIEWED | AUTH | — |
| B-ee98c54e00629e6c54db6cb7ac3b983392450b32 | vaultflow_app/lib/features/auth/presentation/pages/login_page.dart | UNREVIEWED | AUTH | — |
| B-da461c17e383726bf90f09d488db7f97ed4f096d | vaultflow_app/lib/features/auth/presentation/pages/two_factor_verify_page.dart | UNREVIEWED | AUTH | — |
| B-6c07ef64383bacac709574f4756e61eb8eaecbd4 | vaultflow_app/lib/features/auth/presentation/widgets/qr_detection_overlay.dart | UNREVIEWED | AUTH | — |
| B-2f9c04a3b17fd2300f75bf69abbcb376db1d12fa | vaultflow_app/lib/features/dashboard/di/dashboard_module.dart | UNREVIEWED | X | — |
| B-1a4dc4d636e3b6e7742edb9180c956bfa5216410 | vaultflow_app/lib/features/dashboard/presentation/cubit/dashboard_cubit.dart | UNREVIEWED | X | — |
| B-aa2a6fdfde4947cb73448312af5f79e0c5efa958 | vaultflow_app/lib/features/dashboard/presentation/cubit/dashboard_state.dart | UNREVIEWED | X | — |
| B-71c7f0cfa174e76e089faae2565d70d0f10802ce | vaultflow_app/lib/features/dashboard/presentation/pages/dashboard_page.dart | UNREVIEWED | X | — |
| B-bf390b700194112f8ea831e04f2cabe64e5c9218 | vaultflow_app/lib/features/dashboard/presentation/widgets/dashboard_menu.dart | UNREVIEWED | X | — |
| B-2707ec0a45cd2b8c141153ee78a60df1b7c4ec22 | vaultflow_app/lib/features/dashboard/presentation/widgets/greeting_feature_widget.dart | UNREVIEWED | X | — |
| B-42e174e65e059132060f3a99c406939517325b35 | vaultflow_app/lib/features/debug/data/datasources/database_debug_local_data_source.dart | UNREVIEWED | X | — |
| B-84b82ab799971751b0d08b203e12a673332d1acf | vaultflow_app/lib/features/debug/data/datasources/foreground_service_debug_datasource.dart | UNREVIEWED | X | — |
| B-5ef4817b0a3aeedc5aa3fe5d3b5563737aeac314 | vaultflow_app/lib/features/debug/data/datasources/location_debug_local_data_source.dart | UNREVIEWED | X | — |
| B-2ff3937ac5fb4ea0dde13afbba1582fd1b593916 | vaultflow_app/lib/features/debug/data/datasources/location_debug_remote_data_source.dart | UNREVIEWED | X | — |
| B-6b379c9f388aa52bff02cfc3451fd9ef5e987410 | vaultflow_app/lib/features/debug/data/datasources/worker_debug_local_data_source.dart | UNREVIEWED | X | — |
| B-c5be1fe1089b0aa3746214ed8b085c0667b4fadd | vaultflow_app/lib/features/debug/data/repositories/database_debug_repository_impl.dart | UNREVIEWED | X | — |
| B-945da9e6db6d5370d2f7e8276749f05ff3990e73 | vaultflow_app/lib/features/debug/data/repositories/location_debug_repository_impl.dart | UNREVIEWED | X | — |
| B-4a280507fb6c568ff2663ef6949cbe3e41ff13a3 | vaultflow_app/lib/features/debug/data/repositories/worker_debug_repository_impl.dart | UNREVIEWED | X | — |
| B-999a4477625bb8282b2784757a540487b4ff6cda | vaultflow_app/lib/features/debug/di/debug_module.dart | UNREVIEWED | X | — |
| B-65899185b0a195fe011fe7bdf64b9de6a36d3f9a | vaultflow_app/lib/features/debug/domain/entities/database_debug_info.dart | UNREVIEWED | X | — |
| B-aa3c968edced39294470a1ae3b75d7330202afab | vaultflow_app/lib/features/debug/domain/entities/foreground_service_debug_info.dart | UNREVIEWED | X | — |
| B-8bfd6fe1379857a66069b4b6aa62d55b60f3c704 | vaultflow_app/lib/features/debug/domain/entities/location_debug_info.dart | UNREVIEWED | X | — |
| B-436a0e25d3b6f91ce470fd7b5a7980c982d5da70 | vaultflow_app/lib/features/debug/domain/entities/log_debug_info.dart | UNREVIEWED | X | — |
| B-86d40e69da04b18690c9509843a888478c3b8f6d | vaultflow_app/lib/features/debug/domain/entities/log_entry.dart | UNREVIEWED | X | — |
| B-3f41d769ed324666dabfc17c0a0f01d3107cb9fd | vaultflow_app/lib/features/debug/domain/entities/worker_debug_info.dart | UNREVIEWED | X | — |
| B-b58d58975bbbc014085e0a991ef70e8211ea0ef1 | vaultflow_app/lib/features/debug/domain/enums/log_filter.dart | UNREVIEWED | X | — |
| B-6aceafc04b24d13f5a9c10ddfff8dc7924959d87 | vaultflow_app/lib/features/debug/domain/enums/log_level_enum.dart | UNREVIEWED | X | — |
| B-e0cd1dc8b2f377ce95230d7750ebc32e212e9efb | vaultflow_app/lib/features/debug/domain/enums/log_sort_order_enum.dart | UNREVIEWED | X | — |
| B-fc662889da575664d611d190a57f81991527c31e | vaultflow_app/lib/features/debug/domain/enums/log_tag_enum.dart | UNREVIEWED | X | — |
| B-017364a2cda067af993cf3d08544ce565d017e3e | vaultflow_app/lib/features/debug/domain/repositories/database_debug_repository.dart | UNREVIEWED | X | — |
| B-3036c9262d081eb160ef081b6d312db750b86bd7 | vaultflow_app/lib/features/debug/domain/repositories/location_debug_repository.dart | UNREVIEWED | X | — |
| B-4f911e3d8ce20f6d8548975e0303e43ec7ae189e | vaultflow_app/lib/features/debug/domain/repositories/worker_debug_repository.dart | UNREVIEWED | X | — |
| B-a0872c506614ea12db3a172224a89ab2eeddccfa | vaultflow_app/lib/features/debug/domain/usecases/cancel_all_workers.dart | UNREVIEWED | X | — |
| B-10c4d3744a0c1c23d4e8683963e323b097587a7c | vaultflow_app/lib/features/debug/domain/usecases/cancel_worker.dart | UNREVIEWED | X | — |
| B-81a9ae34082ed36cd23738b618edc18d625c540a | vaultflow_app/lib/features/debug/domain/usecases/clear_all_logs.dart | UNREVIEWED | X | — |
| B-654bec00f931eb647d7257c0aa866a36d240412e | vaultflow_app/lib/features/debug/domain/usecases/clear_database_table.dart | UNREVIEWED | X | — |
| B-a9e2a31a83e3f7fa1ecf39b32dba7d53e0bea963 | vaultflow_app/lib/features/debug/domain/usecases/clear_synced_data.dart | UNREVIEWED | SYNC | — |
| B-b9e51af573ef57e79ce4e5fa569ff0781ddfc699 | vaultflow_app/lib/features/debug/domain/usecases/execute_sql_query.dart | UNREVIEWED | X | — |
| B-85bbe7992ad85594cf6505afdc20ec211d0f6244 | vaultflow_app/lib/features/debug/domain/usecases/force_run_worker.dart | UNREVIEWED | X | — |
| B-8c960bba86618f0d788b2ae89c2a53e56a3dab7a | vaultflow_app/lib/features/debug/domain/usecases/get_database_header_counts.dart | UNREVIEWED | X | — |
| B-bb21bfc0002d138f55d20082a80ddfb418ccce1b | vaultflow_app/lib/features/debug/domain/usecases/get_database_tables.dart | UNREVIEWED | X | — |
| B-67f786210928ba316d706045232b1b62232ddf3f | vaultflow_app/lib/features/debug/domain/usecases/get_logs_debug_info.dart | UNREVIEWED | X | — |
| B-27e08e5d30caf4efcd22784a1fde87e3a02c4da7 | vaultflow_app/lib/features/debug/domain/usecases/get_table_data.dart | UNREVIEWED | X | — |
| B-f0693741ae26745717a2caa3f0dc3f3f8773a8ce | vaultflow_app/lib/features/debug/domain/usecases/get_worker_logs.dart | UNREVIEWED | X | — |
| B-bd2f920c5b26241e1e0fced095dffc1d0e7e38c5 | vaultflow_app/lib/features/debug/domain/usecases/get_workers_debug_info.dart | UNREVIEWED | X | — |
| B-ae8ab6b87c47f092ca4e7d750002f22eba10ab7f | vaultflow_app/lib/features/debug/domain/usecases/refresh_location_debug_info.dart | UNREVIEWED | X | — |
| B-51f023e3ea3cba86c348c4bc760a0f3eedbddd0f | vaultflow_app/lib/features/debug/domain/usecases/refresh_workers_debug_info.dart | UNREVIEWED | X | — |
| B-a5cc55b92d0bf068c3a2b168441a0b407b900472 | vaultflow_app/lib/features/debug/domain/usecases/reset_database.dart | UNREVIEWED | X | — |
| B-61f458345b8c5776318dd24890d47dd38d8eda61 | vaultflow_app/lib/features/debug/domain/usecases/send_debug_position.dart | UNREVIEWED | X | — |
| B-37646e25b822b9d2349bcafcff0d0a85986f548a | vaultflow_app/lib/features/debug/domain/usecases/watch_location_debug_info.dart | UNREVIEWED | X | — |
| B-7cf70ca520153eade58b855c95b158352c5ea2df | vaultflow_app/lib/features/debug/presentation/common/log_cubit_base.dart | UNREVIEWED | X | — |
| B-e01fc0e3f8d16ed9b7e7a2b8e29a9f3d1ce48be0 | vaultflow_app/lib/features/debug/presentation/cubit/debug_access_cubit.dart | UNREVIEWED | X | — |
| B-48c7975d8750b7651dae3a0835d598b1d6dca9b8 | vaultflow_app/lib/features/debug/presentation/debug_database/cubit/database_debug_cubit.dart | UNREVIEWED | X | — |
| B-595a69c1530da537bd9815bb1039d9985778687c | vaultflow_app/lib/features/debug/presentation/debug_database/cubit/database_debug_state.dart | UNREVIEWED | X | — |
| B-9535996e24b1370e7799836ec759e3f9ecf02399 | vaultflow_app/lib/features/debug/presentation/debug_database/pages/debug_database_page.dart | UNREVIEWED | X | — |
| B-2bf99ad74df07fd1feaa8883c3be58443dcd4fa8 | vaultflow_app/lib/features/debug/presentation/debug_database/widgets/db/db_column_selector.dart | UNREVIEWED | X | — |
| B-2a203a3ab0f862408a7858e249de148d107e0e81 | vaultflow_app/lib/features/debug/presentation/debug_database/widgets/db/db_filter_sheet.dart | UNREVIEWED | X | — |
| B-7de5212ba0e2f676be4ef129cf33a7ddcd5467af | vaultflow_app/lib/features/debug/presentation/debug_database/widgets/db/db_query_executor.dart | UNREVIEWED | X | — |
| B-77bd3a293c489ccaf84eb4327f7d296853c26689 | vaultflow_app/lib/features/debug/presentation/debug_database/widgets/db/db_record.dart | UNREVIEWED | X | — |
| B-fba84fbf39b0b5cbb6daa5477b5e143c5afda9ca | vaultflow_app/lib/features/debug/presentation/debug_database/widgets/db/db_table_selector.dart | UNREVIEWED | X | — |
| B-18221c010b798d45480c055912d0f06301068ddb | vaultflow_app/lib/features/debug/presentation/debug_database/widgets/db/db_table_viewer_section.dart | UNREVIEWED | X | — |
| B-2d24520e1c65bf3b350daaceced457fe07c40458 | vaultflow_app/lib/features/debug/presentation/debug_location/cubit/location_debug_cubit.dart | UNREVIEWED | X | — |
| B-80601a99c0fc3284c651060ebff1ba813d2ac833 | vaultflow_app/lib/features/debug/presentation/debug_location/cubit/location_debug_state.dart | UNREVIEWED | X | — |
| B-9e63dc9ad175cd74b8ebb81689c029264badf8d0 | vaultflow_app/lib/features/debug/presentation/debug_location/pages/debug_location_page.dart | UNREVIEWED | X | — |
| B-a6840d1a31bbad19cd3892437856e094768a9cac | vaultflow_app/lib/features/debug/presentation/debug_location/widgets/actions_widget.dart | UNREVIEWED | X | — |
| B-6eee67420f0bdeda6d3e027af05d5dc3ca0f0222 | vaultflow_app/lib/features/debug/presentation/debug_location/widgets/detail_item.dart | UNREVIEWED | X | — |
| B-e49ef03b6612bcfe705bc114afb15b81ab48d9c1 | vaultflow_app/lib/features/debug/presentation/debug_location/widgets/gps_status_widget.dart | UNREVIEWED | X | — |
| B-4a92d6b151a3c784f59b28ad5b1d50cfc5282cad | vaultflow_app/lib/features/debug/presentation/debug_location/widgets/technical_details_widget.dart | UNREVIEWED | X | — |
| B-04892f127689c13829f53eaffc65f38756b30e2d | vaultflow_app/lib/features/debug/presentation/debug_logs/cubit/log_debug_cubit.dart | UNREVIEWED | X | — |
| B-1359819d9788a2981951b048b4ae05a78bb3fefd | vaultflow_app/lib/features/debug/presentation/debug_logs/cubit/log_debug_state.dart | UNREVIEWED | X | — |
| B-f5304011bb3482a4f93ced070a026328d89f138b | vaultflow_app/lib/features/debug/presentation/debug_logs/pages/debug_logs_page.dart | UNREVIEWED | X | — |
| B-0e27347319e2810b995bf0ddfe03af5d003dcdd4 | vaultflow_app/lib/features/debug/presentation/debug_logs/widgets/log_details_sheet.dart | UNREVIEWED | X | — |
| B-a1f91b35484c3b89f4efa75cf9cfc667e5e69d33 | vaultflow_app/lib/features/debug/presentation/debug_logs/widgets/log_entry_tile.dart | UNREVIEWED | X | — |
| B-19a9aa2804dcf0a0884a3e05019007a8dd1516a0 | vaultflow_app/lib/features/debug/presentation/debug_logs/widgets/log_filter_sheet.dart | UNREVIEWED | X | — |
| B-aac95fe93424d0cb605bbd3a050ac9a7dc7fa5a2 | vaultflow_app/lib/features/debug/presentation/debug_notifications/cubit/notification_debug_cubit.dart | UNREVIEWED | ALERT | — |
| B-2b03b2fc7df090dcad8ebb41d240fb78707204f3 | vaultflow_app/lib/features/debug/presentation/debug_notifications/cubit/notification_debug_state.dart | UNREVIEWED | ALERT | — |
| B-a6006290543a019701b4defe48eae8cdb1f0abe9 | vaultflow_app/lib/features/debug/presentation/debug_notifications/pages/notification_debug_page.dart | UNREVIEWED | ALERT | — |
| B-11f90431432511442a11c0fba989c2ba36441b60 | vaultflow_app/lib/features/debug/presentation/debug_notifications/widgets/pending_notification_card.dart | UNREVIEWED | ALERT | — |
| B-94520c6eb491394dbf37d036b5b1cec4f21d1685 | vaultflow_app/lib/features/debug/presentation/debug_system/pages/debug_system_page.dart | UNREVIEWED | X | — |
| B-faa11ad738ced5202d457f4a7764fb48592073ca | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_datetime_cubit.dart | UNREVIEWED | X | — |
| B-45b5d4e689b3cf6861792db9ef3111b3b090267b | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_datetime_state.dart | UNREVIEWED | X | — |
| B-c1eab0d49919da7cadc7749386b90ca79fbd8592 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_display_cubit.dart | UNREVIEWED | X | — |
| B-5a3adb865d5c30657bb4c022be6c9434d6257638 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_display_state.dart | UNREVIEWED | X | — |
| B-1946854d4d6b777cb86dfc1e67ad1b77f9fd3ed6 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_inputs_cubit.dart | UNREVIEWED | X | — |
| B-cf5bfce697eea0f840f088218e0438f2545e12fb | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_inputs_state.dart | UNREVIEWED | X | — |
| B-1be283b148c7b0e762d37a3e48064ad0e8badbc3 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_layout_actions_cubit.dart | UNREVIEWED | X | — |
| B-eb475012cf93faf36e323a22a810310bb968cb43 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_layout_actions_state.dart | UNREVIEWED | X | — |
| B-0a2a4e01ef829becd38f87888337fefbe9c3569a | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_loaders_cubit.dart | UNREVIEWED | X | — |
| B-a5ab3657ed5bf8b06232d7614f34e2bc9c34ac5c | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_loaders_state.dart | UNREVIEWED | X | — |
| B-5d41b8d8325c6d33d20af868f3e874a075606373 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_selection_cubit.dart | UNREVIEWED | X | — |
| B-63b3736eec1e842e74395c471e4e39f2b8772316 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/debug_ui_selection_state.dart | UNREVIEWED | X | — |
| B-b78059aa78777fc75176936439b78f2df9b14507 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_datetime_cubit.dart | UNREVIEWED | X | — |
| B-b474f88f5abc7b6990bda6987b6045de3f858d32 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_datetime_state.dart | UNREVIEWED | X | — |
| B-b2b7dd77930d0d716e4a34b27ca7d90e6b3ffc01 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_display_cubit.dart | UNREVIEWED | X | — |
| B-979024fbddb46349cc50b150c37a8914d7ea4893 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_display_state.dart | UNREVIEWED | X | — |
| B-81c19c5a383aa70f9f3e8226c98f70772923ef11 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_inputs_cubit.dart | UNREVIEWED | X | — |
| B-573d50962ab50f2949827cdeb48da2b5c067ef21 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_inputs_state.dart | UNREVIEWED | X | — |
| B-fbbef25d06fafeee66a4833f1716237727800944 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_layout_actions_cubit.dart | UNREVIEWED | X | — |
| B-51f3d3709db01e1cdf74c026e7a8463f83337745 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_layout_actions_state.dart | UNREVIEWED | X | — |
| B-ed28047af3c074211ec268cecc388f514e110314 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_loaders_cubit.dart | UNREVIEWED | X | — |
| B-dd5d907c29f71d23a81a68393bd95f974c12a8cb | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_loaders_state.dart | UNREVIEWED | X | — |
| B-4549c9be9e3ec29b999b67863d314a8a69deaa99 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_selection_cubit.dart | UNREVIEWED | X | — |
| B-f972d535ad307164558a778fa564ead3fec62753 | vaultflow_app/lib/features/debug/presentation/debug_ui/cubit/ui_selection_state.dart | UNREVIEWED | X | — |
| B-2095a39da9ee0310682235a737490f9c169114e7 | vaultflow_app/lib/features/debug/presentation/debug_ui/pages/debug_ui_datetime_page.dart | UNREVIEWED | X | — |
| B-42c4dbc0d02da913c3ddf39d5e0e7df378c9c25c | vaultflow_app/lib/features/debug/presentation/debug_ui/pages/debug_ui_display_page.dart | UNREVIEWED | X | — |
| B-9350c4d841110100f1cfb781d9abc4511ad0c482 | vaultflow_app/lib/features/debug/presentation/debug_ui/pages/debug_ui_inputs_page.dart | UNREVIEWED | X | — |
| B-3f519b8528881ac58742bef9d51831ba141da437 | vaultflow_app/lib/features/debug/presentation/debug_ui/pages/debug_ui_layout_actions_page.dart | UNREVIEWED | X | — |
| B-1eef97b276635caee4ffa03c32a02547f28627be | vaultflow_app/lib/features/debug/presentation/debug_ui/pages/debug_ui_loaders_page.dart | UNREVIEWED | X | — |
| B-8865e381c416b00f6df5c23e474f79d05a8b1485 | vaultflow_app/lib/features/debug/presentation/debug_ui/pages/debug_ui_menu_page.dart | UNREVIEWED | X | — |
| B-d06cde56340c6fc452b7f07d82bdfc8083c4dda2 | vaultflow_app/lib/features/debug/presentation/debug_ui/pages/debug_ui_selection_page.dart | UNREVIEWED | X | — |
| B-6462e8bb5cebb30b93210994b4f056b6c9567f5a | vaultflow_app/lib/features/debug/presentation/debug_ui/widgets/class_label_widget.dart | UNREVIEWED | X | — |
| B-94936cf071cb4188138486533b31af91eeb8508a | vaultflow_app/lib/features/debug/presentation/debug_worker/cubit/worker_debug_cubit.dart | UNREVIEWED | X | — |
| B-fcb8ab16c6d7566b18260b14d68cc1393ee1967b | vaultflow_app/lib/features/debug/presentation/debug_worker/cubit/worker_debug_state.dart | UNREVIEWED | X | — |
| B-e26765fd9f04292106fad880f4b8d29377ed5fa3 | vaultflow_app/lib/features/debug/presentation/debug_worker/cubit/worker_detail_cubit.dart | UNREVIEWED | X | — |
| B-c62c89522dfe3834246b1f100da9cc88864610df | vaultflow_app/lib/features/debug/presentation/debug_worker/cubit/worker_detail_state.dart | UNREVIEWED | X | — |
| B-19857805b4e61aab4721d10cddd7dda675af6c54 | vaultflow_app/lib/features/debug/presentation/debug_worker/cubit/worker_logs_cubit.dart | UNREVIEWED | X | — |
| B-86864b5b369762a788b0bb8184f78f31e63720a3 | vaultflow_app/lib/features/debug/presentation/debug_worker/cubit/worker_logs_state.dart | UNREVIEWED | X | — |
| B-6914f0494939b48decc102058e917c8dde62a291 | vaultflow_app/lib/features/debug/presentation/debug_worker/pages/debug_worker_page.dart | UNREVIEWED | X | — |
| B-14a42b8e94fcf377048989d926f46748ef8e3e82 | vaultflow_app/lib/features/debug/presentation/debug_worker/pages/worker_detail_page.dart | UNREVIEWED | X | — |
| B-169822805fd7e8bab7309f23595928405617d6dd | vaultflow_app/lib/features/debug/presentation/debug_worker/pages/worker_logs_page.dart | UNREVIEWED | X | — |
| B-07440b2a40f45be18294c12ec7c6d0bb1cd2d96b | vaultflow_app/lib/features/debug/presentation/debug_worker/widgets/foreground/foreground_service_card.dart | UNREVIEWED | X | — |
| B-6f1e2b1170285498355cbb7e388a0d1a991d2267 | vaultflow_app/lib/features/debug/presentation/debug_worker/widgets/log_entry_card.dart | UNREVIEWED | X | — |
| B-7206fea133d91279e2cf2db6c0eb70de0745cf2b | vaultflow_app/lib/features/debug/presentation/debug_worker/widgets/worker/worker_detail_card.dart | UNREVIEWED | X | — |
| B-aa5c2ff4eab503cbe59c1fdbc0e795880744835c | vaultflow_app/lib/features/debug/presentation/debug_worker/widgets/worker/worker_logs_menu_sheet.dart | UNREVIEWED | X | — |
| B-c0c285adf32cca2a22f90f71afd53d110d346fc6 | vaultflow_app/lib/features/debug/presentation/debug_worker/widgets/worker/worker_menu_sheet.dart | UNREVIEWED | X | — |
| B-a553ef6d59bebbb22041b82281823d5933974eee | vaultflow_app/lib/features/debug/presentation/debug_worker/widgets/worker/worker_stats_overview.dart | UNREVIEWED | X | — |
| B-b4b5d771aa5671828ea23dad272dc31657b9ba49 | vaultflow_app/lib/features/debug/presentation/pages/debug_menu_page.dart | UNREVIEWED | X | — |
| B-0c05d7b244d5b9e4ef08ea3719044d74e0b3cb7b | vaultflow_app/lib/features/debug/presentation/widgets/log_grouped_list.dart | UNREVIEWED | X | — |
| B-82cd862a4081a6011c957f384e77719fce86b6e2 | vaultflow_app/lib/features/debug/presentation/widgets/log_list_summary.dart | UNREVIEWED | X | — |
| B-173c2e17d1a77c4658d690d4fcbae0e7aab86c4e | vaultflow_app/lib/features/error/data/repositories/error_repository_impl.dart | UNREVIEWED | X | — |
| B-058a1847ccff80b25de13c2b695d193d30ff6872 | vaultflow_app/lib/features/error/di/error_module.dart | UNREVIEWED | X | — |
| B-c924c2a0900908674ec80768551c64ea4030e197 | vaultflow_app/lib/features/error/domain/repositories/error_repository.dart | UNREVIEWED | X | — |
| B-a07a105130c88d1d37c24a09f8dfb4626bd1534a | vaultflow_app/lib/features/error/domain/usecases/open_date_time_settings.dart | UNREVIEWED | X | — |
| B-f0a2e1625a7028129947d6840a48dc0d92fb0560 | vaultflow_app/lib/features/error/domain/usecases/open_location_settings.dart | UNREVIEWED | X | — |
| B-e06a876f9f1cadd75b3eaabe3dd90c373b8b4826 | vaultflow_app/lib/features/error/domain/usecases/open_network_settings.dart | UNREVIEWED | PLAT | — |
| B-bb644fd12cda67debbaad41065ca3467ae215a92 | vaultflow_app/lib/features/error/domain/usecases/request_location_permissions.dart | UNREVIEWED | AUTH | — |
| B-b0da9fa02d392767cb8b2b892ae6f1dac6608c55 | vaultflow_app/lib/features/error/domain/usecases/retry_system_checks.dart | UNREVIEWED | X | — |
| B-7db7ddd4749ac2223c4ec751a075ce259e152535 | vaultflow_app/lib/features/error/presentation/cubit/connection_error_cubit.dart | UNREVIEWED | X | — |
| B-8578b2f885dfdd634546fcdb75d148a5967908a8 | vaultflow_app/lib/features/error/presentation/cubit/error_state.dart | UNREVIEWED | X | — |
| B-0b5b36de1c0e91bcd724322c18d19f69d8034464 | vaultflow_app/lib/features/error/presentation/cubit/location_error_cubit.dart | UNREVIEWED | X | — |
| B-c878ac010a15cbc85350461e186899b4d08c80ca | vaultflow_app/lib/features/error/presentation/cubit/server_unreachable_error_cubit.dart | UNREVIEWED | X | — |
| B-4a27ac965aa09e708f12dfd8a9b6397a5758028e | vaultflow_app/lib/features/error/presentation/cubit/time_error_cubit.dart | UNREVIEWED | X | — |
| B-4180d4b26a3f906c1886ad5c3220f5832f130bee | vaultflow_app/lib/features/error/presentation/pages/error_connection_page.dart | UNREVIEWED | X | — |
| B-d3b51865ca5b979ce7cc27475dbb62eaa04a212d | vaultflow_app/lib/features/error/presentation/pages/error_location_page.dart | UNREVIEWED | X | — |
| B-edfafd8874999d408d91c43104cc45f7ff200bd0 | vaultflow_app/lib/features/error/presentation/pages/error_location_permission_page.dart | UNREVIEWED | AUTH | — |
| B-6cb752514cfec7f8db51f871ed197379ffdd923f | vaultflow_app/lib/features/error/presentation/pages/error_server_unreachable_page.dart | UNREVIEWED | X | — |
| B-2f53f1fc94d36beaba73068c83fc159d88450681 | vaultflow_app/lib/features/error/presentation/pages/error_time_page.dart | UNREVIEWED | X | — |
| B-837f0ec331dd1dcf3ae3c2e2a31efbabd22af6f1 | vaultflow_app/lib/features/profile/data/datasources/navigation_bar_style_local_datasource.dart | UNREVIEWED | PLAT | — |
| B-b2e0371bbbff5118d3b408515530e3f4b9e17c23 | vaultflow_app/lib/features/profile/data/datasources/settings_local_datasource.dart | UNREVIEWED | PLAT | — |
| B-bb1c7d21ab9061c9d04ca236adf75493a2a212ae | vaultflow_app/lib/features/profile/data/models/app_settings_model.dart | UNREVIEWED | PLAT | — |
| B-7261c21c514c887f2ddad45be45f308497e0dd9c | vaultflow_app/lib/features/profile/data/models/navigation_bar_style_model.dart | UNREVIEWED | PLAT | — |
| B-a91eeee76139f162694e22c0b863e8a549558fac | vaultflow_app/lib/features/profile/data/models/user_profile_model.dart | UNREVIEWED | PLAT | — |
| B-e2a471d208fc75cc1d08dfaf2543211f6b35e0cb | vaultflow_app/lib/features/profile/data/repositories/navigation_bar_style_repository_impl.dart | UNREVIEWED | PLAT | — |
| B-f0fc491cfc54265450fa636e8263918fc49bc3f3 | vaultflow_app/lib/features/profile/data/repositories/settings_repository_impl.dart | UNREVIEWED | PLAT | — |
| B-554a9a8ceeb39c64a92d57bbfad5a1f58d314fc0 | vaultflow_app/lib/features/profile/di/profile_module.dart | UNREVIEWED | PLAT | — |
| B-157300faaea8853430dd57320b4c618bc6e6eb3b | vaultflow_app/lib/features/profile/domain/entities/app_settings.dart | UNREVIEWED | PLAT | — |
| B-e66bffd9f10fe9fdc7b8d241ad45efeec41bb865 | vaultflow_app/lib/features/profile/domain/entities/navigation_bar_style.dart | UNREVIEWED | PLAT | — |
| B-93a0bd663e385866c7cb7f0f49b33ac1bb83ca8d | vaultflow_app/lib/features/profile/domain/entities/theme_preference.dart | UNREVIEWED | PLAT | — |
| B-4063c3e87b258ac0e52d14161951f48b2d54954b | vaultflow_app/lib/features/profile/domain/entities/user_profile.dart | UNREVIEWED | PLAT | — |
| B-b12671b380a0f078d2968306b4f20017537fe1af | vaultflow_app/lib/features/profile/domain/repositories/navigation_bar_style_repository.dart | UNREVIEWED | PLAT | — |
| B-8673a1acdc94980df088a76a5de96882cd049032 | vaultflow_app/lib/features/profile/domain/repositories/profile_repository.dart | UNREVIEWED | PLAT | — |
| B-bdc31b8a465a2ced65cea631c1bded577f53762b | vaultflow_app/lib/features/profile/domain/repositories/settings_repository.dart | UNREVIEWED | PLAT | — |
| B-64b491414169d9e67130b8321574525186854b45 | vaultflow_app/lib/features/profile/domain/usecases/get_app_settings.dart | UNREVIEWED | PLAT | — |
| B-f828e9bd29b880f87a685a1cd0eb4fe70cd47344 | vaultflow_app/lib/features/profile/domain/usecases/get_navigation_bar_style_usecase.dart | UNREVIEWED | PLAT | — |
| B-9deeee8c42810439b3241f2ede8f9e22f6493c2d | vaultflow_app/lib/features/profile/domain/usecases/get_user_profile.dart | UNREVIEWED | PLAT | — |
| B-f08e2e21cede44b931b5f12ab87fee87a37026cd | vaultflow_app/lib/features/profile/domain/usecases/set_navigation_bar_style_usecase.dart | UNREVIEWED | PLAT | — |
| B-755c2182c1bee50193b7765ba93b975832c560f8 | vaultflow_app/lib/features/profile/domain/usecases/update_nav_style.dart | UNREVIEWED | PLAT | — |
| B-b6bd1c94a0fadd58894fb518b92b0698dd935816 | vaultflow_app/lib/features/profile/domain/usecases/update_theme_mode.dart | UNREVIEWED | PLAT | — |
| B-b24d0a332af52f3e7d348accec429f825c48c365 | vaultflow_app/lib/features/profile/domain/usecases/update_user_profile.dart | UNREVIEWED | PLAT | — |
| B-0170543bc0fce8a8b8499d7fd3351fee2fd72e38 | vaultflow_app/lib/features/profile/presentation/cubit/navigation_bar_style_cubit.dart | UNREVIEWED | PLAT | — |
| B-2c4d66fb5a6207647cfbead7dbb01e4854a4e58f | vaultflow_app/lib/features/profile/presentation/cubit/navigation_bar_style_state.dart | UNREVIEWED | PLAT | — |
| B-19e57b0acf80539353f2a9c3e75c613c4097b688 | vaultflow_app/lib/features/profile/presentation/cubit/notification_settings_cubit.dart | UNREVIEWED | ALERT | — |
| B-926dec6f59842017d43752d7afd8eb3b412252e2 | vaultflow_app/lib/features/profile/presentation/cubit/notification_settings_state.dart | UNREVIEWED | ALERT | — |
| B-d1f7bf1ba36fa528c3e56cd9128921df8a94f42e | vaultflow_app/lib/features/profile/presentation/cubit/profile_cubit.dart | UNREVIEWED | PLAT | — |
| B-fba0c7ae623e6a37c1b3221fd3215742d05158a7 | vaultflow_app/lib/features/profile/presentation/cubit/profile_state.dart | UNREVIEWED | PLAT | — |
| B-812a29baf3503d8f5a100d6adf8bb2e8398a5223 | vaultflow_app/lib/features/profile/presentation/cubit/settings_cubit.dart | UNREVIEWED | PLAT | — |
| B-8234fa5831ee605c43968ecda5827234d61bf283 | vaultflow_app/lib/features/profile/presentation/cubit/settings_state.dart | UNREVIEWED | PLAT | — |
| B-f7218942e56ef0a1f81b5b7a3dca10b6d4d19d2c | vaultflow_app/lib/features/profile/presentation/pages/customizations_language_page.dart | UNREVIEWED | PLAT | — |
| B-0e695f019616799670c25dc879fa19564793ec6e | vaultflow_app/lib/features/profile/presentation/pages/customizations_menu_page.dart | UNREVIEWED | PLAT | — |
| B-ca82d60af188ee7ee975f48e8364e2782c351767 | vaultflow_app/lib/features/profile/presentation/pages/customizations_navbar_page.dart | UNREVIEWED | PLAT | — |
| B-a5b043e7e55a3fc5e99de25d68e79aebe1c6cf17 | vaultflow_app/lib/features/profile/presentation/pages/customizations_theme_page.dart | UNREVIEWED | PLAT | — |
| B-075fd12c22915e87ab406720d750ef93406d451a | vaultflow_app/lib/features/profile/presentation/pages/profile_menu_page.dart | UNREVIEWED | PLAT | — |
| B-797aa2813f7cb125a4541d8d45090fe145cee641 | vaultflow_app/lib/features/profile/presentation/widgets/avatar_banner_widget.dart | UNREVIEWED | PLAT | — |
| B-a8ddf3db1c99ce070c8aac79858700910f00a939 | vaultflow_app/lib/features/profile/presentation/widgets/font_picker.dart | UNREVIEWED | PLAT | — |
| B-1fc86275539fe9aeb021f112720301278606adf1 | vaultflow_app/lib/features/profile/presentation/widgets/navigation_bar_style_picker_widget.dart | UNREVIEWED | PLAT | — |
| B-50cabaafb9b1466f0fe112b367bd9255a7d0edd6 | vaultflow_app/lib/features/profile/presentation/widgets/theme_picker.dart | UNREVIEWED | PLAT | — |
| B-220731581d17b9bb1fffc52fe2d6703ce3638efa | vaultflow_app/lib/features/smart_capture/data/repositories/smart_capture_repository.dart | UNREVIEWED | AI | — |
| B-355d9d6665c4d63885dd236cd0bf40ab5342a053 | vaultflow_app/lib/features/smart_capture/di/smart_capture_injection.dart | UNREVIEWED | AI | — |
| B-b606a6c9eeb95ac85542dfd8a9bddb112816125c | vaultflow_app/lib/features/smart_capture/domain/entities/smart_capture_result.dart | UNREVIEWED | AI | — |
| B-4506453ede267f489ad8bd9a6ad861988c8017ca | vaultflow_app/lib/features/smart_capture/presentation/cubit/smart_capture_cubit.dart | UNREVIEWED | AI | — |
| B-93856c757c84e97a0879aca2446b01a1344b249e | vaultflow_app/lib/features/smart_capture/presentation/cubit/smart_capture_state.dart | UNREVIEWED | AI | — |
| B-c023dcecb85a3c2046c877244d0a8464bd0d2351 | vaultflow_app/lib/features/smart_capture/presentation/widgets/smart_capture_widget.dart | UNREVIEWED | AI | — |
| B-3ecbef58f195af30ffe430008b2759e9555fe675 | vaultflow_app/lib/features/support/data/models/issue_model.dart | UNREVIEWED | PLAT | — |
| B-813c920f4ba825a9e6c04cecedb34de360393ea3 | vaultflow_app/lib/features/support/data/repositories/support_repository_impl.dart | PARTIALLY_REVIEWED | PLAT | MOB-13 |
| B-ebdb4afeaade6e592e468645a8229b6c849f339e | vaultflow_app/lib/features/support/di/support_module.dart | UNREVIEWED | PLAT | — |
| B-f56c1ec4f00b1ee2f2959ff41b961ed4c5dea9c2 | vaultflow_app/lib/features/support/domain/entities/issue.dart | UNREVIEWED | PLAT | — |
| B-060a3c589c7efbe0f96be4b1e385eba9c387546d | vaultflow_app/lib/features/support/domain/repositories/support_repository.dart | UNREVIEWED | PLAT | — |
| B-851a8b3193b92ba3105c52d80d2f9ae488fc501e | vaultflow_app/lib/features/support/notifications/support_notification_handler.dart | UNREVIEWED | ALERT | — |
| B-9c40bfca33642621bf45079a08f74723bfebea2a | vaultflow_app/lib/features/support/presentation/cubit/issue_report_cubit.dart | UNREVIEWED | REPORT | — |
| B-26396cb76f543afb24a6b430916dd4c860b3dc26 | vaultflow_app/lib/features/support/presentation/cubit/issue_report_state.dart | UNREVIEWED | REPORT | — |
| B-ec5ddb49211f6ae818e520f4d0506e0444b07cf9 | vaultflow_app/lib/features/support/presentation/cubit/issues_list_cubit.dart | UNREVIEWED | PLAT | — |
| B-ed2de46f62d5c10af3574cef38690ae0bccf3c76 | vaultflow_app/lib/features/support/presentation/cubit/issues_list_state.dart | UNREVIEWED | PLAT | — |
| B-7f3b060056961e9cb8eaa2fbc9d05172e0d20c51 | vaultflow_app/lib/features/support/presentation/pages/manage_issues_page.dart | UNREVIEWED | PLAT | — |
| B-f001b18d6a2ac831286c838b4d8a44409c547e10 | vaultflow_app/lib/features/support/presentation/pages/my_issues_page.dart | UNREVIEWED | PLAT | — |
| B-b70c82f73a18a63cf055f9fc8cb37fcc1db6a322 | vaultflow_app/lib/features/support/presentation/pages/report_issue_page.dart | UNREVIEWED | REPORT | — |
| B-ffe2b3f30d79474b25b601b670aee2847da611b7 | vaultflow_app/lib/features/support/presentation/pages/support_menu_page.dart | UNREVIEWED | PLAT | — |
| B-e109220c037f3abf4f40c5850d9b5ee0e758248f | vaultflow_app/lib/features/support/presentation/widgets/device_info_sheet.dart | UNREVIEWED | PLAT | — |
| B-f6aa523a9c5f81bd81178d91c76d94230e478d68 | vaultflow_app/lib/features/support/presentation/widgets/issue_card.dart | UNREVIEWED | PLAT | — |
| B-8a2d8d763369c58985b44cedc1da2416dc36ab47 | vaultflow_app/lib/features/support/presentation/widgets/issue_category_sheet.dart | UNREVIEWED | PLAT | — |
| B-1bb6338ef54a9821ae5693dc160a86f5d5f1cbde | vaultflow_app/lib/features/support/presentation/widgets/issue_details_sheet.dart | UNREVIEWED | PLAT | — |
| B-3c6bfb5d550f8bb8870b25835212feee455a587f | vaultflow_app/lib/features/support/presentation/widgets/issues_filter_sheet.dart | UNREVIEWED | PLAT | — |
| B-d1d331403333f4a596e7716e0041416b8a7ed824 | vaultflow_app/lib/features/support/presentation/widgets/issues_list_view.dart | UNREVIEWED | PLAT | — |
| B-faf3360acb208fdeab4a7fde70ad1bcbffdc67e0 | vaultflow_app/lib/features/system_health/data/datasources/system_check_datasource.dart | UNREVIEWED | PLAT | — |
| B-febaf4f47c7286a2e46f057c169558f0c433c2ef | vaultflow_app/lib/features/system_health/data/models/check_result_model.dart | UNREVIEWED | PLAT | — |
| B-e7b2762ccebc8acf9de02da886b3d00ed2147dc6 | vaultflow_app/lib/features/system_health/data/models/system_health_status_model.dart | UNREVIEWED | PLAT | — |
| B-c9afe4fdd636268b7c3324f8125f83af0d59cc36 | vaultflow_app/lib/features/system_health/data/repositories/system_health_repository_impl.dart | UNREVIEWED | PLAT | — |
| B-7262c4e2945051a5e1136cbbf69bce7faaf42623 | vaultflow_app/lib/features/system_health/data/services/check_policy_service.dart | UNREVIEWED | AUTH | — |
| B-e0b92d970026e5d408637c874637f8efe9f0c5cc | vaultflow_app/lib/features/system_health/di/system_health_module.dart | UNREVIEWED | PLAT | — |
| B-ce1f37c486d88b03fa01141cc0f4053b1553bca8 | vaultflow_app/lib/features/system_health/domain/entities/system_check_result.dart | UNREVIEWED | PLAT | — |
| B-c9c7122460b6c372aadcb4cde37edf05342fd2b9 | vaultflow_app/lib/features/system_health/domain/entities/system_health_status.dart | UNREVIEWED | PLAT | — |
| B-b4a6293a38738824ab2c453c089c672378b2cfc3 | vaultflow_app/lib/features/system_health/domain/enums/check_id.dart | UNREVIEWED | PLAT | — |
| B-865c5dc74e5652b3a1787da519ae02753298903e | vaultflow_app/lib/features/system_health/domain/repositories/system_health_repository.dart | UNREVIEWED | PLAT | — |
| B-13d74e7b20729559abb6c3a722f5b08da6e35f0a | vaultflow_app/lib/features/system_health/domain/usecases/check_system_health_usecase.dart | UNREVIEWED | PLAT | — |
| B-c85ee77eec82ec97f9ecf6e0eca6443d17213cfe | vaultflow_app/lib/features/system_health/domain/usecases/run_single_check_usecase.dart | UNREVIEWED | PLAT | — |
| B-f14ef3b9c817314ccae0cae562aa4b445e447628 | vaultflow_app/lib/features/system_health/presentation/cubit/system_health_cubit.dart | UNREVIEWED | PLAT | — |
| B-10b2b62dc584adb71b28b0487f85a9fd975c8b41 | vaultflow_app/lib/features/system_health/presentation/cubit/system_health_state.dart | UNREVIEWED | PLAT | — |
| B-d7a7c9adaf68dd9e2ffb027bbef06832030e2796 | vaultflow_app/lib/features/transactions/data/repositories/transaction_repository_impl.dart | PARTIALLY_REVIEWED | LED | BR-01 BR-04 MOB-06 |
| B-a1d388653087f225e38c750d0c2337d6c3b92a89 | vaultflow_app/lib/features/transactions/di/transaction_module.dart | UNREVIEWED | LED | — |
| B-fd9d552a9e55f7a11a5a9a2f1fa66e8b7e194fd0 | vaultflow_app/lib/features/transactions/domain/entities/transaction_entity.dart | UNREVIEWED | LED | — |
| B-d5d62e39dd6e768947a64256bbf068e48d9bec89 | vaultflow_app/lib/features/transactions/domain/repositories/transaction_repository.dart | UNREVIEWED | LED | — |
| B-235d96fedfcd6fc704fb2f35f29d9c7585edffa6 | vaultflow_app/lib/features/transactions/presentation/cubit/transaction_cubit.dart | UNREVIEWED | LED | — |
| B-95f54fc20b7dcfe0d493bae8151ef2799bada335 | vaultflow_app/lib/features/transactions/presentation/cubit/transaction_state.dart | UNREVIEWED | LED | — |
| B-f39e9d8c7dfc45976d8e7b0e9c779d90349e1698 | vaultflow_app/lib/features/transactions/presentation/pages/transactions_page.dart | UNREVIEWED | LED | — |
| B-246d94a8d2ee3e70ac635a3e39b784344482643d | vaultflow_app/lib/features/version_control/data/constants/version_control_endpoints.dart | UNREVIEWED | SYNC | — |
| B-d3f4dcd5419816b9c292c78860c3eef17c094ab6 | vaultflow_app/lib/features/version_control/data/models/app_version_status_model.dart | UNREVIEWED | SYNC | — |
| B-00e235db51a1970de695d22785d5b7a058eb42e5 | vaultflow_app/lib/features/version_control/data/repositories/version_control_repository_impl.dart | UNREVIEWED | SYNC | — |
| B-7836dbe13d9f2825559a551b47a56b7c96577ab4 | vaultflow_app/lib/features/version_control/di/version_control_module.dart | UNREVIEWED | SYNC | — |
| B-815f644eee0cd9f38fd2a56bc5db83ac480881e5 | vaultflow_app/lib/features/version_control/domain/entities/app_version_status.dart | UNREVIEWED | SYNC | — |
| B-08b5cdde5cbebc754789e4212cb444b5280edbcf | vaultflow_app/lib/features/version_control/domain/repositories/version_control_repository.dart | UNREVIEWED | SYNC | — |
| B-0e76a756f8b34828902973e9ecbccdc41deaf2ba | vaultflow_app/lib/features/version_control/domain/usecases/check_app_version_use_case.dart | UNREVIEWED | SYNC | — |
| B-f4c24ffb8b53a5dab6549b062e09b9589bc1d891 | vaultflow_app/lib/features/version_control/domain/usecases/update_app_version_use_case.dart | UNREVIEWED | SYNC | — |
| B-cb1ff82f1e959b74beb24d38365f4fb9c6f23042 | vaultflow_app/lib/features/version_control/presentation/cubit/version_control_cubit.dart | UNREVIEWED | SYNC | — |
| B-b52e8898c0ce9aa076e356b14bbb1a15ccec5caf | vaultflow_app/lib/firebase_options.dart | UNREVIEWED | X | — |
| B-5be93c08d01937270ffcb4e1797f4ffce6fd9900 | vaultflow_app/lib/l10n/app_localizations.dart | UNREVIEWED | X | — |
| B-f4e7c366c911bb72bfaaa12324e5510444106987 | vaultflow_app/lib/l10n/app_localizations_en.dart | UNREVIEWED | X | — |
| B-e3d1103780ec3d8d9e6a68d67976a71f74856b62 | vaultflow_app/lib/l10n/app_localizations_it.dart | UNREVIEWED | X | — |
| B-e0661814bbdf47a026e8d6635725bbae55d7caf0 | vaultflow_app/lib/main.dart | UNREVIEWED | X | — |
| B-0704ae625e7f827cbdcbd2ff3d792f5dc47e887e | vaultflow_app/lib/tools/build_decorators.dart | UNREVIEWED | X | — |
| B-27f7fca1f39d792d190b72adba6c33e7b857cfdc | vaultflow_app/lib/tools/build_release.dart | UNREVIEWED | X | — |
| B-693d006834b3062e306cfcc6487964fb92b9844c | vaultflow_app/lib/tools/build_routes.dart | UNREVIEWED | X | — |
| B-e2e6954ecb0c44afee68ed0e1c169de4799ec49a | vaultflow_app/lib/tools/bump_version.dart | UNREVIEWED | X | — |
| B-f5f9f6664588cc10f59ebdaf7046bec499abefea | vaultflow_app/lib/tools/dev_tools.dart | UNREVIEWED | X | — |
| B-03094f3f69b220c232ba744648faf4997c76b04c | vaultflow_app/lib/tools/merge_l10n.dart | UNREVIEWED | X | — |
| B-017c89a648210f1e75339e4e32b31fffb0c00c06 | vaultflow_app/lib/tools/validate_routes.dart | UNREVIEWED | X | — |
| B-22fd3d16cc5b1b6619945ecf6d58ecbf8faaf0fa | vaultflow_backend/app/Console/Commands/FetchFinancialInsights.php | UNREVIEWED | AI | — |
| B-e5f663647e3253badc05087510bfd0f537486b5b | vaultflow_backend/app/Console/Commands/RefreshCryptoPrices.php | UNREVIEWED | MARK | — |
| B-e0abcccb0cc6a5d8e4601b874945e9fce2fd7060 | vaultflow_backend/app/Console/Commands/SendInsightsDigest.php | UNREVIEWED | AI | — |
| B-f535bc571ac222c58cc0974bc52c2ee4dbef4f7b | vaultflow_backend/app/Contracts/AIProviderInterface.php | UNREVIEWED | X | — |
| B-2771253e6a7c8de0842dd4e4e2bd306a0a9c75e1 | vaultflow_backend/app/Contracts/Asset/AssetInterface.php | UNREVIEWED | MARK | — |
| B-f0df797214c6cd88fdd8a42d63e25de53a029c9c | vaultflow_backend/app/Contracts/Goal/FinancialGoalInterface.php | UNREVIEWED | PROJ | — |
| B-a05c6afd5cdc730c0f7001685bf8b62f0ce4639b | vaultflow_backend/app/Contracts/Goal/GoalScenarioInterface.php | UNREVIEWED | PROJ | — |
| B-0e2fcd8b342ef85af2f73e9821d7082a854e8d22 | vaultflow_backend/app/Contracts/Insight/InsightInterface.php | UNREVIEWED | AI | — |
| B-df4f2621ccecb04e898bbc8d357fef5b36e98b62 | vaultflow_backend/app/Contracts/NotificationProviderInterface.php | UNREVIEWED | ALERT | — |
| B-1ffafa3dcd48331bc6d285651ac9f1f5bf30d27a | vaultflow_backend/app/Contracts/Payslip/PayslipInterface.php | UNREVIEWED | DOC | — |
| B-bf61127c21b5d9ffe76bc26640bf442858758cf4 | vaultflow_backend/app/Contracts/ReferenceData/ReferenceDataInterface.php | UNREVIEWED | X | — |
| B-aeb7c4a6a988ac4da3d17ad9f83106b4dda9506a | vaultflow_backend/app/Contracts/Transaction/TransactionInterface.php | UNREVIEWED | LED | — |
| B-fa1a20d4c7107709e554bae2807cabef3257836b | vaultflow_backend/app/Data/AI/SmartCaptureInputData.php | UNREVIEWED | AI | — |
| B-dff6405f05d824422e06d0a6106263c73865dc50 | vaultflow_backend/app/Data/AI/SmartCaptureResultData.php | UNREVIEWED | AI | — |
| B-7db1b5051980ffa64f16906a7b050e513570bfda | vaultflow_backend/app/Data/AppControl/CheckAppVersionData.php | UNREVIEWED | X | — |
| B-d6145da77f9d8c58327fdb69470f8389c46714a9 | vaultflow_backend/app/Data/AppControl/UpdateAppVersionData.php | UNREVIEWED | X | — |
| B-d8fc41f383e578e1c856d66ef3063059699ba15f | vaultflow_backend/app/Data/Assets/AssetData.php | UNREVIEWED | MARK | — |
| B-8b70eea1f4bb2569bc975c1d587cf35599d16e5a | vaultflow_backend/app/Data/Auth/LoginData.php | UNREVIEWED | AUTH | — |
| B-86e5eb0de7571c8820939ca34ee230d4b98540bf | vaultflow_backend/app/Data/Auth/LoginResponseData.php | UNREVIEWED | AUTH | — |
| B-10e52deba22d12a1897a4921094a1d56d0c8dcd1 | vaultflow_backend/app/Data/Auth/TwoFactorData.php | UNREVIEWED | AUTH | — |
| B-2e1837d51944fefac75db0fe02206ae549d1ab7d | vaultflow_backend/app/Data/CarExpenseData.php | UNREVIEWED | BUD | — |
| B-9cc711c906befde561cbb03b17c9978f54c6738c | vaultflow_backend/app/Data/Goals/FinancialGoalData.php | UNREVIEWED | PROJ | — |
| B-2daa176a441fa06f3fcb4abbda6a7e7782d9933e | vaultflow_backend/app/Data/Goals/GoalScenarioData.php | UNREVIEWED | PROJ | — |
| B-816f6a8a14418f70787e42d2b2e886fd05af59f8 | vaultflow_backend/app/Data/Payslips/PayslipData.php | UNREVIEWED | DOC | — |
| B-49fe7fdaf17eaf8000c2470b808e933c9a45fb5c | vaultflow_backend/app/Data/Payslips/PayslipSettingsData.php | UNREVIEWED | DOC | — |
| B-f225e39aeeafb61c8dfb6bb99bc6cf52081bc10b | vaultflow_backend/app/Data/Transactions/TransactionData.php | UNREVIEWED | LED | — |
| B-168244de9d150d0df7bb503bb176a167ea6e24c3 | vaultflow_backend/app/Events/NewNotificationEvent.php | UNREVIEWED | ALERT | — |
| B-e22cc61b0347be3c24e5fe861d0c1b7078762477 | vaultflow_backend/app/Events/TransactionCreatedEvent.php | UNREVIEWED | LED | — |
| B-d9166d9e41b3b802c30658551a4b35df136f30f3 | vaultflow_backend/app/Exceptions/InsufficientBudgetException.php | UNREVIEWED | BUD | — |
| B-256bdd31271809ea7eef4e4042186d3994231eb1 | vaultflow_backend/app/Http/Controllers/Api/V1/AssetController.php | UNREVIEWED | MARK | — |
| B-79a1dabe774b05ba228b3185bf5664c8133b72b5 | vaultflow_backend/app/Http/Controllers/Api/V1/AuthController.php | UNREVIEWED | AUTH | — |
| B-79292fd109b842a4f3d1f832c0a5009b08efdb0a | vaultflow_backend/app/Http/Controllers/Api/V1/CarExpenseController.php | UNREVIEWED | BUD | — |
| B-653c7a544a265acf8c42ab423b848b7f7201dc2b | vaultflow_backend/app/Http/Controllers/Api/V1/ExportController.php | UNREVIEWED | REPORT | — |
| B-522e465f0c9f1b62c021c2bfb5d276e5ec256c21 | vaultflow_backend/app/Http/Controllers/Api/V1/FinancialGoalController.php | UNREVIEWED | PROJ | — |
| B-1b0961f797e8e1e20cdda0f7210ccd3b35b333e0 | vaultflow_backend/app/Http/Controllers/Api/V1/FinancialInsightController.php | UNREVIEWED | AI | — |
| B-ff7fd2d5e49a25f51eaeee39e320451939799ae2 | vaultflow_backend/app/Http/Controllers/Api/V1/GoalScenarioController.php | UNREVIEWED | PROJ | — |
| B-3da18fc9fb48e9cfbcac3bc389e6e20c6491e2e0 | vaultflow_backend/app/Http/Controllers/Api/V1/PayslipController.php | UNREVIEWED | DOC | — |
| B-1bd3fd6875d463c32387bff98d16c9b104aa0247 | vaultflow_backend/app/Http/Controllers/Api/V1/ReferenceDataController.php | UNREVIEWED | PLAT | — |
| B-16cf38a9904cdc101cfe4832972b1c9a8a8f5b0d | vaultflow_backend/app/Http/Controllers/Api/V1/SmartCaptureController.php | UNREVIEWED | AI | — |
| B-b2e5a400951932178691e18c5635312139226015 | vaultflow_backend/app/Http/Controllers/Api/V1/TransactionController.php | UNREVIEWED | LED | — |
| B-48392ed997e88fd3148b77dc8199bbaf1f2ac634 | vaultflow_backend/app/Http/Controllers/Api/V1/VersionController.php | UNREVIEWED | PLAT | — |
| B-3a687d217c0fbb1cfc596a43a840e7a43017a4cf | vaultflow_backend/app/Http/Controllers/Controller.php | UNREVIEWED | X | — |
| B-78d7a6fe9672ebc171090a036eaaabc8c6f531a4 | vaultflow_backend/app/Http/Middleware/EnsureTwoFactorVerified.php | UNREVIEWED | X | — |
| B-2640e9cd946d5285742bcc2a74f9b053cb899465 | vaultflow_backend/app/Http/Requests/AI/SmartCaptureRequest.php | UNREVIEWED | AI | — |
| B-a57f2d764fd01ac0436937042391a10c757b842b | vaultflow_backend/app/Http/Requests/Assets/StoreAssetRequest.php | UNREVIEWED | MARK | — |
| B-15d353dfa0d3d83d3cc3daf2428345c62af14737 | vaultflow_backend/app/Http/Requests/Assets/UpdateAssetRequest.php | UNREVIEWED | MARK | — |
| B-22a0989cb5664966ce9d051106a8b9031282c221 | vaultflow_backend/app/Http/Requests/Auth/ForgotPasswordRequest.php | UNREVIEWED | AUTH | — |
| B-80d5ee883cadbc256123a9b90fe1904c0d871557 | vaultflow_backend/app/Http/Requests/Auth/LoginRequest.php | UNREVIEWED | AUTH | — |
| B-33211be37cc7c2670d5d408d178df93ca67cf0f2 | vaultflow_backend/app/Http/Requests/Auth/ResetPasswordRequest.php | UNREVIEWED | AUTH | — |
| B-d1cb0e96f9af2cf684001ef7afcba017c40e94a3 | vaultflow_backend/app/Http/Requests/Auth/TwoFactorRequest.php | UNREVIEWED | AUTH | — |
| B-93f80cf0f30585906c51c0c0ec1f3c6d377efe9a | vaultflow_backend/app/Http/Requests/Goals/StoreFinancialGoalRequest.php | UNREVIEWED | PROJ | — |
| B-a31d54808f59e6807423406d906677eb9d1d6c3a | vaultflow_backend/app/Http/Requests/Goals/StoreGoalScenarioRequest.php | UNREVIEWED | PROJ | — |
| B-696fe1008017fa6695b41276441953fd9fb37ecb | vaultflow_backend/app/Http/Requests/Goals/UpdateFinancialGoalRequest.php | UNREVIEWED | PROJ | — |
| B-8708e5e46258b099df0c3a2636bff02f282ca3c0 | vaultflow_backend/app/Http/Requests/Goals/UpdateGoalScenarioRequest.php | UNREVIEWED | PROJ | — |
| B-ba4524810f9e54d81cdd57ba389fe1208c81551d | vaultflow_backend/app/Http/Requests/Payslips/StorePayslipRequest.php | UNREVIEWED | DOC | — |
| B-0f6cca617a098ae85255a26bd1e73a4c2963c720 | vaultflow_backend/app/Http/Requests/Payslips/UpdatePayslipSettingsRequest.php | UNREVIEWED | DOC | — |
| B-f3290ef02f36b9de695034ee8fd69ddd75367bfa | vaultflow_backend/app/Http/Requests/StoreCarExpenseRequest.php | UNREVIEWED | BUD | — |
| B-f903d083d07659a63569722ea8665d5fbdc91772 | vaultflow_backend/app/Http/Requests/Transactions/ImportTransactionsRequest.php | UNREVIEWED | LED | — |
| B-65af38e9833975db60aab6437131148ae55ec952 | vaultflow_backend/app/Http/Requests/Transactions/StoreTransactionRequest.php | UNREVIEWED | LED | — |
| B-bd4fa5808ba870c0753824734915cf0b5d0f13c8 | vaultflow_backend/app/Http/Requests/Transactions/UpdateTransactionRequest.php | UNREVIEWED | LED | — |
| B-fe4671be3b39eb4bf336d33562cff5d7f3de0001 | vaultflow_backend/app/Listeners/SendTransactionPushNotification.php | PARTIALLY_REVIEWED | ALERT | MOB-09/10/11 |
| B-5d6aaf14ea05d6db26e27f187ae44c23ec9027e0 | vaultflow_backend/app/Mail/InsightsDigestMail.php | UNREVIEWED | AI | — |
| B-cb2339df4f800daeea6d43df1504be9e4c733f7a | vaultflow_backend/app/Models/AppConfig.php | UNREVIEWED | X | — |
| B-ee568d3993e96f940dd387e54cfc31a1f17ad34b | vaultflow_backend/app/Models/Asset.php | UNREVIEWED | MARK | — |
| B-6965bc50c16f691cb9eda107d34d74c9ff99d27e | vaultflow_backend/app/Models/CarExpense.php | UNREVIEWED | BUD | — |
| B-8ddb5fd5259269709db347834b56b2b6474be6f0 | vaultflow_backend/app/Models/FinancialGoal.php | UNREVIEWED | PROJ | — |
| B-8145229c877e181f3b3e1cab6855a434e57f2443 | vaultflow_backend/app/Models/FinancialInsight.php | UNREVIEWED | AI | — |
| B-d7894799971ad7f73daf6f17b34b8249737ac093 | vaultflow_backend/app/Models/GoalScenario.php | UNREVIEWED | PROJ | — |
| B-bab74fb7e8ceb94e1c6e66667bbcda0cb8173163 | vaultflow_backend/app/Models/Payslip.php | UNREVIEWED | DOC | — |
| B-3effe6e6f5d97b639f658c387ef264027f474261 | vaultflow_backend/app/Models/PayslipSetting.php | UNREVIEWED | DOC | — |
| B-b61c8a5d0e775633714684b049edbd9b0d70a30a | vaultflow_backend/app/Models/TaxBracket.php | UNREVIEWED | FISC | — |
| B-333814ab8952890fb0ef84ef217b4fe85088f6a9 | vaultflow_backend/app/Models/Transaction.php | UNREVIEWED | LED | — |
| B-2ea093b76c18888d7b0d5558b7a1de2514ce1334 | vaultflow_backend/app/Models/User.php | UNREVIEWED | X | — |
| B-cdf88107b1f597f7ac1f47a117a00fd57ee63404 | vaultflow_backend/app/Providers/AnthropicProvider.php | UNREVIEWED | AI | — |
| B-e5a2c015a64b9561a7d73f9e035a0ca167b28d64 | vaultflow_backend/app/Providers/AppServiceProvider.php | UNREVIEWED | X | — |
| B-edf80bd0e6be5d2732f98fc6b9068c3ed207875d | vaultflow_backend/app/Providers/OllamaProvider.php | UNREVIEWED | AI | — |
| B-80620a70afc64f5f536feffef02f9f8756c58286 | vaultflow_backend/app/Providers/OpenAIProvider.php | UNREVIEWED | AI | — |
| B-798c704190d58beb2cd6bd6217ed5ce2fd20e011 | vaultflow_backend/app/Providers/RepositoryServiceProvider.php | UNREVIEWED | X | — |
| B-b19d5ce7764b6e2ec180d5c375ca03433f738110 | vaultflow_backend/app/Repositories/AssetRepository.php | UNREVIEWED | MARK | — |
| B-6fd4c8c389de8b185ec29bbc9a02a32dec3c7bb4 | vaultflow_backend/app/Repositories/CarExpenseRepository.php | UNREVIEWED | BUD | — |
| B-9175bb8d9bef302d09cd5791562b863a4bc53d24 | vaultflow_backend/app/Repositories/FinancialGoalRepository.php | UNREVIEWED | PROJ | — |
| B-e6ec6455c211fc72e7723a2c10c10662a3e7ed52 | vaultflow_backend/app/Repositories/GoalScenarioRepository.php | UNREVIEWED | PROJ | — |
| B-04afbcb4e94dcde5b09f485f3be5a90d85e082f4 | vaultflow_backend/app/Repositories/Insight/InsightRepository.php | UNREVIEWED | AI | — |
| B-6cbf6d824b1d5a35118a8c80253f1816ca8e54b4 | vaultflow_backend/app/Repositories/PayslipRepository.php | UNREVIEWED | DOC | — |
| B-c66bd14cc2407014af9115b67395d0d3e05e02ec | vaultflow_backend/app/Repositories/ReferenceData/ReferenceDataRepository.php | UNREVIEWED | X | — |
| B-108e4f06e86a77ee457104de390090e78243728a | vaultflow_backend/app/Repositories/SmartCaptureRepository.php | UNREVIEWED | AI | — |
| B-bc6717b83f8a03a605c3f3e26b43ddf08c0babce | vaultflow_backend/app/Repositories/TransactionRepository.php | PARTIALLY_REVIEWED | LED | BR-04/05 |
| B-a3725f9c23bf8d85e07faa85eaa274b53edfcbde | vaultflow_backend/app/Repositories/UserRepository.php | UNREVIEWED | X | — |
| B-c5a81a5506c4c7965b0307be15188a9d137f4717 | vaultflow_backend/app/Responses/ErrorResponse.php | UNREVIEWED | X | — |
| B-17f071de7e9673048b436ccc2bfa01bd49971de2 | vaultflow_backend/app/Responses/ResultResponse.php | UNREVIEWED | X | — |
| B-09dea6328a7121a91cf96c77438e5c1d304bb082 | vaultflow_backend/app/Services/AI/SmartCaptureService.php | UNREVIEWED | AI | — |
| B-f89b77520f684a003834c18ccc4e9714d4f0dc6b | vaultflow_backend/app/Services/AppControl/AppVersionService.php | UNREVIEWED | X | — |
| B-965c24aed5fcfc7be6cddb3d384788f39489af79 | vaultflow_backend/app/Services/Asset/AssetCryptoPriceService.php | UNREVIEWED | MARK | — |
| B-dc3e4c31447f076c6859a2c8250e8e4d163a5365 | vaultflow_backend/app/Services/AssetService.php | PARTIALLY_REVIEWED | MARK | BR-09 |
| B-46c0c8353276c7c137e41f367dd02701799f1a23 | vaultflow_backend/app/Services/AuthService.php | UNREVIEWED | AUTH | — |
| B-0cc34277c9b26044869333e1b83cb638472d8149 | vaultflow_backend/app/Services/CarExpenseService.php | UNREVIEWED | BUD | — |
| B-eba62fd9a9bd50a09a7f39cb461c07a6c1890dda | vaultflow_backend/app/Services/Export/ExportDossierService.php | UNREVIEWED | REPORT | — |
| B-e250b56ad01746ae54ddaae08fd2fdc87ea02441 | vaultflow_backend/app/Services/FinancialGoalService.php | PARTIALLY_REVIEWED | PROJ | BR-18 |
| B-ead9da48a9e31422d2969e796f5e928064109c42 | vaultflow_backend/app/Services/GoalProjectionService.php | PARTIALLY_REVIEWED | PROJ | BR-12 |
| B-bfa6a5a5c3581551d0b8986df66427ce067632d1 | vaultflow_backend/app/Services/GoalScenarioService.php | UNREVIEWED | PROJ | — |
| B-120da8536a6a0cc4bb2983d714eb8b68644aa29a | vaultflow_backend/app/Services/Insight/InsightFeedFetcherService.php | UNREVIEWED | AI | — |
| B-127faaa5908a60f00c6f44e6f86cbdfe042d8ac5 | vaultflow_backend/app/Services/Insight/InsightService.php | UNREVIEWED | AI | — |
| B-dd53bec01588f3f65333aab5c722cce5111619d4 | vaultflow_backend/app/Services/Insight/InsightSummarizerService.php | UNREVIEWED | AI | — |
| B-0dc5938609f43045b001dfb711995a8202be6bbb | vaultflow_backend/app/Services/Notifications/FcmHttpProvider.php | UNREVIEWED | ALERT | — |
| B-eaf0ea574110d4bffe6caa2457f94d531b487cde | vaultflow_backend/app/Services/Payslips/PayslipAnomalyService.php | PARTIALLY_REVIEWED | DOC | LMF-09 |
| B-98d4bd78b6b9508b30274cba5b82c93834ffa4f8 | vaultflow_backend/app/Services/Payslips/PayslipExtractionService.php | UNREVIEWED | DOC | — |
| B-c712cf08d296097ab9e16ceb1bb549704886fc5d | vaultflow_backend/app/Services/Payslips/PayslipService.php | UNREVIEWED | DOC | — |
| B-6f3ee30a3a94f8343a1e2b5996d78a1642d7d9b8 | vaultflow_backend/app/Services/Payslips/PdfTextExtractionService.php | UNREVIEWED | DOC | — |
| B-00da08c224a65a15de48ddd454ea90c28dfc3b59 | vaultflow_backend/app/Services/ReferenceData/ReferenceDataService.php | UNREVIEWED | X | — |
| B-9d70108e19c9efdf5eb1631f64f074f89d43257c | vaultflow_backend/app/Services/TransactionService.php | PARTIALLY_REVIEWED | LED | BR-01/04 |
| B-0ef42f270248860a8287f9fcdeeadf56b89a8cbb | vaultflow_backend/app/Services/Transactions/TransactionTransferMatchingService.php | PARTIALLY_REVIEWED | REC | BR-05 |
| B-4a096783029be54e51181be24045fc1b78b013e7 | vaultflow_backend/app/Services/TwoFactorService.php | UNREVIEWED | X | — |
| B-05fb5d9ea95d1b527ba0e7074936553944b8d302 | vaultflow_backend/database/migrations/0001_01_01_000000_create_users_table.php | UNREVIEWED | X | — |
| B-b9c106be81284c3684966b8ce632fd9895f9ede6 | vaultflow_backend/database/migrations/0001_01_01_000001_create_cache_table.php | UNREVIEWED | X | — |
| B-425e7058fcc7c202cef39889ff4b27d2fb1f798e | vaultflow_backend/database/migrations/0001_01_01_000002_create_jobs_table.php | UNREVIEWED | X | — |
| B-341a6e01c9b6492f37334932f86666e2906524d2 | vaultflow_backend/database/migrations/2024_01_10_000001_add_two_factor_to_users_table.php | UNREVIEWED | X | — |
| B-40ff706ee7c2c2beec943b5f3790ef8ad29f3418 | vaultflow_backend/database/migrations/2025_12_28_133219_create_personal_access_tokens_table.php | UNREVIEWED | AUTH | — |
| B-caefb2807bc5318b194db2bd00f62ac6b302cb17 | vaultflow_backend/database/migrations/2025_12_28_133312_create_car_expenses_table.php | UNREVIEWED | BUD | — |
| B-15ec70466eb4215dfd3607fd6f0ef7415f03c356 | vaultflow_backend/database/migrations/2026_01_10_043800_create_app_configs_table.php | UNREVIEWED | X | — |
| B-c8feabf2ab41cb7776ef05304b4ee54f2418b661 | vaultflow_backend/database/migrations/2026_01_11_193000_create_assets_table.php | UNREVIEWED | MARK | — |
| B-88a5b34220b64d622fb40e9435c1b8e32695f83a | vaultflow_backend/database/migrations/2026_01_11_194500_create_transactions_table.php | UNREVIEWED | LED | — |
| B-31349943dcc3d6f830d5eeae438c8ed6da4f3906 | vaultflow_backend/database/migrations/2026_09_23_000001_create_tax_brackets_table.php | UNREVIEWED | FISC | — |
| B-bc765f89cc327528fbf2d8f47ac414fa00137a9e | vaultflow_backend/database/migrations/2026_09_23_000002_create_financial_insights_table.php | UNREVIEWED | AI | — |
| B-93122080aba37f85291d36c8d1be3cc592c38068 | vaultflow_backend/database/migrations/2026_09_23_000003_add_insights_digest_enabled_to_users_table.php | UNREVIEWED | AI | — |
| B-ed66eea235ffd96d4c1587caf93fcc3415ceed8b | vaultflow_backend/database/migrations/2026_09_23_000004_add_crypto_config_to_assets_table.php | UNREVIEWED | MARK | — |
| B-3bedd08f7167cf786af4c44c311e5228386e4530 | vaultflow_backend/database/migrations/2026_09_23_000005_create_financial_goals_table.php | UNREVIEWED | PROJ | — |
| B-0ba9af004828493a8b18f365197402af3b5512f9 | vaultflow_backend/database/migrations/2026_09_23_000006_create_goal_scenarios_table.php | UNREVIEWED | PROJ | — |
| B-81573dc823adfdbce044bdbd9586baaa95c4317c | vaultflow_backend/database/migrations/2026_09_23_000100_add_internal_transfer_fields_to_transactions_table.php | UNREVIEWED | LED | — |
| B-2af3f2bc27b2374b3d969136a03dc0f0d5c87cc9 | vaultflow_backend/database/migrations/2026_09_23_100000_create_payslips_table.php | UNREVIEWED | DOC | — |
| B-9944dd390b31bf7adc6cda3b98fe19d8b50ee560 | vaultflow_backend/database/migrations/2026_09_23_100100_create_payslip_settings_table.php | UNREVIEWED | DOC | — |
| B-2dc5387d19f2c10c49f46b1b4e5009786d626258 | vaultflow_backend/routes/api.php | UNREVIEWED | X | — |
| B-2f35cba242b7fa893da41044a1d234cb5349d55d | vaultflow_backend/routes/api/v1/ai.php | UNREVIEWED | PLAT | — |
| B-b586d165adf1e54109624cfe59a4d606267683db | vaultflow_backend/routes/api/v1/assets.php | UNREVIEWED | MARK | — |
| B-cf8e95aad59a05f08533b73fafd61ef6842056a4 | vaultflow_backend/routes/api/v1/auth.php | UNREVIEWED | AUTH | — |
| B-33b7c3896421d11e32a609083a68448c55bdbe37 | vaultflow_backend/routes/api/v1/expenses.php | UNREVIEWED | PLAT | — |
| B-085fdabc24f72fcb909436b524154dce3fd90854 | vaultflow_backend/routes/api/v1/exports.php | UNREVIEWED | REPORT | — |
| B-f7bcc7703c6fc33e718090dba082cb1a5b47259e | vaultflow_backend/routes/api/v1/goals.php | UNREVIEWED | PROJ | — |
| B-bf4252ece1c4998f18e1ba5004a91923b321d679 | vaultflow_backend/routes/api/v1/payslips.php | UNREVIEWED | DOC | — |
| B-84e273704168421449171d8eba8cdcca74b0c8ff | vaultflow_backend/routes/api/v1/reference.php | UNREVIEWED | PLAT | — |
| B-a4ce147b3d653d6c54f6ee0bcddd86c448b6260b | vaultflow_backend/routes/api/v1/system.php | UNREVIEWED | PLAT | — |
| B-5c1d6df2b73f830cfcede40aefbb14b25eac2daf | vaultflow_backend/routes/api/v1/transactions.php | UNREVIEWED | LED | — |
| B-df2ad287ec14d0c78835dc930dcc86a0bba9d9d8 | vaultflow_backend/routes/channels.php | UNREVIEWED | X | — |
| B-e8394228b114edd5167f5f721886ada4bc6ff2ce | vaultflow_backend/routes/console.php | UNREVIEWED | X | — |
| B-64b2b1a53daa5883de35c7bbc579d3368d48ec14 | vaultflow_backend/routes/web.php | UNREVIEWED | X | — |
| B-93a88fd85fc8a5e77da5c74bdc2a0f4bfb29528b | vaultflow_backend/tests/Feature/AssetCryptoSearchTest.php | UNREVIEWED | MARK | — |
| B-fb9db01af48406d7bc44dd94c7b3ca7f30f96a2c | vaultflow_backend/tests/Feature/AuthTest.php | UNREVIEWED | AUTH | — |
| B-83ad4325909b47165f940c9da3a42f6d023902ba | vaultflow_backend/tests/Feature/CarExpenseTest.php | UNREVIEWED | BUD | — |
| B-8364a84e2b7eea9f007e99a5d3333273fe30bf8a | vaultflow_backend/tests/Feature/ExampleTest.php | UNREVIEWED | X | — |
| B-66a3f7457975a5bf0b05f673d843c4ef6d9fcbe1 | vaultflow_backend/tests/Feature/PayslipUploadTest.php | UNREVIEWED | DOC | — |
| B-fbc130b40be48cde241b1ffae8e8e1b1fb1dceac | vaultflow_backend/tests/Feature/TransactionRepositoryTest.php | UNREVIEWED | LED | — |
| B-5525f2cc503695d4d0a2708c15dc98b88be80c48 | vaultflow_backend/tests/Feature/TransactionTransferMatchingServiceTest.php | PARTIALLY_REVIEWED | REC | BR-05 |
| B-fe1ffc2ff1abc1c23522418994879623c5647859 | vaultflow_backend/tests/TestCase.php | UNREVIEWED | X | — |
| B-71712b52f704319c0d98c22b38b32e75770d9dd9 | vaultflow_backend/tests/Unit/AssetCryptoPriceServiceTest.php | UNREVIEWED | MARK | — |
| B-5773b0ceb771e176520d5a9c1efe5e918878318d | vaultflow_backend/tests/Unit/ExampleTest.php | UNREVIEWED | X | — |
| B-09bec072dcb531e230b751590e7a80d87c17d77b | vaultflow_backend/tests/Unit/PdfTextExtractionServiceTest.php | UNREVIEWED | DOC | — |
| B-d44f6e8735492b649d37f8826bcf852630af6a19 | vaultflow_frontend/src/App.tsx | UNREVIEWED | X | — |
| B-ebbba04b12059c4c722b1aed81b7427107154c50 | vaultflow_frontend/src/components/ConflictResolverModal.tsx | UNREVIEWED | X | — |
| B-6357da6dc6863f40a6a617fe864a084d39184759 | vaultflow_frontend/src/components/LanguageToggle.tsx | UNREVIEWED | X | — |
| B-33d7d4839d5b72573356c089cab4742be440c4e3 | vaultflow_frontend/src/components/Layout.tsx | UNREVIEWED | X | — |
| B-e09abd9029716d3de2d9f900e492a20348328681 | vaultflow_frontend/src/components/NotificationCenter.tsx | UNREVIEWED | ALERT | — |
| B-d22bc91a0a7caab943da88f1d298553933ea2aa5 | vaultflow_frontend/src/components/NotificationToast.tsx | UNREVIEWED | ALERT | — |
| B-55100f31ad4004c04dc13f6aae3a547c154a0405 | vaultflow_frontend/src/components/PrivacyToggle.tsx | UNREVIEWED | X | — |
| B-287b91f7608e7af7e291143441cabe0f0031f79c | vaultflow_frontend/src/components/StrategyWidget.tsx | UNREVIEWED | STRAT | — |
| B-3af8b3dd2c6603b614380cf5f94370b88574e4a9 | vaultflow_frontend/src/components/ThemeToggle.tsx | UNREVIEWED | X | — |
| B-3c16b2cf54838c295fb5c2f7a895911ea92c28ea | vaultflow_frontend/src/components/charts/ExpensesPieChart.tsx | UNREVIEWED | X | — |
| B-feaa50ace76e1aaf8ff1aca894a2dac7c5603a20 | vaultflow_frontend/src/components/charts/TrendLineChart.tsx | UNREVIEWED | X | — |
| B-512ed16a6ef885902e1ac8cb80f4479f20dfa578 | vaultflow_frontend/src/components/charts/index.ts | UNREVIEWED | X | — |
| B-d6bae25768ba480b6ad739dd8b60a7504fdd7ca9 | vaultflow_frontend/src/components/icons/BrandIcons.tsx | UNREVIEWED | X | — |
| B-a0415beb055e5d2648935b554f1eb310445b9156 | vaultflow_frontend/src/components/modals/CloudConnectModal.tsx | UNREVIEWED | X | — |
| B-8a8a4d920e583e24e2a5f1590347737858ff827a | vaultflow_frontend/src/components/modals/PasswordModal.tsx | UNREVIEWED | X | — |
| B-ae4680db54956d9c96d078987d49e50783089457 | vaultflow_frontend/src/components/modals/configuration/StepAssets.tsx | UNREVIEWED | MARK | — |
| B-d44bb089fff84202e21284c32a7fe96bc266b1fa | vaultflow_frontend/src/components/modals/configuration/StepBudget.tsx | UNREVIEWED | BUD | — |
| B-de919c00146ba608ae2b3ca3f6655615e7a79bb0 | vaultflow_frontend/src/components/modals/configuration/StepCloud.tsx | UNREVIEWED | X | — |
| B-8ba242d881d3b3fa74adfa4ff7e4ea1a958c8968 | vaultflow_frontend/src/components/modals/configuration/StepFunds.tsx | UNREVIEWED | BUD | — |
| B-7a24757113b909f6565c18e59dd608bc840f1260 | vaultflow_frontend/src/components/modals/configuration/StepGarage.tsx | UNREVIEWED | BUD | — |
| B-90bd2fde12cb81968102500598cba28924db8f52 | vaultflow_frontend/src/components/modals/configuration/StepIncome.tsx | UNREVIEWED | INC | — |
| B-4c5c5a45c41409083391b2639854e702fd236458 | vaultflow_frontend/src/components/modals/configuration/StepRegion.tsx | UNREVIEWED | X | — |
| B-acf5c5dc491f53a25e322ff608d89672b1db44e0 | vaultflow_frontend/src/components/modals/configuration/index.tsx | UNREVIEWED | X | — |
| B-1b1a9fd4bbaa827a5611f785c5b6b4f89a78c54e | vaultflow_frontend/src/components/modules/dashboard/DashboardGrid.tsx | UNREVIEWED | X | — |
| B-35e2f4a15fe5092900ff07050f4421a503652762 | vaultflow_frontend/src/components/modules/dashboard/StatCard.tsx | UNREVIEWED | X | — |
| B-bc942df652238a2ca5b70efd004e4f948d6a5d1a | vaultflow_frontend/src/components/modules/dashboard/WidgetCard.tsx | UNREVIEWED | X | — |
| B-24a9bf6be8765a5edeb72eca7c3b5a01b523958c | vaultflow_frontend/src/components/modules/strategy/StrategyChecklist.tsx | UNREVIEWED | STRAT | — |
| B-1b5418f5ab252f80fb005aeea439cd314eb57b0a | vaultflow_frontend/src/constants/index.ts | UNREVIEWED | X | — |
| B-fd058e8844be67996d27499e445a0facf976e4a8 | vaultflow_frontend/src/context/FinanceContext.tsx | UNREVIEWED | LED | — |
| B-8dfb014515eef360481fd82f17d75e3083c05d1e | vaultflow_frontend/src/context/NotificationContext.tsx | UNREVIEWED | ALERT | — |
| B-7d7bb483dbbcb1638dfafd726ef746d18e2dfa52 | vaultflow_frontend/src/context/PrivacyContext.tsx | UNREVIEWED | X | — |
| B-0c50725bd6ec1de9a27ec036655dd6d2f98cc725 | vaultflow_frontend/src/context/SyncContext.tsx | PARTIALLY_REVIEWED | SYNC | BR-20 PL-01 |
| B-43ebdb1986c3174b1ec6d5fa52d588c0a18a0d91 | vaultflow_frontend/src/context/index.ts | UNREVIEWED | X | — |
| B-2abdb48b6162e0a768f19ac446930a76cc554093 | vaultflow_frontend/src/core/crypto/cryptoService.ts | UNREVIEWED | MARK | — |
| B-3d17607ad8165c4f0ef92ca772943b2f6deb29d8 | vaultflow_frontend/src/core/crypto/index.ts | UNREVIEWED | MARK | — |
| B-49f20aa0c4406cf7ff28fbc0f0a726a6e812508f | vaultflow_frontend/src/core/domain/base.ts | UNREVIEWED | X | — |
| B-daf172c294c60e95794bfdc594e7d9c097e97f40 | vaultflow_frontend/src/core/domain/types.ts | UNREVIEWED | X | — |
| B-e17fe6456b88dda5966a6e158076d430bf1e8c91 | vaultflow_frontend/src/core/i18n/i18n.ts | UNREVIEWED | X | — |
| B-6364a621c18ce89fc3e3d868e3f20a9d00e20cc7 | vaultflow_frontend/src/core/i18n/index.ts | UNREVIEWED | X | — |
| B-eaebc528d94c31fb8093c4124393236b9f03c022 | vaultflow_frontend/src/core/i18n/translations.ts | UNREVIEWED | X | — |
| B-3d8d09e302817048613a57b3bb33b12012a4bb02 | vaultflow_frontend/src/core/realtime/index.ts | UNREVIEWED | X | — |
| B-d4f3a269dfa0cbb1df0dce7a508d17e3aafe208d | vaultflow_frontend/src/core/realtime/useRealtimeUpdates.ts | UNREVIEWED | X | — |
| B-bcce1d031c85dd86ed6c30be10c9d957bc6ac3be | vaultflow_frontend/src/core/routes/types.ts | UNREVIEWED | X | — |
| B-399da3ed31bd5c432a22f3edfa18ff1ad990eeff | vaultflow_frontend/src/core/ui/AppFooter.tsx | UNREVIEWED | X | — |
| B-ce4d8d967d293e71f19b799f31fcbf0c070a742d | vaultflow_frontend/src/core/ui/Breadcrumb.tsx | UNREVIEWED | X | — |
| B-122a62d6bb23800b8d40919ab6a69332f4f41982 | vaultflow_frontend/src/core/ui/Button.tsx | UNREVIEWED | X | — |
| B-471cb2080089d816b30a7458526fcdad6dfafd67 | vaultflow_frontend/src/core/ui/Card.tsx | UNREVIEWED | X | — |
| B-63ca0e636b8dc66dab29bc8d1b62b52e6c8581a6 | vaultflow_frontend/src/core/ui/Checkbox.tsx | UNREVIEWED | X | — |
| B-acd2b46f1b858efe7e8106fa1d40b51ce960ba21 | vaultflow_frontend/src/core/ui/ConfigurationCard.tsx | UNREVIEWED | X | — |
| B-f579841c79f2225e5a400ee1c3fa0aef72992c42 | vaultflow_frontend/src/core/ui/ContextMenu.tsx | UNREVIEWED | X | — |
| B-61ff8001b76f0977a11bc387de37fe7b7b233549 | vaultflow_frontend/src/core/ui/CurrencySelector.tsx | UNREVIEWED | X | — |
| B-b1039bcf7b0455f983776696197e3de7b066b0c1 | vaultflow_frontend/src/core/ui/DatePicker.tsx | UNREVIEWED | X | — |
| B-899e7e7fab4b4126bdbc5c5557bd816524142112 | vaultflow_frontend/src/core/ui/Dropdown.tsx | UNREVIEWED | X | — |
| B-d09957f15c0685afe9bf27980f2d144accc79e3f | vaultflow_frontend/src/core/ui/EmptyState.tsx | UNREVIEWED | X | — |
| B-0a37b3fe307ab589bf54932c4381db0b4f89cf21 | vaultflow_frontend/src/core/ui/FeatureHeader.tsx | UNREVIEWED | X | — |
| B-09187ff6fbea6c82836ac977e476ef4c4707b0db | vaultflow_frontend/src/core/ui/FinanceCard.tsx | UNREVIEWED | X | — |
| B-153868e0750957d31bd473cf45a7b8848625cca1 | vaultflow_frontend/src/core/ui/GroupedDropdown.tsx | UNREVIEWED | X | — |
| B-6ab80fdcd39381eaa849a28285f17a9ad0613e9b | vaultflow_frontend/src/core/ui/InfoBox.tsx | UNREVIEWED | X | — |
| B-9e6266d697607c3a0880aecf294388e40483009f | vaultflow_frontend/src/core/ui/Input.tsx | UNREVIEWED | X | — |
| B-ebb0139de9e62b3e0e7890e7b48e0cd0f1c0528f | vaultflow_frontend/src/core/ui/InputCurrency.tsx | UNREVIEWED | X | — |
| B-0b0ed9b03fe93e7375fbed5f146c1f8850ef2d11 | vaultflow_frontend/src/core/ui/ModalFooter.tsx | UNREVIEWED | X | — |
| B-b65fd13cb7b95d79ba91797d547cefb38d4da87f | vaultflow_frontend/src/core/ui/ModalLayout.tsx | UNREVIEWED | X | — |
| B-a37d7def1f114c8188652faeb7cdb817b07c26ad | vaultflow_frontend/src/core/ui/OffCanvas.tsx | UNREVIEWED | X | — |
| B-0b3876883ea702a36489f8be963f7bd9cd3484cf | vaultflow_frontend/src/core/ui/ProgressBar.tsx | UNREVIEWED | X | — |
| B-fddcefc7d6552d73eda2e5f814daed4f614fcaa3 | vaultflow_frontend/src/core/ui/Select.tsx | UNREVIEWED | X | — |
| B-099dbc956765bf7d70b72d1467cc9a89094cd534 | vaultflow_frontend/src/core/ui/SelectFrequency.tsx | UNREVIEWED | X | — |
| B-9c3545fc3409f4a00feb60311f977f586909e491 | vaultflow_frontend/src/core/ui/SelectGrouped.tsx | UNREVIEWED | X | — |
| B-2e712174c191615d090f547b1577d33c379072c4 | vaultflow_frontend/src/core/ui/Stepper.tsx | UNREVIEWED | X | — |
| B-a534a2c83d9d778edbbf0ae0581bfbabf7f25a4a | vaultflow_frontend/src/core/ui/TimePicker.tsx | UNREVIEWED | X | — |
| B-4455d4bb719d7433610b67343dda7bda1225ba9b | vaultflow_frontend/src/core/ui/Toggle.tsx | UNREVIEWED | X | — |
| B-bc243ccfd06adc94ac22e810cb5a7629fbadcbd9 | vaultflow_frontend/src/core/ui/index.ts | UNREVIEWED | X | — |
| B-48cf1b323c3e48d03e054ee53f5dba7b64057885 | vaultflow_frontend/src/core/validation/types.ts | UNREVIEWED | X | — |
| B-1048d5f7f18f1105f2a76b741dfc1b2f0e407a98 | vaultflow_frontend/src/core/validation/useFeatureValidation.ts | UNREVIEWED | X | — |
| B-cbc4f09d3940041d6563279edd24ab32d16f3ea7 | vaultflow_frontend/src/features/analytics/application/useAnalytics.ts | UNREVIEWED | PROJ | — |
| B-e57eef56c1e710e860ee097f26adb4c4b5956c0c | vaultflow_frontend/src/features/analytics/application/useProjections.ts | UNREVIEWED | PROJ | — |
| B-bb397adc69daa801d4c624bdeda1397ff1c1e7fe | vaultflow_frontend/src/features/analytics/domain/types.ts | UNREVIEWED | PROJ | — |
| B-dd1607fe4e3119d90c868c41d0b9abc90009d0a8 | vaultflow_frontend/src/features/analytics/index.ts | UNREVIEWED | PROJ | — |
| B-367dac6d2c42655adc383e839b1d00882a228b97 | vaultflow_frontend/src/features/analytics/presentation/components/AnalyticsWidget.tsx | UNREVIEWED | PROJ | — |
| B-7271526a80d0c6ee0b863ebe0396ba5a8ab2c9c0 | vaultflow_frontend/src/features/analytics/presentation/components/ExportAnalytics.tsx | UNREVIEWED | REPORT | — |
| B-2cc3411bf68f9b44fe1dabbdcc0cf8cfaf459594 | vaultflow_frontend/src/features/analytics/presentation/components/NetWorthChart.tsx | UNREVIEWED | PROJ | — |
| B-23985b75c0a6551a28047f24e582e1fe7c70980b | vaultflow_frontend/src/features/analytics/presentation/components/ProjectionsChart.tsx | UNREVIEWED | PROJ | — |
| B-b3c64a4f7b1994acf667dec0cfdddd9440008886 | vaultflow_frontend/src/features/analytics/presentation/components/SavingsRateWidget.tsx | UNREVIEWED | PROJ | — |
| B-8671e16ac3d65e53f153bd918aa40d80fa857be4 | vaultflow_frontend/src/features/analytics/presentation/components/SpendingPieChart.tsx | UNREVIEWED | PROJ | — |
| B-27c9bfeec6c1bc3e4b9a2c24233f7e938cd6b063 | vaultflow_frontend/src/features/analytics/presentation/index.ts | UNREVIEWED | PROJ | — |
| B-55f0f1a0264657072c61579e31a1dfbdf60cc7e6 | vaultflow_frontend/src/features/analytics/presentation/pages/AnalyticsPage.tsx | UNREVIEWED | PROJ | — |
| B-860824e853e86b8bcb7cbfb55e0daa197a09d4a6 | vaultflow_frontend/src/features/analytics/presentation/pages/CashFlowPage.tsx | UNREVIEWED | PROJ | — |
| B-5862ede6b0418205902fef3f402242d7e1a1bb0f | vaultflow_frontend/src/features/analytics/routes.tsx | UNREVIEWED | PROJ | — |
| B-8a7a91c1022ef2bbac1860139d0f51b16e6e4cf3 | vaultflow_frontend/src/features/assets/application/useAssets.ts | UNREVIEWED | MARK | — |
| B-491785734d0f90d78a5342afe25aeada7c96202c | vaultflow_frontend/src/features/assets/application/useCryptoPrices.ts | UNREVIEWED | MARK | — |
| B-cc3cd5897ae16fca4ecd3c256d08be8e716efd88 | vaultflow_frontend/src/features/assets/domain/logic.ts | PARTIALLY_REVIEWED | MARK | BR-09 |
| B-e0cc6d389be3cd05fa3881bbfd15fd749077665f | vaultflow_frontend/src/features/assets/domain/types.ts | UNREVIEWED | MARK | — |
| B-4cb3328669a30516f736f3d72b0a1b4989d428e8 | vaultflow_frontend/src/features/assets/index.ts | UNREVIEWED | MARK | — |
| B-76b0d2d51875294652f2a7f147ef006e05b9dcf4 | vaultflow_frontend/src/features/assets/locales/en.ts | UNREVIEWED | MARK | — |
| B-8732197524bc11b782038d41b1317a381663d914 | vaultflow_frontend/src/features/assets/locales/it.ts | UNREVIEWED | MARK | — |
| B-b8bca17bf43e2c04adfe7c9212d9d38dbbc94f0e | vaultflow_frontend/src/features/assets/presentation/components/AssetCard.tsx | UNREVIEWED | MARK | — |
| B-030652214ff6aabbf049c1ed971dba8820c38367 | vaultflow_frontend/src/features/assets/presentation/components/AssetCreateModal.tsx | UNREVIEWED | MARK | — |
| B-9534fbb0b1bbd08118ed7f2cb834dfb22c7b12c7 | vaultflow_frontend/src/features/assets/presentation/components/AssetEditModal.tsx | UNREVIEWED | MARK | — |
| B-a5ff4eefc943f1c9dd8ff7383bd6ddc8f09f8ec9 | vaultflow_frontend/src/features/assets/presentation/components/AssetTransactionModal.tsx | UNREVIEWED | MARK | — |
| B-74a8e84005a39cecc323d95e848ca900efcb6d22 | vaultflow_frontend/src/features/assets/presentation/components/AssetsList.tsx | UNREVIEWED | MARK | — |
| B-b464beb3cf0f018f654dc3cb33b2d017980fbc1b | vaultflow_frontend/src/features/assets/presentation/components/AssetsWidget.tsx | UNREVIEWED | MARK | — |
| B-3b4ddc5496a287e926bf4d0c57775fa9e5ef4e10 | vaultflow_frontend/src/features/assets/presentation/components/CoinIdAutocomplete.tsx | UNREVIEWED | MARK | — |
| B-d59aeae7efaee16580dfaf35cc3732d499d4c364 | vaultflow_frontend/src/features/assets/presentation/index.ts | UNREVIEWED | MARK | — |
| B-6e504351ab12f3a70d715d094e7722a23735f5de | vaultflow_frontend/src/features/assets/presentation/pages/AssetsPage.tsx | UNREVIEWED | MARK | — |
| B-2e04d0a7c86d7030f02c714675f89bc730d33646 | vaultflow_frontend/src/features/assets/routes.tsx | UNREVIEWED | MARK | — |
| B-81c843b0504d2dbc213e34ed5472a6db8912ab6f | vaultflow_frontend/src/features/auth/application/useAuth.ts | PARTIALLY_REVIEWED | AUTH | MOB-01 MOB-02 MOB-04 MOB-05 |
| B-b9bbc633305a2b7577d2689c7c628e489cce7c87 | vaultflow_frontend/src/features/auth/domain/types.ts | UNREVIEWED | AUTH | — |
| B-c5820eb7a215e875ba0b0d61565e13c8eeaac242 | vaultflow_frontend/src/features/auth/index.ts | UNREVIEWED | AUTH | — |
| B-81e0946195ed3f7aaa3bc3ae3affe707397ab9e7 | vaultflow_frontend/src/features/auth/locales/en.ts | UNREVIEWED | AUTH | — |
| B-b55b820219198ef2b2d549e96df694a6a5812a26 | vaultflow_frontend/src/features/auth/locales/it.ts | UNREVIEWED | AUTH | — |
| B-e359a8e70a4cb0904ffb5eee75b3fa892faf716d | vaultflow_frontend/src/features/auth/presentation/components/AuthLayout.tsx | UNREVIEWED | AUTH | — |
| B-ed93fb77f0fe8c23c61ab39615ab36a43980a386 | vaultflow_frontend/src/features/auth/presentation/pages/ForgotPasswordPage.tsx | UNREVIEWED | AUTH | — |
| B-212cf9514b376f81c3d49e62f7b10da223be4f00 | vaultflow_frontend/src/features/auth/presentation/pages/LoginPage.tsx | UNREVIEWED | AUTH | — |
| B-4d761e8dfb478a109768ec7aec02eed17df140f4 | vaultflow_frontend/src/features/auth/presentation/pages/RegisterPage.tsx | UNREVIEWED | AUTH | — |
| B-13687db59503b4b9577c72644d312f1a2aecf4b9 | vaultflow_frontend/src/features/auth/presentation/pages/TwoFactorPage.tsx | UNREVIEWED | AUTH | — |
| B-de0b29d4c393d5110d64dd3098e030ad6283d0c7 | vaultflow_frontend/src/features/auth/routes.tsx | UNREVIEWED | AUTH | — |
| B-2cbe167e3f2bc67aa7853a50311d8b9d08a4b662 | vaultflow_frontend/src/features/budget/application/useBudget.ts | PARTIALLY_REVIEWED | BUD | BR-06 BR-10 LMF-10 |
| B-e132a305446bace3a6c10b8b8f2b4b22a6c0fc92 | vaultflow_frontend/src/features/budget/domain/types.ts | UNREVIEWED | BUD | — |
| B-c8a2111c3f1aaef3771077f56d12c2b7084e8882 | vaultflow_frontend/src/features/budget/index.ts | UNREVIEWED | BUD | — |
| B-eadc3cad3d10f1abcda6d69f61ed81e2630f45f0 | vaultflow_frontend/src/features/budget/locales/en.ts | UNREVIEWED | BUD | — |
| B-a654e80a36a098ae0b36cb8f6710ce987c5842ef | vaultflow_frontend/src/features/budget/locales/it.ts | UNREVIEWED | BUD | — |
| B-62edc55ba39cfd7ece7404c0cfb8547dd3001ea4 | vaultflow_frontend/src/features/budget/presentation/components/BudgetConfigModal.tsx | UNREVIEWED | BUD | — |
| B-0312f08dde687ca74526d4f305bdb6c2be90367c | vaultflow_frontend/src/features/budget/presentation/components/BudgetDashboard.tsx | UNREVIEWED | BUD | — |
| B-d36d1a2f888483d209bcdf5e3951d5863784f6e6 | vaultflow_frontend/src/features/budget/presentation/components/BudgetWidget.tsx | UNREVIEWED | BUD | — |
| B-3d731ec7a94e7200c45f3c3d092a10ab2718d812 | vaultflow_frontend/src/features/budget/presentation/components/CategoryModal.tsx | UNREVIEWED | BUD | — |
| B-4fa9ef6fbf8149c0814797243204baae04da2f3a | vaultflow_frontend/src/features/budget/presentation/components/ExpenseModal.tsx | UNREVIEWED | BUD | — |
| B-6d98d69d2751902af685015ee2ecb807c998cc39 | vaultflow_frontend/src/features/budget/presentation/components/FixedCostsCard.tsx | UNREVIEWED | BUD | — |
| B-834f4912bc26112cfcb18d63bccfedfd9126c888 | vaultflow_frontend/src/features/budget/presentation/components/SubscriptionModal.tsx | UNREVIEWED | AUTH | — |
| B-99d718c9dab903951c9a13849f7ce7c59e55f61c | vaultflow_frontend/src/features/budget/presentation/components/VariableCostsCard.tsx | UNREVIEWED | BUD | — |
| B-4cb9e36b22870ca7c6b2d99a40e2a7d0acec2d9c | vaultflow_frontend/src/features/budget/presentation/index.ts | UNREVIEWED | BUD | — |
| B-a8050e56ff29417cfa2f6e22b0e27ae5d28a202a | vaultflow_frontend/src/features/budget/presentation/pages/BudgetPage.tsx | UNREVIEWED | BUD | — |
| B-23e8274cf907273b190b7484d197965258e0cfba | vaultflow_frontend/src/features/budget/presentation/utils/brandIcons.tsx | UNREVIEWED | BUD | — |
| B-84ad71aeb1bad4c542bacbb4f08ce4f994908da1 | vaultflow_frontend/src/features/budget/routes.tsx | UNREVIEWED | BUD | — |
| B-d1d4948b05c0e4a96d7c58e11d69464186d755d7 | vaultflow_frontend/src/features/dashboard/index.ts | UNREVIEWED | X | — |
| B-f526379efe73c26bb5984c06bb56efe9f99edae8 | vaultflow_frontend/src/features/dashboard/presentation/pages/DashboardPage.tsx | UNREVIEWED | X | — |
| B-7b31768e4aa024a491c254158ed1ecc4ef607702 | vaultflow_frontend/src/features/dashboard/routes.tsx | UNREVIEWED | X | — |
| B-b7776d1e33d3fce4a79909704bec50a3c1a106ab | vaultflow_frontend/src/features/debt/application/useDebt.ts | UNREVIEWED | DEBT | — |
| B-8c59e4f90287d24ed79d17b8410ebc0222f7ddb4 | vaultflow_frontend/src/features/debt/domain/types.ts | UNREVIEWED | DEBT | — |
| B-d652b7d86cb3fe47568e3e2be923f11d0b11cfce | vaultflow_frontend/src/features/debt/index.ts | UNREVIEWED | DEBT | — |
| B-90828933a008aaaf1f7e50c5a8573a3ef82b6e69 | vaultflow_frontend/src/features/debt/presentation/components/DebtWidget.tsx | UNREVIEWED | DEBT | — |
| B-15df2ab73616769f087e5345840bf7d5743d6a49 | vaultflow_frontend/src/features/debt/presentation/index.ts | UNREVIEWED | DEBT | — |
| B-daceb28a32a4e24d1de8e8f1ba0c074e078b5fde | vaultflow_frontend/src/features/debt/presentation/pages/DebtPage.tsx | UNREVIEWED | DEBT | — |
| B-911ba103fcb5be68f7a636cb43027d515863fc0c | vaultflow_frontend/src/features/debt/routes.tsx | UNREVIEWED | DEBT | — |
| B-d34aea3c720c64d77afab7bd934fd3ca071af09c | vaultflow_frontend/src/features/funds/application/useFunds.ts | UNREVIEWED | BUD | — |
| B-b003e8c9e03e58ac06256e9f1ac58efccdd49108 | vaultflow_frontend/src/features/funds/application/useGoals.ts | UNREVIEWED | PROJ | — |
| B-23c382a52e29c0ff087308b4fd7548b32161b07a | vaultflow_frontend/src/features/funds/domain/goalProjection.ts | PARTIALLY_REVIEWED | PROJ | BR-12 |
| B-11583fef403c5fa752bbe2f3fa0e55e20e579bd3 | vaultflow_frontend/src/features/funds/domain/types.ts | UNREVIEWED | BUD | — |
| B-38ba8346de4d929aa60d7e7519237a1d015be1ff | vaultflow_frontend/src/features/funds/index.ts | UNREVIEWED | BUD | — |
| B-33062b1019cf304be890b4ed5d22b2a592aa2db6 | vaultflow_frontend/src/features/funds/locales/en.ts | UNREVIEWED | BUD | — |
| B-0c1567bbb2c0ae1724c4327127ea3c461881ab7d | vaultflow_frontend/src/features/funds/locales/it.ts | UNREVIEWED | BUD | — |
| B-132c34b9a214be1a2325ccd26f4c9960d272c21d | vaultflow_frontend/src/features/funds/presentation/components/FundBentoCard.tsx | UNREVIEWED | BUD | — |
| B-0432c16488d85099df0d68e7d06677c1ef08bcd8 | vaultflow_frontend/src/features/funds/presentation/components/FundCard.tsx | UNREVIEWED | BUD | — |
| B-164a60c621b12f646c74d6f90a8f99694656fb29 | vaultflow_frontend/src/features/funds/presentation/components/FundEditModal.tsx | UNREVIEWED | BUD | — |
| B-25be75f8c8c1da845cb2e1b6004afc8b0f42bba6 | vaultflow_frontend/src/features/funds/presentation/components/FundsList.tsx | UNREVIEWED | BUD | — |
| B-4a815eea1b2b2fcf9f1274d8040ab4f88178a856 | vaultflow_frontend/src/features/funds/presentation/components/FundsWidget.tsx | UNREVIEWED | BUD | — |
| B-f9bb491abd36446da2ca563cf76cbd687ac8077e | vaultflow_frontend/src/features/funds/presentation/components/goals/GoalCard.tsx | UNREVIEWED | PROJ | — |
| B-0b8c816aa7847e7a90eadeb6711f6a6b3040c4bf | vaultflow_frontend/src/features/funds/presentation/components/goals/GoalEditModal.tsx | UNREVIEWED | PROJ | — |
| B-2d531ff3bd10e7436e35e073680141695e01dbc3 | vaultflow_frontend/src/features/funds/presentation/components/goals/GoalsSection.tsx | UNREVIEWED | PROJ | — |
| B-79e894bf96cf6568b3c1dc60565e223546a022de | vaultflow_frontend/src/features/funds/presentation/components/goals/ScenarioCard.tsx | UNREVIEWED | PROJ | — |
| B-aea80d1124e57faec7a49c8a0d1b33264df34f9f | vaultflow_frontend/src/features/funds/presentation/components/goals/ScenarioComparisonChart.tsx | UNREVIEWED | PROJ | — |
| B-e12aa48b63797048d68edc4eaef86d01b3353747 | vaultflow_frontend/src/features/funds/presentation/components/goals/ScenarioComparisonTable.tsx | UNREVIEWED | PROJ | — |
| B-099231eb5661c0cf5d4e8beb6bce44b2f23dbfd5 | vaultflow_frontend/src/features/funds/presentation/index.ts | UNREVIEWED | BUD | — |
| B-20d754cab0946f1a0f68cc4cf436bb6a9e8dfbc0 | vaultflow_frontend/src/features/funds/presentation/pages/FundsPage.tsx | UNREVIEWED | BUD | — |
| B-d81af99eaa9e23f1082ef79713b3d785bec07a88 | vaultflow_frontend/src/features/funds/presentation/pages/GoalDetailPage.tsx | UNREVIEWED | PROJ | — |
| B-0b2f89e47ee2166f7f90fc3abf371675d0bb62ff | vaultflow_frontend/src/features/funds/routes.tsx | UNREVIEWED | BUD | — |
| B-8f82ff6de43ff5a2b291bdd830829e501b091ef3 | vaultflow_frontend/src/features/garage/application/useGarage.ts | PARTIALLY_REVIEWED | BUD | BR-08 BR-17 |
| B-ab3bfc979bf016bffdf78bc1007d3a0b3cb04d35 | vaultflow_frontend/src/features/garage/domain/logic.ts | PARTIALLY_REVIEWED | BUD | BR-08 |
| B-0f79bc278d8201600eb73dc865035fe790fbfcba | vaultflow_frontend/src/features/garage/domain/types.ts | UNREVIEWED | BUD | — |
| B-00e8eab964ced54d782e846f1ec6c454ee910bc0 | vaultflow_frontend/src/features/garage/index.ts | UNREVIEWED | BUD | — |
| B-a607b5b64ddc050ab5681628be5c4b82effd5e27 | vaultflow_frontend/src/features/garage/locales/en.ts | UNREVIEWED | BUD | — |
| B-4d2f1236ff29324c7fa6acbca5658d6e4bc909a4 | vaultflow_frontend/src/features/garage/locales/it.ts | UNREVIEWED | BUD | — |
| B-44c0281b7321a255790528477f653f0f13bc232b | vaultflow_frontend/src/features/garage/presentation/components/GarageList.tsx | UNREVIEWED | BUD | — |
| B-f731e431b75543171e577aa753dbd40ee8e34bfe | vaultflow_frontend/src/features/garage/presentation/components/GarageWidget.tsx | UNREVIEWED | BUD | — |
| B-dcef2836c274011c3d179f6bb3cdb1b62d26c60e | vaultflow_frontend/src/features/garage/presentation/components/VehicleCard.tsx | UNREVIEWED | BUD | — |
| B-fd10724c0e7e1f6aea366b6be921e2b7c3d04749 | vaultflow_frontend/src/features/garage/presentation/components/VehicleModal.tsx | UNREVIEWED | BUD | — |
| B-12f5d4359e74b04541be1c6ef4d3c7c329d147c7 | vaultflow_frontend/src/features/garage/presentation/index.ts | UNREVIEWED | BUD | — |
| B-7df717cf37411bdc1923254f3a9106376f44833d | vaultflow_frontend/src/features/garage/presentation/pages/GaragePage.tsx | UNREVIEWED | BUD | — |
| B-6d5325e7beea3880b65c072bc88d98cdb9237723 | vaultflow_frontend/src/features/garage/routes.tsx | UNREVIEWED | BUD | — |
| B-74168fa014e3dc7dd99297cc512a47c10938c411 | vaultflow_frontend/src/features/income/application/useIncome.ts | UNREVIEWED | INC | — |
| B-65afe39d26e304666e66077dd0a9762981d5c9af | vaultflow_frontend/src/features/income/domain/types.ts | UNREVIEWED | INC | — |
| B-d382c78cb65a386eee5e01ede35827054986d493 | vaultflow_frontend/src/features/income/locales/en.ts | UNREVIEWED | INC | — |
| B-1fd25575f64a0d240b3a2a3f4be47522f8106d60 | vaultflow_frontend/src/features/income/locales/it.ts | UNREVIEWED | INC | — |
| B-1f75a22dd1958d570ca04834a6e644a0e1ff553b | vaultflow_frontend/src/features/income/presentation/components/IncomeCard.tsx | UNREVIEWED | INC | — |
| B-85dd884769f7fd533253a4fc509b27b51ca23273 | vaultflow_frontend/src/features/income/presentation/components/IncomeList.tsx | UNREVIEWED | INC | — |
| B-39732c6040d32803622e0d1b0194570259f68906 | vaultflow_frontend/src/features/income/presentation/components/IncomeModal.tsx | UNREVIEWED | INC | — |
| B-66c39dc3af4147cd4abd752502e9e4413bcf6914 | vaultflow_frontend/src/features/income/presentation/index.ts | UNREVIEWED | INC | — |
| B-0ca373b1470a64da63d049fe85a8127bbd317c79 | vaultflow_frontend/src/features/income/presentation/pages/Income.tsx | UNREVIEWED | INC | — |
| B-c664eecfb99a8c18aebb42fe7cd08fb42f7914fd | vaultflow_frontend/src/features/income/routes.tsx | UNREVIEWED | INC | — |
| B-ad859ce1bdc1a26d9aa8ff001fcebc4a9d32c99f | vaultflow_frontend/src/features/landing/domain/types.ts | UNREVIEWED | X | — |
| B-d454e99b5e1aa9dc1ace83f47587c300957de16e | vaultflow_frontend/src/features/landing/index.ts | UNREVIEWED | X | — |
| B-359cd2f415d05063d4e7f6a3a551da6a66200be7 | vaultflow_frontend/src/features/landing/locales/en.ts | UNREVIEWED | X | — |
| B-37ef4516059c6b99c8ee403eec8724f2ea8b384e | vaultflow_frontend/src/features/landing/locales/it.ts | UNREVIEWED | X | — |
| B-07f465e6cd69c1982782931bb7653e6bf1178bb0 | vaultflow_frontend/src/features/landing/presentation/layouts/LandingLayout.tsx | UNREVIEWED | X | — |
| B-a48e8a9cd6cdce26d0f4cdfba5f42a017740b29a | vaultflow_frontend/src/features/landing/presentation/pages/AIFeaturesPage.tsx | UNREVIEWED | X | — |
| B-31399d46f67868647c88a255fe39290139c20dcc | vaultflow_frontend/src/features/landing/presentation/pages/AboutPage.tsx | UNREVIEWED | X | — |
| B-f510f3d3bd057cfd57033f7c1f4c505cd750777a | vaultflow_frontend/src/features/landing/presentation/pages/ContactPage.tsx | UNREVIEWED | X | — |
| B-f03e38b8871db3cce81a520029773d4661b30a46 | vaultflow_frontend/src/features/landing/presentation/pages/CookiePolicyPage.tsx | UNREVIEWED | AUTH | — |
| B-c5f751a67816190bac5b5a0bd27f12b69c994d1e | vaultflow_frontend/src/features/landing/presentation/pages/FaqPage.tsx | UNREVIEWED | X | — |
| B-4dd152b0977b04481a3b5281015e37f1027bbfe1 | vaultflow_frontend/src/features/landing/presentation/pages/HomePage.tsx | UNREVIEWED | X | — |
| B-c27770120d43d0054c8822211e9970c837c85b6b | vaultflow_frontend/src/features/landing/presentation/pages/LandingGatePage.tsx | UNREVIEWED | X | — |
| B-0dd1b5139393f43596d0d9822285c3798c662d51 | vaultflow_frontend/src/features/landing/presentation/pages/NotFoundPage.tsx | UNREVIEWED | X | — |
| B-7add3ae962d3d3a8f872c98ba5ec669ed9f588e5 | vaultflow_frontend/src/features/landing/presentation/pages/PricingPage.tsx | UNREVIEWED | X | — |
| B-c918ca64bdd26f155d5dffbd81c220331f9a9ded | vaultflow_frontend/src/features/landing/presentation/pages/PrivacyPage.tsx | UNREVIEWED | X | — |
| B-355b1284ad34cc5c497c75af72a596c54220d55e | vaultflow_frontend/src/features/landing/presentation/pages/TermsPage.tsx | UNREVIEWED | X | — |
| B-2d7a71d50f76f618090c265ff706192c822fd84d | vaultflow_frontend/src/features/landing/routes.tsx | UNREVIEWED | X | — |
| B-69d5e81d376bb8db7635973dcafe6ac3691b445e | vaultflow_frontend/src/features/payslips/application/usePayslips.ts | UNREVIEWED | DOC | — |
| B-877935e3da9cb67fc09cb426ba2a10eea7610690 | vaultflow_frontend/src/features/payslips/domain/types.ts | UNREVIEWED | DOC | — |
| B-403728977a2c95add84f6d60d6427cb34e425a2a | vaultflow_frontend/src/features/payslips/index.ts | UNREVIEWED | DOC | — |
| B-1932917aec51cf00d286bce3e97df281a45cc30b | vaultflow_frontend/src/features/payslips/infrastructure/api.ts | UNREVIEWED | DOC | — |
| B-ff44e33c93801342ef0e9ac0fac31e97169bf883 | vaultflow_frontend/src/features/payslips/locales/en.ts | UNREVIEWED | DOC | — |
| B-633554a72e23657280557d4a10d275d4511a7f51 | vaultflow_frontend/src/features/payslips/locales/it.ts | UNREVIEWED | DOC | — |
| B-8293efe9ebed25d2b9273537533dc84fd9b24169 | vaultflow_frontend/src/features/payslips/presentation/components/AnomalyList.tsx | UNREVIEWED | DOC | — |
| B-b363cc6832927bee7accea39b0744ff34c44a837 | vaultflow_frontend/src/features/payslips/presentation/components/PayslipTimelineTable.tsx | UNREVIEWED | DOC | — |
| B-d6101d0f641b2efb419c0aef064c84ff0e1216e6 | vaultflow_frontend/src/features/payslips/presentation/components/PayslipUpload.tsx | UNREVIEWED | DOC | — |
| B-e7d9f0a8d17f077367b360baf0b395c884a57a77 | vaultflow_frontend/src/features/payslips/presentation/components/TargetNetWidget.tsx | UNREVIEWED | DOC | — |
| B-f49e5731ac5f62880abb861a967bd2e02636f6d7 | vaultflow_frontend/src/features/payslips/presentation/index.ts | UNREVIEWED | DOC | — |
| B-39aeadcfb76e862de5ffa7345ee5cb36d1d1f71e | vaultflow_frontend/src/features/payslips/presentation/pages/PayslipsPage.tsx | UNREVIEWED | DOC | — |
| B-7a4e52a03ce48b77dd12203325f0155de0aaefa9 | vaultflow_frontend/src/features/payslips/routes.tsx | UNREVIEWED | DOC | — |
| B-015ba0cdd716068b07bf25b8eb0e7b2d71d18afd | vaultflow_frontend/src/features/smart-capture/application/useSmartCapture.ts | PARTIALLY_REVIEWED | AI | MOB-07 |
| B-36c67dd2e126fc055bbf5262a3e8b95e45d0872c | vaultflow_frontend/src/features/smart-capture/domain/types.ts | UNREVIEWED | AI | — |
| B-c67d71314fa46b2de70502bd374e172fd3af1409 | vaultflow_frontend/src/features/smart-capture/index.ts | UNREVIEWED | AI | — |
| B-7666430afb02ecc4a426f6c5c391c26601eff3a5 | vaultflow_frontend/src/features/smart-capture/infrastructure/api.ts | UNREVIEWED | AI | — |
| B-399f9ff1c5c86cc61c2405e4629fcf71acd058ed | vaultflow_frontend/src/features/smart-capture/locales/en.ts | UNREVIEWED | AI | — |
| B-55e34e165e3fc5cdacb0740abb9461646b30ec30 | vaultflow_frontend/src/features/smart-capture/locales/it.ts | UNREVIEWED | AI | — |
| B-c584ab99c09d7cfc86ae52c3e1e3f7849f060e6a | vaultflow_frontend/src/features/smart-capture/presentation/components/SmartCaptureInput.tsx | UNREVIEWED | AI | — |
| B-1f5ef90b1a2dd93ab85c1ec52d5d6eca2a6cc74a | vaultflow_frontend/src/features/strategy/application/useStrategy.ts | PARTIALLY_REVIEWED | STRAT | BR-01 BR-13 |
| B-5e87ce493996904dcffe70c99d376daeb642dfe6 | vaultflow_frontend/src/features/strategy/domain/alertLogic.ts | PARTIALLY_REVIEWED | ALERT | BR-14 |
| B-de2ed818b51cbfcb4b697e32ddf358773d3981ba | vaultflow_frontend/src/features/strategy/domain/alertTypes.ts | UNREVIEWED | ALERT | — |
| B-cfa8edb1e3549a9407e1973b1b229537914fd76f | vaultflow_frontend/src/features/strategy/domain/logic.ts | PARTIALLY_REVIEWED | STRAT | BR-13 |
| B-1cc21bf7c9fd43e91a3117b9c49512543e0b3fef | vaultflow_frontend/src/features/strategy/domain/strategyImport.ts | PARTIALLY_REVIEWED | STRAT | BR-19 |
| B-f15153bb7f1594de1d1e7c103a0f56e7a5f5c9c1 | vaultflow_frontend/src/features/strategy/domain/types.ts | UNREVIEWED | STRAT | — |
| B-279094cc4e90f097966b4685d5ea228bbc40e02a | vaultflow_frontend/src/features/strategy/index.ts | UNREVIEWED | STRAT | — |
| B-367bf6abea0beaadd49c7bff6bae33e56b036ab4 | vaultflow_frontend/src/features/strategy/locales/en.ts | UNREVIEWED | STRAT | — |
| B-806dca7c564f01b67d85ea1600d6a9067b10dca5 | vaultflow_frontend/src/features/strategy/locales/it.ts | UNREVIEWED | STRAT | — |
| B-ec79d6ccd873df1653e4439edd989715c908cbb4 | vaultflow_frontend/src/features/strategy/presentation/components/StrategyAlerts.tsx | UNREVIEWED | ALERT | — |
| B-45bdc078c75d3edc3d4492c7d275b56cae3c2ee6 | vaultflow_frontend/src/features/strategy/presentation/components/StrategyCard.tsx | UNREVIEWED | STRAT | — |
| B-d382fef519b58c343732b4facb598b9d2bbbe9f9 | vaultflow_frontend/src/features/strategy/presentation/components/StrategyEditor.tsx | UNREVIEWED | STRAT | — |
| B-b14ca5b8ab14f6e70182930b4c13dd1d85ccb546 | vaultflow_frontend/src/features/strategy/presentation/components/StrategyWidget.tsx | UNREVIEWED | STRAT | — |
| B-cef63e7d5075c0443768aa7f27a0e8de6c7a97d5 | vaultflow_frontend/src/features/strategy/presentation/index.ts | UNREVIEWED | STRAT | — |
| B-298711c8eb949191002f72df0f2ad83dae07af12 | vaultflow_frontend/src/features/strategy/presentation/pages/StrategyPage.tsx | UNREVIEWED | STRAT | — |
| B-578d79c43e2c8ba9509057a97de9791f5f52012d | vaultflow_frontend/src/features/strategy/routes.tsx | UNREVIEWED | STRAT | — |
| B-436ee00c29c1a1069540b25fc1d40b9cb6adf305 | vaultflow_frontend/src/features/subscription/domain/types.ts | UNREVIEWED | AUTH | — |
| B-47570b610196f732990dc265696a26807f8f93f9 | vaultflow_frontend/src/features/subscription/index.ts | UNREVIEWED | AUTH | — |
| B-a95611bdf6d4abca82afc64d6fc2684d930671f7 | vaultflow_frontend/src/features/subscription/infrastructure/api.ts | UNREVIEWED | AUTH | — |
| B-e733324a14c47dc3d279de954d7585994d6454d1 | vaultflow_frontend/src/features/sync/application/syncService.ts | UNREVIEWED | SYNC | — |
| B-551d9582d583abcdbab0d3eaebbce1895978c8f7 | vaultflow_frontend/src/features/sync/domain/types.ts | UNREVIEWED | SYNC | — |
| B-c4961784f950508ffe755206f95aa9a376e204f1 | vaultflow_frontend/src/features/sync/index.ts | UNREVIEWED | SYNC | — |
| B-a0b44b7f47295b7460f70f403262a49992a5f7f0 | vaultflow_frontend/src/features/sync/infrastructure/api.ts | UNREVIEWED | SYNC | — |
| B-c85a43f8285612cf8535e4b7b98e1893456137ad | vaultflow_frontend/src/features/tax/application/useTax.ts | UNREVIEWED | FISC | — |
| B-c8a99112292e349792fc123b4771ee842fee8cae | vaultflow_frontend/src/features/tax/domain/types.ts | UNREVIEWED | FISC | — |
| B-988601270b429397caf995fc47d8cbf51a7798af | vaultflow_frontend/src/features/tax/presentation/components/InsightsFeed.tsx | UNREVIEWED | AI | — |
| B-d7524d12e8eec9556debd9cd5430727c8c208ce2 | vaultflow_frontend/src/features/tax/presentation/components/TaxCalendar.tsx | UNREVIEWED | FISC | — |
| B-33ea2d198a31ced64aa3b4446ffeed2e2a229bd1 | vaultflow_frontend/src/features/tax/presentation/components/TaxEstimatorWidget.tsx | UNREVIEWED | FISC | — |
| B-cc36bbdc21668dd8407cc27bb1cd9ac1e4669447 | vaultflow_frontend/src/features/tax/presentation/index.ts | UNREVIEWED | FISC | — |
| B-7a50673f12f86cc7870d914624f800f1b38a977e | vaultflow_frontend/src/features/tax/presentation/pages/TaxPage.tsx | UNREVIEWED | FISC | — |
| B-2b670f74e048942881d83822865e3387040d6f65 | vaultflow_frontend/src/features/tax/routes.tsx | UNREVIEWED | FISC | — |
| B-ccfbc71a2dc8d1bf9c8e72af1f2eb92fca17cc61 | vaultflow_frontend/src/features/transactions/application/bankProfiles.ts | UNREVIEWED | LED | — |
| B-1b4997cab002e68fb6b9e731bc04d15fcf271969 | vaultflow_frontend/src/features/transactions/application/importService.ts | PARTIALLY_REVIEWED | REC | BR-04 |
| B-cac70e9c67bba743b06d6070a576e78c2a74bba3 | vaultflow_frontend/src/features/transactions/application/transferMatching.ts | PARTIALLY_REVIEWED | REC | BR-05 |
| B-e7746e60b51a5f4d512f49be10592c87234ed067 | vaultflow_frontend/src/features/transactions/domain/types.ts | UNREVIEWED | LED | — |
| B-73b1e9c7f8f58614095ede9776970a6925267684 | vaultflow_frontend/src/features/transactions/index.ts | UNREVIEWED | LED | — |
| B-a54279d1098eee8d9628ef0adefe33d42c95f83e | vaultflow_frontend/src/features/transactions/locales/en.ts | UNREVIEWED | LED | — |
| B-4152ddaaf9eee664203706762f6c424fb812d88f | vaultflow_frontend/src/features/transactions/locales/it.ts | UNREVIEWED | LED | — |
| B-70e898b7c0c1546cb9f25c112cb76a341adb7e80 | vaultflow_frontend/src/features/transactions/presentation/components/ImportWizard.tsx | UNREVIEWED | LED | — |
| B-7fc43e7db27bdc4367c9dd59f77b880a2c07c125 | vaultflow_frontend/src/features/transactions/presentation/components/TransactionCard.tsx | UNREVIEWED | LED | — |
| B-2cf74c93ddc2a177d0c849a0b6330a4baaf43b61 | vaultflow_frontend/src/features/transactions/presentation/components/TransactionList.tsx | UNREVIEWED | LED | — |
| B-67152019e8453f719da2eb0ecf31a4b441e2a289 | vaultflow_frontend/src/features/transactions/presentation/pages/Transactions.tsx | UNREVIEWED | LED | — |
| B-e52b9022eee9bdba0929595fb05363a4bcf6bab9 | vaultflow_frontend/src/features/transactions/routes.tsx | UNREVIEWED | LED | — |
| B-b3083f9f893c0bea906ec7b10b892050e37436e0 | vaultflow_frontend/src/hooks/useIdleDetection.ts | UNREVIEWED | X | — |
| B-e78d7f55cf8f4fca7864ca4cf493c1751c99df9b | vaultflow_frontend/src/hooks/useStrategy.ts | UNREVIEWED | STRAT | — |
| B-0312fd84dc17525928bafdcad3d864fd9c06b176 | vaultflow_frontend/src/index.tsx | UNREVIEWED | X | — |
| B-2a2344aca3ae4cdcef40ce10f68b4c651fc59425 | vaultflow_frontend/src/services/api/apiClient.ts | UNREVIEWED | PLAT | — |
| B-51f79fc5234a611451b0c3ab02d61c7581d54dfd | vaultflow_frontend/src/services/api/config.ts | UNREVIEWED | PLAT | — |
| B-4923ed0b5e8a931e659aa7c338c035e45502f8d4 | vaultflow_frontend/src/services/api/index.ts | UNREVIEWED | PLAT | — |
| B-3c8af75906793d2891b4bae8c78f6ae034ee5247 | vaultflow_frontend/src/services/cloud/cloudService.ts | UNREVIEWED | X | — |
| B-9c1493cf0db1da6de48221749b8722613ddf729b | vaultflow_frontend/src/services/cloud/googleDriveProvider.ts | UNREVIEWED | X | — |
| B-67165fc6249b677fc01c807ea3c4aeef7408be5c | vaultflow_frontend/src/services/cloud/googleTypes.ts | UNREVIEWED | X | — |
| B-ff420c2fc85b2e90552c19fd8e4b2d388929edc0 | vaultflow_frontend/src/services/cryptoPriceService.ts | UNREVIEWED | MARK | — |
| B-bd86ece9bd3eb17e4e587e8959ae2959d4274513 | vaultflow_frontend/src/services/currencyService.ts | UNREVIEWED | X | — |
| B-af946f24351fe1f1af2f6c60832bf471cb0e942d | vaultflow_frontend/src/services/finance/balanceEngine.ts | PARTIALLY_REVIEWED | LED | BR-01 |
| B-2068f0ce9163beb94b677c00d42a30d29f92c49a | vaultflow_frontend/src/services/finance/index.ts | UNREVIEWED | X | — |
| B-040b244cae6e3d2c9b6ae798f58e7d15187d2a70 | vaultflow_frontend/src/services/financeService.ts | UNREVIEWED | LED | — |
| B-2cddd835ac85ea7fe82ddb5460456056c3fa0eb4 | vaultflow_frontend/src/services/insightsService.ts | UNREVIEWED | AI | — |
| B-fd1a7593f11c193cad31eec05884fdc37c716b1f | vaultflow_frontend/src/services/referenceDataService.ts | UNREVIEWED | X | — |
| B-b4634b6ee188e0b1a2592726595194623300f25c | vaultflow_frontend/src/shared/components/BlurAmount.tsx | UNREVIEWED | X | — |
| B-8108addc4c16ba522456d91a829927c665933452 | vaultflow_frontend/src/shared/types/index.ts | UNREVIEWED | X | — |
| B-5bf78313f4462ec1f5b6849b0ffcb1f3d3209aae | vaultflow_frontend/src/shared/utils/logger.ts | UNREVIEWED | X | — |
| B-c22dd2d606fe09cae00c0861fdb6de135bc6aad7 | vaultflow_frontend/src/shared/utils/sanitize.ts | UNREVIEWED | X | — |
| B-225f8790f9b143c0589e82f9dd5e413b5432ae01 | vaultflow_frontend/src/shared/validation/schemas.ts | UNREVIEWED | X | — |
| B-9a295b0823e5a7ddd70bf1b1dda8d3f36b4c66d2 | vaultflow_frontend/src/types/index.ts | UNREVIEWED | X | — |
| B-106f884ea4eb29f6a00c437d61c5cb1679c3a210 | vaultflow_frontend/src/vite-env.d.ts | UNREVIEWED | X | — |
| B-432ca52fe2e5cec43b25aca89d3cf55008938217 | vaultflow_backend/app/Services/FinancialPlanning/Arbitrage/BondCashFlowBuilder.php | UNREVIEWED | STRAT | — |
| B-12a2f76f4f7f3ff4b36299a7078b139babbe99f4 | vaultflow_backend/app/Services/FinancialPlanning/Arbitrage/CostAndTaxEngine.php | UNREVIEWED | FISC | — |
| B-2676a096a30344e743c7eb4ca3c0205fbe2befbb | vaultflow_backend/app/Services/FinancialPlanning/Arbitrage/DatedArbitrageComparator.php | UNREVIEWED | STRAT | — |
| B-a2599e93373580f4abeec500814a304675556d10 | vaultflow_backend/app/Services/FinancialPlanning/Arbitrage/DiscountedCashFlow.php | UNREVIEWED | STRAT | — |
| B-9c2c4a94d27d63e5b5454037405bc05a7ac4169b | vaultflow_backend/app/Services/FinancialPlanning/Arbitrage/LoanCashFlowBuilder.php | UNREVIEWED | STRAT | — |
| B-9420838e41efa64b5ceb13caeffcb0b104beac4f | vaultflow_backend/app/Services/FinancialPlanning/Arbitrage/StressTestEngine.php | UNREVIEWED | STRAT | — |
| B-72d805b602eaa5f8c1e8a580b1c7b80d8fcd0098 | vaultflow_backend/app/Services/FinancialPlanning/BondOpportunityScreenService.php | UNREVIEWED | STRAT | — |
| B-074398ba6a44c74aa83a0fd3d1f1b154b75cda21 | vaultflow_backend/app/Services/FinancialPlanning/DebtCarryCoverageService.php | UNREVIEWED | REC | — |
| B-9e1eac65e49129d5a7d7766655f1833bf0869914 | vaultflow_backend/app/Services/FinancialPlanning/FinancialScenarioService.php | UNREVIEWED | PROJ | — |
| B-05f1ecd6dfb99af264f4f505501ca6284ada05d8 | vaultflow_backend/app/Services/FinancialPlanning/MarketData/MortgageOfferNormalizer.php | UNREVIEWED | MARK | — |
| B-f487270abbc902e73c4eb52b496c4328f361a36c | vaultflow_backend/app/Services/FinancialPlanning/MarketData/OpportunityMonitor.php | PARTIALLY_REVIEWED | STRAT | PL-02 |
| B-1d1ec8366c9d76efeb864d2f657ffb824662d1c8 | vaultflow_backend/app/Services/FinancialPlanning/MarketData/OpportunityQualificationService.php | UNREVIEWED | STRAT | — |
| B-e65bd33f2780a0adc828c6ffd67dc6404ea5b947 | vaultflow_backend/app/Services/FinancialPlanning/PortfolioSnapshotService.php | PARTIALLY_REVIEWED | MARK | DOC-08/LMF-15 |
| B-20c05d69ffbc70e19a5bf59b89d7b81a1a411c48 | vaultflow_backend/app/Services/FinancialPlanning/StatementReconciliationService.php | PARTIALLY_REVIEWED | REC | BR-05/LMF-07 |
| B-e4da5532fecdea9b365f989eace51be9c4f18f59 | vaultflow_backend/app/Services/FinancialPlanning/Strategies/FinancialStrategy.php | UNREVIEWED | STRAT | — |
| B-daa97365896d0839c1a207739cfed7e0b87ede09 | vaultflow_backend/app/Services/FinancialPlanning/Strategies/FinancingInvestmentArbitrageStrategy.php | UNREVIEWED | STRAT | — |
| B-7982f65b08ce7dcb6685ab6b295dd6b0e4b314e1 | vaultflow_backend/app/Services/FinancialPlanning/Strategies/StrategyRegistry.php | UNREVIEWED | STRAT | — |
| B-b7babe8c26da9ca1cab5624ce8889b5d5f82847c | vaultflow_backend/app/Services/FinancialPlanning/WealthProjectionService.php | PARTIALLY_REVIEWED | PROJ | LMF-16 |
| B-fb4b1d8065addb5ba37864e852ca3c13aec224b3 | vaultflow_backend/app/Services/Payslips/PayslipExtractionService.php | UNREVIEWED | DOC | — |
| B-7fd0547ad4b83f231dda06d32aed3fbb45ad5144 | vaultflow_backend/app/Services/Payslips/PdfTextExtractionService.php | UNREVIEWED | DOC | — |
| B-f7020069156dcb6626e736e0e2c50a83090bbb58 | vaultflow_backend/app/Trading/Application/Backtesting/DailyBarBacktester.php | UNREVIEWED | STRAT | — |
| B-ddb048c960f9f81d190acfa75e33c5ea568e7392 | vaultflow_backend/app/Trading/Domain/Risk/DecisionDisciplineGate.php | PARTIALLY_REVIEWED | STRAT | PL-02 |
| B-2a149f5acf6f9f6024388268a86da9d321b5b159 | vaultflow_backend/app/Trading/Domain/Risk/RiskGate.php | UNREVIEWED | STRAT | — |
| B-6dcde2fe9990e09f0cc3a70dbae4d73d6375aa4c | vaultflow_backend/app/Trading/Domain/Strategies/MovingAverageTrendStrategy.php | UNREVIEWED | STRAT | — |
| B-7f777bc51c33a238b015212efa9d5cbd4a45b240 | vaultflow_backend/tests/Unit/BondOpportunityScreenServiceTest.php | UNREVIEWED | STRAT | — |
| B-c7701a272a5fd16478f9b4ea8487e7dda6ed6a11 | vaultflow_backend/tests/Unit/DatedArbitrageComparatorTest.php | UNREVIEWED | STRAT | — |
| B-a6e9113df0946f3df0e3fb6f62336c014c0f8f00 | vaultflow_backend/tests/Unit/DebtCarryCoverageServiceTest.php | UNREVIEWED | REC | — |
| B-605fb8e3790a3b55954c3f81d8c512829330d337 | vaultflow_backend/tests/Unit/DecisionDisciplineGateTest.php | UNREVIEWED | X | — |
| B-7d7f5458baa88a24699daa88cf0d8a742c5d3644 | vaultflow_backend/tests/Unit/FinancialArbitrageEnginesTest.php | UNREVIEWED | STRAT | — |
| B-3fd08564d3d7d92469f4693a49083e9027723164 | vaultflow_backend/tests/Unit/FinancialScenarioServiceTest.php | UNREVIEWED | PROJ | — |
| B-23304d87c9adb607bf4bcd9ccbd3e0c1bde5b803 | vaultflow_backend/tests/Unit/FinancingInvestmentArbitrageStrategyTest.php | UNREVIEWED | STRAT | — |
| B-23f02c4c3a0c824dc2d6f69fe56b4d7a796111a3 | vaultflow_backend/tests/Unit/OpportunityQualificationServiceTest.php | UNREVIEWED | STRAT | — |
| B-77da4e9700a2d98a10cbe5e6e3865645b4986a77 | vaultflow_backend/tests/Unit/PortfolioSnapshotServiceTest.php | UNREVIEWED | MARK | — |
| B-fba0f57c53aefd5035c48ddd2cb5c0dd2c1dfb56 | vaultflow_backend/tests/Unit/StatementReconciliationServiceTest.php | PARTIALLY_REVIEWED | REC | BR-05/LMF-07 |
| B-804db5d5daf6cb22acdb791da7aa2bed18da2c1e | vaultflow_backend/tests/Unit/TradingFoundationTest.php | UNREVIEWED | STRAT | — |
| B-3b22407c1cf253e92f715a0ac0c8a9e41598ba4e | vaultflow_backend/tests/Unit/WealthProjectionServiceTest.php | UNREVIEWED | PROJ | — |
| B-23e5f96dfd04a82cc26e2338aa6fb4410f5b5f0f | vaultflow_frontend/src/features/strategy/presentation/components/ArbitrageAnalysisPanel.tsx | UNREVIEWED | STRAT | — |
| B-1aa282c48fa4db2a23f5e1d071c1287a7e49523b | vaultflow_backend/app/Http/Controllers/Api/V1/AssetController.php | UNREVIEWED | MARK | — |
| B-b1ccf9489e8aaf56461d7873f5e181467638ea0c | vaultflow_backend/app/Http/Controllers/Api/V1/PayslipController.php | UNREVIEWED | DOC | — |
| B-9ac86e4bf8cd7c35cb637e014deaabe522700e36 | vaultflow_backend/app/Http/Requests/Payslips/StorePayslipRequest.php | UNREVIEWED | DOC | — |
| B-23ad2237665ed8a298ea8bea69e3a7849f0f809f | vaultflow_backend/app/Providers/RepositoryServiceProvider.php | UNREVIEWED | X | — |
| B-97f3b8f97f780b730ec31c0f68d7a0d4f789a6cf | vaultflow_backend/app/Repositories/TransactionRepository.php | UNREVIEWED | LED | — |
| B-920f48d753a5ce2e5d9d93580cf15aed2e677dbc | vaultflow_backend/app/Services/Asset/AssetCryptoPriceService.php | UNREVIEWED | MARK | — |
| B-e3a16f27d3c39ad2600aadc74ac43fcfa1181bb5 | vaultflow_backend/app/Services/AssetService.php | UNREVIEWED | MARK | — |
| B-17ce51d0dcd6eef200282d1f9cc80e7cbe2f2880 | vaultflow_backend/app/Services/Export/ExportDossierService.php | UNREVIEWED | REPORT | — |
| B-e50b954c23614e5236c1808145a1948f032e314b | vaultflow_backend/app/Services/Payslips/PayslipExtractionService.php | UNREVIEWED | DOC | — |
| B-70c17dced3515c6c056afe739d213a76a2289cf6 | vaultflow_backend/app/Services/TransactionService.php | UNREVIEWED | LED | — |
| B-860bf75cd807096a6537004ba2294e7daefee40e | vaultflow_backend/app/Services/Transactions/TransactionTransferMatchingService.php | UNREVIEWED | REC | — |
| B-7ff326fc9197177d7ea3b22d1c7bef90e97d6b9d | vaultflow_backend/routes/api/v1/assets.php | UNREVIEWED | MARK | — |
| B-bd548580c33931e09fc5c5a2789b6f9edbabf6b3 | vaultflow_backend/routes/api/v1/payslips.php | UNREVIEWED | DOC | — |
| B-2ccb8223c94f49827a5608e1861e887a424ec833 | vaultflow_frontend/src/features/assets/presentation/components/AssetCreateModal.tsx | UNREVIEWED | MARK | — |
| B-e01611c42e9957b11fab7820f526e1019e7c7b57 | vaultflow_frontend/src/features/assets/presentation/components/AssetEditModal.tsx | UNREVIEWED | MARK | — |
| B-6ab14d4931abe6c588dc544f94b1be97b5c6bd55 | vaultflow_frontend/src/services/cryptoPriceService.ts | UNREVIEWED | MARK | — |
| B-7405ef25621abfc4ab7a4beeae3ef0e72e1f0c99 | vaultflow_next/src/app/(auth)/2fa/page.tsx | UNREVIEWED | AUTH | — |
| B-ddc7c4efbc645b72e4c267dec2b4feee9d81f41c | vaultflow_next/src/app/(auth)/forgot-password/page.tsx | UNREVIEWED | AUTH | — |
| B-b26d16193a9fe1762a5c8dcde8a4493ff159878f | vaultflow_next/src/app/(auth)/login/page.tsx | UNREVIEWED | AUTH | — |
| B-e09aaf7ab7a32ae89e0392b200454d6150120d12 | vaultflow_next/src/app/(auth)/register/page.tsx | UNREVIEWED | AUTH | — |
| B-8d140f12bcbae16975b5ac3db328f2ca45ae15cf | vaultflow_next/src/app/(landing)/about/page.tsx | UNREVIEWED | X | — |
| B-849386739f7ac2a66c2d4d32ae294a77f0f77556 | vaultflow_next/src/app/(landing)/contact/page.tsx | UNREVIEWED | X | — |
| B-a995b7523987d4530e01f5acf2250cc76ee4316b | vaultflow_next/src/app/(landing)/cookies/page.tsx | UNREVIEWED | X | — |
| B-735166684d7d846b19c54398501634e612046715 | vaultflow_next/src/app/(landing)/faq/page.tsx | UNREVIEWED | X | — |
| B-d7ed8acb958ac4c543e59f7d6b1e53fc72c7b3ab | vaultflow_next/src/app/(landing)/features/page.tsx | UNREVIEWED | X | — |
| B-34f70dcdb33ffcf6cc38575c35063ec13a2f7579 | vaultflow_next/src/app/(landing)/layout.tsx | UNREVIEWED | X | — |
| B-abbfc459ed2ae0eb72dc43fed0e74a15c0fb326f | vaultflow_next/src/app/(landing)/not-found/page.tsx | UNREVIEWED | X | — |
| B-642e53c9699f949ea125a5c32a5382e33310c7aa | vaultflow_next/src/app/(landing)/page.tsx | UNREVIEWED | X | — |
| B-e8e0efeeed39138f395e98b8cca3cf4f1f1a0e27 | vaultflow_next/src/app/(landing)/pricing/page.tsx | UNREVIEWED | X | — |
| B-ec0efa57fdaade7538855d03442cb2c658130657 | vaultflow_next/src/app/(landing)/privacy/page.tsx | UNREVIEWED | X | — |
| B-d1d0416d60bfcc2865a5fb8e5079663517c0b14b | vaultflow_next/src/app/(landing)/terms/page.tsx | UNREVIEWED | X | — |
| B-9099a8231317516443ed5d49de2a5391db8a2034 | vaultflow_next/src/app/app/AppShell.tsx | UNREVIEWED | X | — |
| B-8da6d51ca010c8d5fe4cf5e8fdcbad7659d7775a | vaultflow_next/src/app/app/analytics/page.tsx | UNREVIEWED | PROJ | — |
| B-acefb544d6e0cf425c921ad0c25199b097d55fa3 | vaultflow_next/src/app/app/assets/page.tsx | UNREVIEWED | MARK | — |
| B-0871b2a2fc472accac07009aeea171fd4f2979fd | vaultflow_next/src/app/app/budget/page.tsx | UNREVIEWED | BUD | — |
| B-194ac23768f667e7ba980e93cec3f57347233cab | vaultflow_next/src/app/app/debt/page.tsx | UNREVIEWED | DEBT | — |
| B-a6384ba412d54ca5c26ab27227a480fb7ae65a2f | vaultflow_next/src/app/app/funds/goals/[goalId]/page.tsx | UNREVIEWED | PROJ | — |
| B-e8f77a58a52bbf0633eb4a76e942853e937fa9f4 | vaultflow_next/src/app/app/funds/page.tsx | UNREVIEWED | BUD | — |
| B-a10c9abe5d83c61e7acee242d95f94a6fcf02555 | vaultflow_next/src/app/app/garage/page.tsx | UNREVIEWED | BUD | — |
| B-5f9947b4ad5e2aea0274ce30cf50caa0aeff00eb | vaultflow_next/src/app/app/income/page.tsx | UNREVIEWED | INC | — |
| B-e868c7b520ad7977c14bc22af3496d05cd73fb07 | vaultflow_next/src/app/app/layout.tsx | UNREVIEWED | X | — |
| B-2bb17bcc1e8b96f64b12fd0e1a6ad9cc432cba63 | vaultflow_next/src/app/app/page.tsx | UNREVIEWED | X | — |
| B-98006d0e33539e32da05475ebd3aac365c09206f | vaultflow_next/src/app/app/payslips/page.tsx | UNREVIEWED | DOC | — |
| B-1a584356a8eb638e95ae2e74879022b772ea7a64 | vaultflow_next/src/app/app/strategy/page.tsx | UNREVIEWED | STRAT | — |
| B-e3ddb1c38e366cd53a035d074f217abf2a58a10e | vaultflow_next/src/app/app/tax/page.tsx | UNREVIEWED | FISC | — |
| B-b0874829aaa721070194ea26849496e27be3773a | vaultflow_next/src/app/app/transactions/page.tsx | UNREVIEWED | LED | — |
| B-0f722b1c78f6a91be40bf41cd1ade97330f7dadf | vaultflow_next/src/app/layout.tsx | UNREVIEWED | X | — |
| B-3950d17cdbf980f9a541597048685c241f30af78 | vaultflow_next/src/app/not-found.tsx | UNREVIEWED | X | — |
| B-5117b9799775ea108363cf50d5a46102c2bfb841 | vaultflow_next/src/app/providers.tsx | UNREVIEWED | X | — |
| B-d61fe742c8ab54a5faa681e25254ec7f6468993f | vaultflow_next/src/components/ConflictResolverModal.tsx | UNREVIEWED | X | — |
| B-6bcf7f6af5dd7cde9d8f1dd0991150f5d8ecf501 | vaultflow_next/src/components/LanguageToggle.tsx | UNREVIEWED | X | — |
| B-99c4f53753b8c3c04a3f6fd1b76e6782dee42b1e | vaultflow_next/src/components/Layout.tsx | UNREVIEWED | X | — |
| B-9e9d4eb2ffe2a1c395569901fbfb223e4c399d4a | vaultflow_next/src/components/NotificationCenter.tsx | UNREVIEWED | ALERT | — |
| B-d44745061c212a3bd371e9510dcd7f3607b1faa9 | vaultflow_next/src/components/NotificationToast.tsx | UNREVIEWED | ALERT | — |
| B-fc243d882ce592b0c68ab1207bd89b6686b6b543 | vaultflow_next/src/components/PrivacyToggle.tsx | UNREVIEWED | X | — |
| B-d66a05be60ef3a653ddda0d27a4a60bd23e47565 | vaultflow_next/src/components/StrategyWidget.tsx | UNREVIEWED | STRAT | — |
| B-5d5c9baf2c0b73dce0d52324e286c4db96648233 | vaultflow_next/src/components/ThemeToggle.tsx | UNREVIEWED | X | — |
| B-b99117e013b602720a3c9c2e7e3962a3bcc174a7 | vaultflow_next/src/components/charts/ExpensesPieChart.tsx | UNREVIEWED | X | — |
| B-e4fb9189dba095686e7995bb8eaea381a309579b | vaultflow_next/src/components/charts/TrendLineChart.tsx | UNREVIEWED | X | — |
| B-feb46d4d65475611d03809633a1c215c53a273d8 | vaultflow_next/src/components/icons/BrandIcons.tsx | UNREVIEWED | X | — |
| B-06be0f4ebf085344226524e584d23dfcad25f9ba | vaultflow_next/src/components/modals/CloudConnectModal.tsx | UNREVIEWED | X | — |
| B-fb034c4e2060f27b77d41f66066c071bedbb82e6 | vaultflow_next/src/components/modals/PasswordModal.tsx | UNREVIEWED | X | — |
| B-2efd939a8895c76b98c3b037c713c1c9b807cd53 | vaultflow_next/src/components/modals/configuration/StepAssets.tsx | UNREVIEWED | MARK | — |
| B-9ec443aed0e34d8387965cf50256ae8be2312e53 | vaultflow_next/src/components/modals/configuration/StepBudget.tsx | UNREVIEWED | BUD | — |
| B-a70ee2bc5c8661e547c976de6c1d016bc4bd9658 | vaultflow_next/src/components/modals/configuration/StepCloud.tsx | UNREVIEWED | X | — |
| B-fdc7204ee640bb2912c513e4b42796115a2a6839 | vaultflow_next/src/components/modals/configuration/StepFunds.tsx | UNREVIEWED | BUD | — |
| B-cdb75a678643a5e7e6ee289cbc0887f3eebe5b10 | vaultflow_next/src/components/modals/configuration/StepGarage.tsx | UNREVIEWED | BUD | — |
| B-4c3256cde6c6d4bd4afa1825ce5ef76c8cf7ce48 | vaultflow_next/src/components/modals/configuration/StepIncome.tsx | UNREVIEWED | INC | — |
| B-521ddb66059d1492983d2d5b08e4659f17fb6406 | vaultflow_next/src/components/modals/configuration/StepRegion.tsx | UNREVIEWED | X | — |
| B-c8066de0cb17b58e582a56718d6756e468d7ca86 | vaultflow_next/src/components/modals/configuration/index.tsx | UNREVIEWED | X | — |
| B-75deb6fd1647c436ebe854ef3b98720641f7b324 | vaultflow_next/src/components/modules/dashboard/DashboardGrid.tsx | UNREVIEWED | X | — |
| B-398ac3b8eff61d0d6dd11df66eaf6478fb2ec41f | vaultflow_next/src/components/modules/dashboard/StatCard.tsx | UNREVIEWED | X | — |
| B-05e28e17d958acdda832a86ea2cf7a35003281ca | vaultflow_next/src/components/modules/dashboard/WidgetCard.tsx | UNREVIEWED | X | — |
| B-dac0b208845cf4a0a376a334c2f2a389e570558a | vaultflow_next/src/components/modules/strategy/StrategyChecklist.tsx | UNREVIEWED | STRAT | — |
| B-a041745e843c8df9802adbae3213854b0356c530 | vaultflow_next/src/context/FinanceContext.tsx | PARTIALLY_REVIEWED | LED | BR-02 |
| B-f88eab5d56a41bd155c0d01741c3873d97a69136 | vaultflow_next/src/context/NotificationContext.tsx | PARTIALLY_REVIEWED | ALERT | LMF-17 MOB-10 |
| B-ef16e2ad9361302bc988280c71e7419ce2a7aecf | vaultflow_next/src/context/SyncContext.tsx | PARTIALLY_REVIEWED | SYNC | BR-20 PL-01 |
| B-8670eb30ed0ea01cccfae9552eec3a7a05fd577b | vaultflow_next/src/core/i18n/I18nProvider.tsx | UNREVIEWED | X | — |
| B-e05ae8a06db2b374a543470389ea1d459409ad9f | vaultflow_next/src/core/i18n/i18n.ts | UNREVIEWED | X | — |
| B-24d9bc7217da45a741605193e7f54bfbfc036f8c | vaultflow_next/src/core/i18n/languages.ts | UNREVIEWED | X | — |
| B-f94cee4e646d9e2bf712102cf5357ece45b6e10b | vaultflow_next/src/core/i18n/server.ts | UNREVIEWED | X | — |
| B-3397905873230a0d520b576087c3c835f55eef4e | vaultflow_next/src/core/realtime/useRealtimeUpdates.ts | UNREVIEWED | X | — |
| B-17ef236fb223f681df9e749ad50fb1f9dcd47d38 | vaultflow_next/src/core/routes/types.ts | UNREVIEWED | X | — |
| B-90b45cb22ffcff0e72fee683ade36764d4f1925b | vaultflow_next/src/core/routing/index.tsx | UNREVIEWED | X | — |
| B-3f9296ea19ca29fa22ce7f96c6cdee6e0746baa2 | vaultflow_next/src/core/ui/AppFooter.tsx | UNREVIEWED | X | — |
| B-3c44a2517715601fcf8034e630edb8379fbdf806 | vaultflow_next/src/core/ui/Breadcrumb.tsx | UNREVIEWED | X | — |
| B-59453cc76bdefebd95d0a66bd0a7d1923dc6d5ed | vaultflow_next/src/core/ui/Button.tsx | UNREVIEWED | X | — |
| B-6ca17eb4f6524045b990714d7f997086ff017def | vaultflow_next/src/core/ui/Card.tsx | UNREVIEWED | X | — |
| B-3dbcf1badeda531e4435e9d512f5ea40d5c0fa9f | vaultflow_next/src/core/ui/Checkbox.tsx | UNREVIEWED | X | — |
| B-a46ced286d8845ffa75f377bed3c432d3e8ccadf | vaultflow_next/src/core/ui/ConfigurationCard.tsx | UNREVIEWED | X | — |
| B-321581164b6676c0261807cdcd5df13038560817 | vaultflow_next/src/core/ui/ContextMenu.tsx | UNREVIEWED | X | — |
| B-0f30501db08f9c514db0730d55045dff29bbe109 | vaultflow_next/src/core/ui/CurrencySelector.tsx | UNREVIEWED | X | — |
| B-476004bb04ac23e3cddb462c0128e8ef7d388b2a | vaultflow_next/src/core/ui/DatePicker.tsx | UNREVIEWED | X | — |
| B-24cf30ab9777172277ad936b2380c96d5c946745 | vaultflow_next/src/core/ui/Dropdown.tsx | UNREVIEWED | X | — |
| B-a867c88b0cb69c2f45764e584a3f91ebc780f4ee | vaultflow_next/src/core/ui/EmptyState.tsx | UNREVIEWED | X | — |
| B-96a24076c090bac8d2203241fc829d82c651cb79 | vaultflow_next/src/core/ui/FeatureHeader.tsx | UNREVIEWED | X | — |
| B-2153db142f1dfa7525fb56bd5c7d11ba1b1d0dd3 | vaultflow_next/src/core/ui/FinanceCard.tsx | UNREVIEWED | X | — |
| B-fd613b949dbae5cea3b60fe20f655f8efdb7f998 | vaultflow_next/src/core/ui/GroupedDropdown.tsx | UNREVIEWED | X | — |
| B-e22d6cb7d89eb64b13099a3e84b8ca078c819f4c | vaultflow_next/src/core/ui/InfoBox.tsx | UNREVIEWED | X | — |
| B-9057b7cb142170790820666a7a795c3c68a72097 | vaultflow_next/src/core/ui/Input.tsx | UNREVIEWED | X | — |
| B-35f4e1356df6d566d2197d2c4cc20f7585dfa03d | vaultflow_next/src/core/ui/InputCurrency.tsx | UNREVIEWED | X | — |
| B-09bb0a3c1e86aa98ed3ab8e3d9fa44868b513ffd | vaultflow_next/src/core/ui/ModalFooter.tsx | UNREVIEWED | X | — |
| B-b35f70c04f3b4e780d04af241592d12e7b0b74e9 | vaultflow_next/src/core/ui/ModalLayout.tsx | UNREVIEWED | X | — |
| B-2b4c4bb00f417d3d21e8f10c7bfe714736da721a | vaultflow_next/src/core/ui/OffCanvas.tsx | UNREVIEWED | X | — |
| B-2a504f90431b5f5b911b54087553f9d21b472d10 | vaultflow_next/src/core/ui/ProgressBar.tsx | UNREVIEWED | X | — |
| B-3c1502d532d7a1e12acbf0628110ffa3afee6022 | vaultflow_next/src/core/ui/Select.tsx | UNREVIEWED | X | — |
| B-dacefd14be828093aeedec6354c4ee181e5cfce6 | vaultflow_next/src/core/ui/SelectFrequency.tsx | UNREVIEWED | X | — |
| B-4e57e09bbbb0b5eea76fd397722f6186db0f0cdc | vaultflow_next/src/core/ui/SelectGrouped.tsx | UNREVIEWED | X | — |
| B-f893b4733d53f714502e7ca102f8303f77485b90 | vaultflow_next/src/core/ui/Stepper.tsx | UNREVIEWED | X | — |
| B-cb58ea0395db49c8c00009d3f64630d0b266946d | vaultflow_next/src/core/ui/TimePicker.tsx | UNREVIEWED | X | — |
| B-78817d121368cc901c9cb107f7fd124f750312d6 | vaultflow_next/src/core/ui/Toggle.tsx | UNREVIEWED | X | — |
| B-0646ccfd4a63b72da7fa232970842682e74ff6d2 | vaultflow_next/src/features/analytics/application/useAnalytics.ts | PARTIALLY_REVIEWED | PROJ | BR-11 |
| B-f0c4bd1f118637a88c2a16348b5b45581c21c0ab | vaultflow_next/src/features/analytics/application/useProjections.ts | PARTIALLY_REVIEWED | PROJ | BR-12 |
| B-390bdbd9b000656b8b7edbc446622e4de200716b | vaultflow_next/src/features/analytics/presentation/components/AnalyticsWidget.tsx | UNREVIEWED | PROJ | — |
| B-0d835ea043f089e6acf397879033aad2d2dd65a2 | vaultflow_next/src/features/analytics/presentation/components/ExportAnalytics.tsx | UNREVIEWED | REPORT | — |
| B-dbbe01e664761f14e4188e1654842d483099fbec | vaultflow_next/src/features/analytics/presentation/components/NetWorthChart.tsx | UNREVIEWED | PROJ | — |
| B-b5b10cf670e2ad643a2feeb19892f13f6e9ad5b5 | vaultflow_next/src/features/analytics/presentation/components/ProjectionsChart.tsx | UNREVIEWED | PROJ | — |
| B-bab1273cded6ec71c89f51ebca1fbf008deef870 | vaultflow_next/src/features/analytics/presentation/components/SpendingPieChart.tsx | UNREVIEWED | PROJ | — |
| B-0626ee35e85fcbcee042fc0db2b69995f60dd667 | vaultflow_next/src/features/analytics/presentation/pages/AnalyticsPage.tsx | UNREVIEWED | PROJ | — |
| B-c05fbf862cd5a2fea89a8b3f1f3a6fa00063ddff | vaultflow_next/src/features/analytics/routes.tsx | UNREVIEWED | PROJ | — |
| B-e782e5fa9adb0b94fd18bb442c86ac4aa75c52d5 | vaultflow_next/src/features/assets/application/useAssets.ts | PARTIALLY_REVIEWED | MARK | BR-01 BR-09 |
| B-4994ce326003f881e88d74b5167b69ca1c31e2c2 | vaultflow_next/src/features/assets/application/useCryptoPrices.ts | PARTIALLY_REVIEWED | MARK | BR-09 LMF-14 |
| B-abbe63383c1a468dbb2a0302cfdf329baa393cd9 | vaultflow_next/src/features/assets/presentation/components/AssetCard.tsx | UNREVIEWED | MARK | — |
| B-ad2b4713ade9b90a4e7eedfb943f337552d9a8d9 | vaultflow_next/src/features/assets/presentation/components/AssetCreateModal.tsx | UNREVIEWED | MARK | — |
| B-12ec29588a3fcdffbb22e1efa197972dab29f2fb | vaultflow_next/src/features/assets/presentation/components/AssetEditModal.tsx | UNREVIEWED | MARK | — |
| B-e8fcce84fbc96d69e9ddafb5ebbc2996ef465931 | vaultflow_next/src/features/assets/presentation/components/AssetTransactionModal.tsx | PARTIALLY_REVIEWED | MARK | BR-01/09 |
| B-d0cc8a4edac92a3e4e58bada556008f167ee4662 | vaultflow_next/src/features/assets/presentation/components/AssetsList.tsx | UNREVIEWED | MARK | — |
| B-8ba669e33ee0a5aa960f62b476811f17376dd912 | vaultflow_next/src/features/assets/presentation/components/AssetsWidget.tsx | UNREVIEWED | MARK | — |
| B-0068e301a0632756d0ecc5417fe1ffbabdc134d7 | vaultflow_next/src/features/assets/presentation/pages/AssetsPage.tsx | UNREVIEWED | MARK | — |
| B-011623a71e2573f9e1840ed40bf80c0bca43d3ee | vaultflow_next/src/features/assets/routes.tsx | UNREVIEWED | MARK | — |
| B-52ce02b743eab3e24efc24c950926f744e022cf3 | vaultflow_next/src/features/auth/application/useAuth.ts | PARTIALLY_REVIEWED | AUTH | MOB-01 MOB-02 MOB-04 MOB-05 |
| B-d1dff7873d09af5ed34eea3398ce43e449abc79f | vaultflow_next/src/features/auth/presentation/components/AuthLayout.tsx | UNREVIEWED | AUTH | — |
| B-f7489e26f4c51b80bd4f09c67cb4f2c36bbda630 | vaultflow_next/src/features/auth/presentation/pages/ForgotPasswordPage.tsx | UNREVIEWED | AUTH | — |
| B-9d8ad72fe900e63ed8bfb301f44c9269eeaa29ec | vaultflow_next/src/features/auth/presentation/pages/LoginPage.tsx | UNREVIEWED | AUTH | — |
| B-bd4773b1d91e8db20c677a894f6b5640762342a5 | vaultflow_next/src/features/auth/presentation/pages/RegisterPage.tsx | UNREVIEWED | AUTH | — |
| B-4f06e673a8b6b28712380c36e680e9b6fab01574 | vaultflow_next/src/features/auth/presentation/pages/TwoFactorPage.tsx | UNREVIEWED | AUTH | — |
| B-042ed9e45fe51bafef315f3a614b33ea3c606aff | vaultflow_next/src/features/auth/routes.tsx | UNREVIEWED | AUTH | — |
| B-b8497269a5eafc047d5310808426ac157d4575ca | vaultflow_next/src/features/budget/application/useBudget.ts | PARTIALLY_REVIEWED | BUD | BR-06 BR-10 LMF-10 |
| B-4726f4473b442130f3a90a7a19e9ede74041f3cc | vaultflow_next/src/features/budget/presentation/components/BudgetConfigModal.tsx | UNREVIEWED | BUD | — |
| B-9fbba1ad0e223f1f8bbd4fc0dc58e22f69735c04 | vaultflow_next/src/features/budget/presentation/components/BudgetDashboard.tsx | UNREVIEWED | BUD | — |
| B-53f3871991de9c508f2e8bfdfa9b3fdc78d85c75 | vaultflow_next/src/features/budget/presentation/components/BudgetWidget.tsx | UNREVIEWED | BUD | — |
| B-0b51b25dd965d3640589287b707c509e8a7d9f19 | vaultflow_next/src/features/budget/presentation/components/ExpenseModal.tsx | UNREVIEWED | BUD | — |
| B-d420973df833a0a74c318b3c9afad273915d0538 | vaultflow_next/src/features/budget/presentation/components/FixedCostsCard.tsx | UNREVIEWED | BUD | — |
| B-9bdfe07cd1ca6fd545834a2a409c06e5c440b4dd | vaultflow_next/src/features/budget/presentation/components/VariableCostsCard.tsx | UNREVIEWED | BUD | — |
| B-0ea60d14f0f178f269be89218c6335a46f1d6e83 | vaultflow_next/src/features/budget/presentation/pages/BudgetPage.tsx | UNREVIEWED | BUD | — |
| B-333df68006ddff4f6364bb62fb3e0578bd2703c5 | vaultflow_next/src/features/budget/presentation/utils/brandIcons.tsx | UNREVIEWED | BUD | — |
| B-ef033de66c0608b357900633b523466bc06eab6b | vaultflow_next/src/features/budget/routes.tsx | UNREVIEWED | BUD | — |
| B-79ca8b9f20086304c6d1529023eb673f1edd92ee | vaultflow_next/src/features/dashboard/presentation/pages/DashboardPage.tsx | UNREVIEWED | X | — |
| B-ed8dbf73a8045be6c68790dc09d382d0cd883ad3 | vaultflow_next/src/features/dashboard/routes.tsx | UNREVIEWED | X | — |
| B-c5c60f48281e80b2b679465c19b7510d78ddfbb7 | vaultflow_next/src/features/debt/application/useDebt.ts | PARTIALLY_REVIEWED | DEBT | BR-10 |
| B-7a1691ace6079d05de59e276f0cdbb9a49adcb77 | vaultflow_next/src/features/debt/presentation/components/DebtWidget.tsx | UNREVIEWED | DEBT | — |
| B-afa992ba7e2f88957f66447491cc88bdc0ef45b3 | vaultflow_next/src/features/debt/presentation/pages/DebtPage.tsx | UNREVIEWED | DEBT | — |
| B-4c1a323b4e2c29eac8ab223940962560ca605270 | vaultflow_next/src/features/debt/routes.tsx | UNREVIEWED | DEBT | — |
| B-ab9d8c8210d2ad529a0b4a3ddd9dd28745d7d980 | vaultflow_next/src/features/funds/application/useGoals.ts | PARTIALLY_REVIEWED | PROJ | BR-18 |
| B-fe7d79ce78e92487ce6cfda69040f5fc151141b7 | vaultflow_next/src/features/funds/presentation/components/FundBentoCard.tsx | UNREVIEWED | BUD | — |
| B-acbcfc15abbb851021eaac17342beaaaa662a60b | vaultflow_next/src/features/funds/presentation/components/FundCard.tsx | UNREVIEWED | BUD | — |
| B-1a7ee01516673cc14965b1fa201ae834e9ef26e5 | vaultflow_next/src/features/funds/presentation/components/FundsList.tsx | UNREVIEWED | BUD | — |
| B-184684763efeae3445a33958ada6b458ee4003d4 | vaultflow_next/src/features/funds/presentation/components/FundsWidget.tsx | UNREVIEWED | BUD | — |
| B-50721cfbc0dfe66f7f8aa34a06c276ba0c1665d7 | vaultflow_next/src/features/funds/presentation/components/goals/GoalCard.tsx | UNREVIEWED | PROJ | — |
| B-3dc1fcf50632e13e8c1ba4da25d9af963137fe37 | vaultflow_next/src/features/funds/presentation/components/goals/GoalsSection.tsx | UNREVIEWED | PROJ | — |
| B-4d36a9160b52802e4807a7d9e81d0a83bf91b1d4 | vaultflow_next/src/features/funds/presentation/components/goals/ScenarioCard.tsx | UNREVIEWED | PROJ | — |
| B-165cf7bedcb6a3851f6c8ec61ff933102cbe6df8 | vaultflow_next/src/features/funds/presentation/components/goals/ScenarioComparisonChart.tsx | UNREVIEWED | PROJ | — |
| B-68936b2b0379511b8c96b64dc8f53ef585983e5a | vaultflow_next/src/features/funds/presentation/components/goals/ScenarioComparisonTable.tsx | UNREVIEWED | PROJ | — |
| B-fb02c8934f479f737fb8de7f2cbf38068a231bda | vaultflow_next/src/features/funds/presentation/pages/FundsPage.tsx | UNREVIEWED | BUD | — |
| B-6d48adbfa65acbc1e1cc2ecea7f594b039d50186 | vaultflow_next/src/features/funds/presentation/pages/GoalDetailPage.tsx | UNREVIEWED | PROJ | — |
| B-0130101f88bc8bc89f56a6e9e1b1563a38559e96 | vaultflow_next/src/features/funds/routes.tsx | UNREVIEWED | BUD | — |
| B-048a1e1f7d4ed549fdc0b2fa88c08fbbf16ff8e3 | vaultflow_next/src/features/garage/application/useGarage.ts | PARTIALLY_REVIEWED | BUD | BR-08 BR-17 |
| B-5e3893da613421a0dbaef1cae4be743931ef1531 | vaultflow_next/src/features/garage/presentation/components/GarageList.tsx | UNREVIEWED | BUD | — |
| B-44e0657f970d54642b6d12316595fdc54bec3b7f | vaultflow_next/src/features/garage/presentation/components/GarageWidget.tsx | UNREVIEWED | BUD | — |
| B-e4f129989dbec6c865c90e35c9a4a4d3022847d3 | vaultflow_next/src/features/garage/presentation/components/VehicleCard.tsx | UNREVIEWED | BUD | — |
| B-037bcc71a0c033454dd2651ce990828698c31427 | vaultflow_next/src/features/garage/presentation/components/VehicleModal.tsx | UNREVIEWED | BUD | — |
| B-a480ef1874e050d0925eea06cc4a53c04569e330 | vaultflow_next/src/features/garage/presentation/pages/GaragePage.tsx | UNREVIEWED | BUD | — |
| B-7422fc26838341e37888c0d5873996ce08274af5 | vaultflow_next/src/features/garage/routes.tsx | UNREVIEWED | BUD | — |
| B-db0f2c53f85d54209667466826fa9bb855a30ae3 | vaultflow_next/src/features/income/application/useIncome.ts | PARTIALLY_REVIEWED | INC | BR-16 |
| B-0db0d64d6817dde310fd0430af199665c31b2e1b | vaultflow_next/src/features/income/presentation/components/IncomeCard.tsx | UNREVIEWED | INC | — |
| B-cd981e356a3ae7653cb2a63b9667dcb1dd12703a | vaultflow_next/src/features/income/presentation/components/IncomeList.tsx | UNREVIEWED | INC | — |
| B-3657daa6f3d03b33013968f10386445e67ffc474 | vaultflow_next/src/features/income/presentation/components/IncomeModal.tsx | UNREVIEWED | INC | — |
| B-55f3749753b1304d607fd86ba65a06a4c6a1eac2 | vaultflow_next/src/features/income/presentation/pages/Income.tsx | UNREVIEWED | INC | — |
| B-4ca15667156c0f774922ca52a266711ae26c9f7f | vaultflow_next/src/features/income/routes.tsx | UNREVIEWED | INC | — |
| B-026aae4aa73a632356aa93cbd485c7bcc0385346 | vaultflow_next/src/features/landing/presentation/layouts/LandingLayout.tsx | UNREVIEWED | X | — |
| B-1d0e68012285a54f25d98ac5782ca3e0438efb97 | vaultflow_next/src/features/landing/presentation/pages/AIFeaturesPage.tsx | UNREVIEWED | X | — |
| B-664f5c879d55f3b9c3d27477d6415ad19ee5ba5c | vaultflow_next/src/features/landing/presentation/pages/AboutPage.tsx | UNREVIEWED | X | — |
| B-dea98988c1a144ed65bb2f707609ea027aef08bb | vaultflow_next/src/features/landing/presentation/pages/ContactPage.tsx | UNREVIEWED | X | — |
| B-3f7ad27399091ca7c1d63c8590521f0d645bc006 | vaultflow_next/src/features/landing/presentation/pages/CookiePolicyPage.tsx | UNREVIEWED | AUTH | — |
| B-2c48682acbd90c8586277d70c88cdc1ad7d3c3ad | vaultflow_next/src/features/landing/presentation/pages/FaqPage.tsx | UNREVIEWED | X | — |
| B-6cf44da91ad8401bbf3c75f496b1c3e7bc121e70 | vaultflow_next/src/features/landing/presentation/pages/HomePage.tsx | UNREVIEWED | X | — |
| B-f15e202ac6c56b85957bf9474293c6ec82eaa68c | vaultflow_next/src/features/landing/presentation/pages/LandingGatePage.tsx | UNREVIEWED | X | — |
| B-213d3dcb95cdbd7a467af9a5ef9e08f3a7bce477 | vaultflow_next/src/features/landing/presentation/pages/NotFoundPage.tsx | UNREVIEWED | X | — |
| B-29bb9ab3110b23c20fb7ef0977ac06dc914eede3 | vaultflow_next/src/features/landing/presentation/pages/PricingPage.tsx | UNREVIEWED | X | — |
| B-55188f626a4e1d78fa205f264d5759a282f2cfb2 | vaultflow_next/src/features/landing/presentation/pages/PrivacyPage.tsx | UNREVIEWED | X | — |
| B-a23c8e71e11f0d92590a0ec743467afeeba40549 | vaultflow_next/src/features/landing/presentation/pages/TermsPage.tsx | UNREVIEWED | X | — |
| B-49e1eabe2cf85dd2a66dd3b3ca8a36c3860a1b15 | vaultflow_next/src/features/landing/routes.tsx | UNREVIEWED | X | — |
| B-e3b25b200d254352429863f44bb6555c185cfa9e | vaultflow_next/src/features/payslips/application/usePayslips.ts | PARTIALLY_REVIEWED | DOC | LMF-03 LMF-09 |
| B-65a1c72b1d77fa99495e3f42420c2d49310dd283 | vaultflow_next/src/features/payslips/presentation/components/AnomalyList.tsx | UNREVIEWED | DOC | — |
| B-9d543d3b40f33363f1afeb21f45b054682e67787 | vaultflow_next/src/features/payslips/presentation/components/PayslipTimelineTable.tsx | UNREVIEWED | DOC | — |
| B-1fa09803077796b77610eb2829e85d5b39ff6918 | vaultflow_next/src/features/payslips/presentation/components/PayslipUpload.tsx | UNREVIEWED | DOC | — |
| B-9b295379e79971eb1cc85104290ebb8522161ad6 | vaultflow_next/src/features/payslips/presentation/components/TargetNetWidget.tsx | UNREVIEWED | DOC | — |
| B-d3c67ab6475b4de05231b788147cb7c63886e758 | vaultflow_next/src/features/payslips/presentation/pages/PayslipsPage.tsx | UNREVIEWED | DOC | — |
| B-a4721293ac2856a17373b3928182aff723e7458f | vaultflow_next/src/features/payslips/routes.tsx | UNREVIEWED | DOC | — |
| B-f69a14c5300f117a7978f328df071bcfe24f9b06 | vaultflow_next/src/features/smart-capture/application/useSmartCapture.ts | PARTIALLY_REVIEWED | AI | MOB-07 |
| B-90299cfff653fefc27a5888bb514e1489c392de3 | vaultflow_next/src/features/smart-capture/infrastructure/api.ts | UNREVIEWED | AI | — |
| B-ed5cc69acc4e21fea283e6d75a117f3eb01d4303 | vaultflow_next/src/features/smart-capture/presentation/components/SmartCaptureInput.tsx | UNREVIEWED | AI | — |
| B-bda50280b3ccd2afbd38407a19f8c8a3078e3a43 | vaultflow_next/src/features/strategy/application/useStrategy.ts | PARTIALLY_REVIEWED | STRAT | BR-01 BR-13 |
| B-af4dc5994e530b98338b4d4a62647580d266d20e | vaultflow_next/src/features/strategy/presentation/components/StrategyAlerts.tsx | UNREVIEWED | ALERT | — |
| B-ff2f0a98d0de4b19f699c8b25d22f4b57250057a | vaultflow_next/src/features/strategy/presentation/components/StrategyCard.tsx | UNREVIEWED | STRAT | — |
| B-38eb3163d57e1c62d2b9f6561113e2c4dd88f55a | vaultflow_next/src/features/strategy/presentation/components/StrategyEditor.tsx | UNREVIEWED | STRAT | — |
| B-f76701cad5321ff5c764e3aa2825993cdff4c3da | vaultflow_next/src/features/strategy/presentation/components/StrategyWidget.tsx | UNREVIEWED | STRAT | — |
| B-f3cd843ca45aad2299effab17b81b273eb21ab47 | vaultflow_next/src/features/strategy/presentation/pages/StrategyPage.tsx | UNREVIEWED | STRAT | — |
| B-e33b1506264cff44f8e0c566e8e243efffbbfb4d | vaultflow_next/src/features/strategy/routes.tsx | UNREVIEWED | STRAT | — |
| B-4a4d41789f515c3d402bf6933b7c7f35ad408cc4 | vaultflow_next/src/features/tax/application/useTax.ts | PARTIALLY_REVIEWED | FISC | BR-15 |
| B-7014529f5e7b28f26e609768955fdcaa72f14893 | vaultflow_next/src/features/tax/presentation/components/InsightsFeed.tsx | UNREVIEWED | AI | — |
| B-efda5c0b27c1f412d33732f0395333a6763d8181 | vaultflow_next/src/features/tax/presentation/components/TaxCalendar.tsx | UNREVIEWED | FISC | — |
| B-4555183db0292c45d5ac7cf37796be7c786a8ff9 | vaultflow_next/src/features/tax/presentation/components/TaxEstimatorWidget.tsx | UNREVIEWED | FISC | — |
| B-4c9d27039b0336d22ef183b15e45d7a5d618b22a | vaultflow_next/src/features/tax/presentation/pages/TaxPage.tsx | UNREVIEWED | FISC | — |
| B-df3cc2d85e39fcbf236ec080975b1c93b667173a | vaultflow_next/src/features/tax/routes.tsx | UNREVIEWED | FISC | — |
| B-a9c83e8c77bd2f003d30bceb23cc259bbe38f087 | vaultflow_next/src/features/transactions/domain/types.ts | UNREVIEWED | LED | — |
| B-b38e0f42ff492e87135bb29f211a276a55f4bb13 | vaultflow_next/src/features/transactions/presentation/components/ImportWizard.tsx | UNREVIEWED | LED | — |
| B-bfbceffc59f9772c19f5e30093d604b579fb2ecf | vaultflow_next/src/features/transactions/presentation/components/TransactionCard.tsx | UNREVIEWED | LED | — |
| B-0896183ee0be952312caf5523f91b300d448f013 | vaultflow_next/src/features/transactions/presentation/components/TransactionList.tsx | UNREVIEWED | LED | — |
| B-a39e51d1d0dfc6e02d781d2c4708d3b988d193c2 | vaultflow_next/src/features/transactions/presentation/pages/Transactions.tsx | UNREVIEWED | LED | — |
| B-b9cd0ed730f14a0425ec24d6301449da8c337381 | vaultflow_next/src/features/transactions/routes.tsx | UNREVIEWED | LED | — |
| B-a7996130655d180d4bbce45336033eae72028553 | vaultflow_next/src/hooks/useIdleDetection.ts | UNREVIEWED | X | — |
| B-e8f2075cd2114d74cee8b64c93f14399c19e0bd0 | vaultflow_next/src/hooks/useStrategy.ts | UNREVIEWED | STRAT | — |
| B-b5ce6813c2f17ccea2a195f6865edf840c6b9d08 | vaultflow_next/src/services/api/apiClient.ts | PARTIALLY_REVIEWED | PLAT | MOB-01 MOB-06 |
| B-982e4e1025f75c5bab7c0b72e86940350d0294db | vaultflow_next/src/services/api/config.ts | PARTIALLY_REVIEWED | PLAT | MOB-06 |
| B-c427e7a7ac90d802c8bce372390ace0ad9a57f53 | vaultflow_next/src/services/financeService.ts | PARTIALLY_REVIEWED | LED | BR-02 |
| B-d4b8f4bf97ddf4805fe30f5d0fab4bbdcf2062e4 | vaultflow_next/src/shared/components/BlurAmount.tsx | UNREVIEWED | X | — |
| B-5b3c0e4d1a29155379df16178e3ae2686ecc11f6 | vaultflow_backend/app/Contracts/Documents/DocumentParser.php | UNREVIEWED | DOC | — |
| B-ead099dedf32ba29288fba92aca5c042b5607974 | vaultflow_backend/app/Contracts/Documents/PdfExtractor.php | UNREVIEWED | DOC | — |
| B-f87ab75bf11a88cb61a40f5084004b2dee8926ee | vaultflow_backend/app/Contracts/Documents/StatementParser.php | UNREVIEWED | DOC | — |
| B-30ba92f5c192ae06aecd1bb7bd447bcada94fa02 | vaultflow_backend/app/Data/Documents/DocumentClassification.php | UNREVIEWED | DOC | — |
| B-418aa55c4cfa24d5de301979795892ea5e491976 | vaultflow_backend/app/Data/Documents/DocumentParseResult.php | UNREVIEWED | DOC | — |
| B-cfeef86bd0cc837fee76c382c56cdf74b95da83b | vaultflow_backend/app/Data/Documents/NormalizedStatement.php | UNREVIEWED | DOC | — |
| B-e4a8960acb08dc772b6e8e1519b453b6336d3410 | vaultflow_backend/app/Data/Documents/PdfExtraction.php | UNREVIEWED | DOC | — |
| B-9a0de60df3e82ae290b9a8308d72c34fbaada889 | vaultflow_backend/app/Data/Documents/StatementMovement.php | UNREVIEWED | DOC | — |
| B-7b062ff7bc9679bc087b89c169e35da29d3b641a | vaultflow_backend/app/Data/Documents/StatementValidation.php | UNREVIEWED | DOC | — |
| B-e3d760bdc1cbd6d4c61ce13e73248021089a5fd7 | vaultflow_backend/app/Enums/DocumentStatus.php | UNREVIEWED | DOC | — |
| B-bbe45988943972bfa56cde690c1a3f9616cd3cd4 | vaultflow_backend/app/Enums/FinancialDocumentType.php | UNREVIEWED | DOC | — |
| B-0a3af3896722917176665bdc964857ba6c72df18 | vaultflow_backend/app/Http/Controllers/Api/V1/AuthController.php | UNREVIEWED | AUTH | — |
| B-0b67eef114332ce4cee24f1c41598e6b16e22d2b | vaultflow_backend/app/Http/Controllers/Api/V1/CarExpenseController.php | UNREVIEWED | BUD | — |
| B-dd0ccb1af456a924ab5dd45563fed7c7847cd5bd | vaultflow_backend/app/Http/Controllers/Api/V1/ExportController.php | UNREVIEWED | REPORT | — |
| B-e960146a11766a6bc7a95d6a40765649a8d43051 | vaultflow_backend/app/Http/Middleware/EnsureTwoFactorVerified.php | UNREVIEWED | X | — |
| B-172c1f47e279a5b98cbac503f022939e2438ded7 | vaultflow_backend/app/Http/Requests/AI/SmartCaptureRequest.php | UNREVIEWED | AI | — |
| B-6bf2ae2016c72efd9841f04f17b8bebb77f7f9cb | vaultflow_backend/app/Http/Requests/Payslips/StorePayslipRequest.php | UNREVIEWED | DOC | — |
| B-f7f8d07a7a52aa3a3ba2bb05f848f285dd31a9fd | vaultflow_backend/app/Http/Requests/StoreCarExpenseRequest.php | UNREVIEWED | BUD | — |
| B-e53be6d9653b830ee17bdd0e33d941f8897025bf | vaultflow_backend/app/Http/Requests/Transactions/ImportTransactionsRequest.php | UNREVIEWED | LED | — |
| B-f0a029f115e507708c54ee28731d22756e3b0063 | vaultflow_backend/app/Http/Requests/Transactions/StoreTransactionRequest.php | UNREVIEWED | LED | — |
| B-4c928c13898e367a9ff520c97caca713edbce700 | vaultflow_backend/app/Http/Requests/Transactions/UpdateTransactionRequest.php | UNREVIEWED | LED | — |
| B-9dd0b10562cfb70558c5ce6656dd2f9e6eba04f6 | vaultflow_backend/app/Models/FinancialDocument.php | UNREVIEWED | DOC | — |
| B-c0b63fd114bb6158af5ecf07331284aaa6a91ac9 | vaultflow_backend/app/Policies/AssetPolicy.php | UNREVIEWED | AUTH | — |
| B-2cd4155f34cd972ce3ec29682a8e6401f0982674 | vaultflow_backend/app/Policies/TransactionPolicy.php | UNREVIEWED | AUTH | — |
| B-0aa12845705b027c5c56ce1c433074ece49cf608 | vaultflow_backend/app/Providers/AnthropicProvider.php | UNREVIEWED | AI | — |
| B-9aac268adb59f846dc60b7be2b7093d3a2a13ea3 | vaultflow_backend/app/Providers/OllamaProvider.php | UNREVIEWED | AI | — |
| B-d0d7fefb632f840e0435a46e4d5b378d43239c21 | vaultflow_backend/app/Providers/OpenAIProvider.php | UNREVIEWED | AI | — |
| B-bd2f94741727bdecee358a0c97344627b6ef5455 | vaultflow_backend/app/Repositories/CarExpenseRepository.php | UNREVIEWED | BUD | — |
| B-d351329c8787d08014bd7120fa52953a08d9a0d3 | vaultflow_backend/app/Services/AI/SmartCaptureService.php | PARTIALLY_REVIEWED | AI | MOB-07 |
| B-4092232c101f739eb9df94d1525ea992015a2e9e | vaultflow_backend/app/Services/AuthService.php | PARTIALLY_REVIEWED | AUTH | MOB-01/02/04 |
| B-c95bfb67f8669770cfb2c7554de05bfa9b7c574c | vaultflow_backend/app/Services/CarExpenseService.php | PARTIALLY_REVIEWED | BUD | BR-08 |
| B-cf4c40a24a264649f82b7e6b91fd4efb5bb1d8c4 | vaultflow_backend/app/Services/Documents/BancoPostaStatementParser.php | UNREVIEWED | DOC | — |
| B-f6c5d5b675e4d7bbfe7c2c1418256797df1baec1 | vaultflow_backend/app/Services/Documents/DelimitedStatementParser.php | UNREVIEWED | DOC | — |
| B-64fdaade751a40e855a6b461c0d8d8bca3b1fcec | vaultflow_backend/app/Services/Documents/DocumentIngestionService.php | PARTIALLY_REVIEWED | DOC | LMF-01/DOC-05 |
| B-0e22777f919c7f5e4ae4e49711da686506c13957 | vaultflow_backend/app/Services/Documents/DocumentLifecycleService.php | PARTIALLY_REVIEWED | DOC | LMF-01 |
| B-1a66ed3f711aafe82dcfe1af8fb191d8f384be89 | vaultflow_backend/app/Services/Documents/DocumentParserRegistry.php | UNREVIEWED | DOC | — |
| B-9bff0580472cb5ee567c3dfb02523ee0068c5ac2 | vaultflow_backend/app/Services/Documents/DocumentTypeDetector.php | UNREVIEWED | DOC | — |
| B-411b287090d4d863776f59624dd85f000ab08011 | vaultflow_backend/app/Services/Documents/ExactMoney.php | UNREVIEWED | DOC | — |
| B-7a737aaf7d06826aa1afdce78c90a7c98f0c04d5 | vaultflow_backend/app/Services/Documents/MedicalCertificateParser.php | UNREVIEWED | DOC | — |
| B-c4cffe85c7e9b6fddecfe0ff393eb145afb93b19 | vaultflow_backend/app/Services/Documents/PayslipDocumentParser.php | UNREVIEWED | DOC | — |
| B-6cb132e1fd35ae4ad087106d03dd8559aa7deddf | vaultflow_backend/app/Services/Documents/SmalotPdfExtractor.php | PARTIALLY_REVIEWED | AUTH | DOC-01 |
| B-9bae9d9436a0cfae07dcc6aa6685a0e13b49b2eb | vaultflow_backend/app/Services/Documents/StatementValidator.php | PARTIALLY_REVIEWED | DOC | DOC-02/03 |
| B-8a050553f8c41137958dfe7a7daea48035ad5061 | vaultflow_backend/app/Services/Documents/TradeRepublicStatementParser.php | UNREVIEWED | DOC | — |
| B-0b9e31e4a95853ca6679785b3441343adda19455 | vaultflow_backend/app/Services/Export/ExportDossierService.php | PARTIALLY_REVIEWED | REPORT | BR-11/LMF-18 |
| B-a4562d10a27c43be8360ffad2f157823e96be101 | vaultflow_backend/app/Services/FinancialPlanning/DebtCarryCoverageService.php | PARTIALLY_REVIEWED | REC | PL-02 |
| B-a865e96b71693d262bfd1ee7b97d4b0ae4e97e9e | vaultflow_backend/app/Services/Payslips/PayslipExtractionService.php | PARTIALLY_REVIEWED | DOC | DOC-07/LMF-03 |
| B-9ce007f4bb6c0e51372da15975d7f99d24bece06 | vaultflow_backend/app/Services/Payslips/PdfTextExtractionService.php | UNREVIEWED | DOC | — |
| B-3800c25d4b134847c4216ded4b68899914d32287 | vaultflow_backend/database/migrations/2026_11_29_000001_scope_car_expenses_to_users.php | UNREVIEWED | BUD | — |
| B-8e20d210d45dda30287c9d79885b8388b2e1db50 | vaultflow_backend/database/migrations/2026_11_29_190000_create_financial_documents_table.php | UNREVIEWED | DOC | — |
| B-689d66b79e226c19b2cc89a1a301f695c2f60315 | vaultflow_backend/database/migrations/2026_11_29_190100_create_document_state_events_table.php | UNREVIEWED | DOC | — |
| B-cd1dc851c81eb3fc0adb1e73121d59952714a884 | vaultflow_backend/routes/api/v1/ai.php | UNREVIEWED | PLAT | — |
| B-10138711aee002b4822dca583f9d2971e57d9524 | vaultflow_backend/routes/api/v1/assets.php | UNREVIEWED | MARK | — |
| B-cd97324037e6279d9238b11b323b6aff0289156f | vaultflow_backend/routes/api/v1/auth.php | UNREVIEWED | AUTH | — |
| B-6d94a8774148361300225215bf6db9ad2b90e8fb | vaultflow_backend/routes/api/v1/exports.php | UNREVIEWED | REPORT | — |
| B-0c56f36e701d9e663e8ce16b78d91f6fba5ae5eb | vaultflow_backend/routes/api/v1/goals.php | UNREVIEWED | PROJ | — |
| B-77b6d43b802cd8ea276cdbd86315ed74cfb43c11 | vaultflow_backend/routes/api/v1/payslips.php | UNREVIEWED | DOC | — |
| B-b4a5334b51ba815e3ec923ae8cf0473f6beac265 | vaultflow_backend/routes/api/v1/system.php | UNREVIEWED | PLAT | — |
| B-7d09bfce7f5d82033db71f42d97930c35c08e97f | vaultflow_backend/routes/api/v1/transactions.php | UNREVIEWED | LED | — |
| B-dd06eeeb041a1a5125e333bef1b2753d7696dc15 | vaultflow_backend/routes/channels.php | UNREVIEWED | X | — |
| B-41e1482a8ccc64e28bad359ceef4b52750312183 | vaultflow_backend/tests/Feature/AIPrivacyTest.php | UNREVIEWED | AI | — |
| B-750b82958cc5ce45f27e4adb7fb2ad19bf22e1b5 | vaultflow_backend/tests/Feature/AssetCryptoSearchTest.php | UNREVIEWED | MARK | — |
| B-572ebc9648042e2526c682f942d4c68535ab6273 | vaultflow_backend/tests/Feature/AuthTest.php | UNREVIEWED | AUTH | — |
| B-46fae3646df4873217de30eabe013e262d5ad197 | vaultflow_backend/tests/Feature/CarExpenseTest.php | UNREVIEWED | BUD | — |
| B-482b1bcc217d6bc0aff6be65b60c68a01a7fb9f2 | vaultflow_backend/tests/Feature/DocumentIngestionTest.php | UNREVIEWED | DOC | — |
| B-99fa7a0ef0dd4131537e012dde49bd02d4bb3abb | vaultflow_backend/tests/Feature/DocumentLifecycleTest.php | UNREVIEWED | DOC | — |
| B-faf7bb193f70a42020847ed1c4bd43d5e22466a4 | vaultflow_backend/tests/Feature/FinancialAuthorizationTest.php | UNREVIEWED | AUTH | — |
| B-d1d9752586851456d7e8424b54de88cb049f84c3 | vaultflow_backend/tests/Feature/PayslipUploadTest.php | UNREVIEWED | DOC | — |
| B-5fec8bc5949028653d654a05a31ab391862505db | vaultflow_backend/tests/Feature/SystemSecurityTest.php | UNREVIEWED | AUTH | — |
| B-bafc1474d8926974ec469d9ac71bd83a1ca6d202 | vaultflow_backend/tests/Unit/DelimitedStatementParserTest.php | UNREVIEWED | DOC | — |
| B-addf7f414ced4e811ced57f947807f0014c9bced | vaultflow_backend/tests/Unit/DocumentTypeDetectorTest.php | UNREVIEWED | DOC | — |
| B-afbbd33af0f80e8a4b3fa65c1545d51e56d0939a | vaultflow_backend/tests/Unit/FinancingInvestmentArbitrageStrategyTest.php | UNREVIEWED | STRAT | — |
| B-ebc98b45e074e908be7c691e888441ac9742780e | vaultflow_backend/tests/Unit/MedicalCertificateParserTest.php | UNREVIEWED | X | — |
| B-edee80c5a1b9d38c8018a45f2d0b1751e176e836 | vaultflow_backend/tests/Unit/PayslipDocumentParserTest.php | UNREVIEWED | DOC | — |
| B-693822da6a7b7ccb74b74c8658bb09cc0e879c35 | vaultflow_backend/tests/Unit/PdfExtractionTest.php | UNREVIEWED | DOC | — |
| B-cd4f00517d883c9b6f82a0cfa8de046ebcfb62f7 | vaultflow_backend/tests/Unit/StatementValidatorTest.php | UNREVIEWED | X | — |

### Additional source candidates / changed blobs

Paths are metadata only. Branch abbreviations refer to pinned table above. Additional current application/security variants not accepted by path comparison; reconcile overlaps through exact SHA, then compare semantics. Same bytes across distinct paths are one candidate, not equivalent behavior under different runtime configuration. No inspection of confidential records.

| Residual ID / SHA | Representative source | Branches with SHA | State | Group |
|---|---|---|---|---|
| B-7f72a53e36421317b3f00d39711bbefe6e15f72d | .agent/workflows/docs/README.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-39c74c0cf14b4d9d97f45f2bb0c975878e6a25ec | .agent/workflows/packets/new_feature.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-ddcbaacecd053145bbaf20614eb08b006f9e47ad | .agent/workflows/packets/pre_deploy.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-c1337df4bf1708a08a6dd434dc7dc73ce200c75c | .agent/workflows/packets/qa_full.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-8bacc77bab0a70a9c2d4336c7489619e103ac021 | .agent/workflows/singles/build_frontend.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-0091905cd28afc6af3c42ffab465f0c7ed6bbee2 | .agent/workflows/singles/dev_setup.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-53aca0cc89e019ff4b9211f0b0189482e6752c83 | .agent/workflows/singles/export_vault.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | REPORT |
| B-381e66bff5b416f175fbc29c2b61df08386853a4 | .agent/workflows/singles/health_check.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-be89214d151e08f6375ade6450e5b12780943932 | .agent/workflows/singles/lint_fix.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-fc4ec85666fafbcdca20f0fc43012c221d01ccf8 | .agent/workflows/singles/localize_feature.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-9e7d5997ec2df2a4d977c22c2d825fcc57583028 | .agent/workflows/singles/run_tests.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-1a4a044f4327822804b4728c2285d90aefdf6dfe | .agent/workflows/singles/scaffold_api.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-fbfcacfce55e124e84ad02da9c08976b017c8879 | .agent/workflows/singles/scaffold_feature.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-cc35c7d94e9e443ec8c3b46441fec431aa014845 | .agent/workflows/singles/sync_cloud.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | SYNC |
| B-8d9d12a180a555ea7bff6aae99150a83ddb8aa6b | README.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-5fe1c81ad458a470072bc09248844b47ef39487d | docker-compose.yml | feature/vaultflow-next, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-9f4b1d496844bee4ffcca34f9e90785331dc6b91 | docs/COS_E_VAULTFLOW.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-a5464f33b2931a06bac3fc5f6539bbfd44ee8f53 | docs/MOBILE_APP_IMPLEMENTATION_PLAN.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-132bef1c4d27631f958d14b0f65ecf644ee999aa | docs/RELEASE_CHECKLIST.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-2df9aa16ceb0709a1960acf7dc905640086fd851 | docs/SOFTWARE_OVERVIEW.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-bc6f4004f52a3ebeb2e2d25616492d550d0273bc | docs/SUGGESTIONS.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-399f6981d5d35475eb18e6068ae67cdd7c731978 | vaultflow_app/android/app/src/debug/AndroidManifest.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-69d0c25ab24db02f3eef39f4612517c63dcbd610 | vaultflow_app/android/app/src/main/AndroidManifest.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-8c20ff3a6b556d4278aa02c1d6f8059cb04715b2 | vaultflow_app/android/app/src/main/kotlin/com/vaultflow/app/FilePickerPlugin.kt | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-507b9ae52cc9ddc2ab50297c23c791e1b0e81df3 | vaultflow_app/android/app/src/main/kotlin/com/vaultflow/app/MainActivity.kt | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-f74085f3f6a2b995f8ad1f9ff7b2c46dc118a9e0 | vaultflow_app/android/app/src/main/res/drawable-v21/launch_background.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-304732f8842013497e14bd02f67a55f2614fb8f7 | vaultflow_app/android/app/src/main/res/drawable/launch_background.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-e05d1613209596a9cbbc804ff8f9e698b867cf56 | vaultflow_app/android/app/src/main/res/raw/keep.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-06952be745f9fa6fa75196e830d9578eb2ee631d | vaultflow_app/android/app/src/main/res/values-night/styles.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-bb3eddd51b940cf4b143498d2cc7fd9113e0fe82 | vaultflow_app/android/app/src/main/res/values/bools.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d8329df293d6067e22663cf8e3ccace3b447417f | vaultflow_app/android/app/src/main/res/values/strings.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-cb1ef88056edd1caf99a935e434e7ff6943a0ef6 | vaultflow_app/android/app/src/main/res/values/styles.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-771a9afe250774483791d29f5272974017f287a0 | vaultflow_app/android/app/src/main/res/xml/network_security_config.xml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | AUTH |
| B-1dc6cf7652bad3d20b93a4d3e324c3d5dada2345 | vaultflow_app/ios/Flutter/AppFrameworkInfo.plist | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-18d981003d68d0546c4804ac2ff47dd97c6e7921 | vaultflow_app/ios/Runner.xcodeproj/project.xcworkspace/xcshareddata/IDEWorkspaceChecks.plist | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-927ae93bfd2e03e1f88a747aee6d76d8c18b358c | vaultflow_app/ios/Runner/AppDelegate.swift | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d0d98aa177c36f0fbd7e4b1ae01435e00ccc6fbf | vaultflow_app/ios/Runner/Assets.xcassets/AppIcon.appiconset/Contents.json | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | MARK |
| B-0bedcf2fd46788ae3a01a423467513ff59b5c120 | vaultflow_app/ios/Runner/Assets.xcassets/LaunchImage.imageset/Contents.json | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | MARK |
| B-89c2725b70f1882be97f5214fafe22d27a0ec01e | vaultflow_app/ios/Runner/Assets.xcassets/LaunchImage.imageset/README.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | MARK |
| B-d704d67811e5ed1a0b4d2af60c5a7250987698e8 | vaultflow_app/ios/Runner/FilePickerPlugin.swift | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-c7738b661d9c008136a0e959ef8517cb3d9b3425 | vaultflow_app/ios/Runner/Info.plist | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-308a2a560b42f17aaf3c36e4e9c8cd07182fbb7e | vaultflow_app/ios/Runner/Runner-Bridging-Header.h | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-9cc5f968fb6db7ba544cdf3ddf0b098f373e11ff | vaultflow_app/ios/Runner/SystemBridgePlugin.swift | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-86a7c3b1b6119f7dbdb8cec74f1b5b3e076bf949 | vaultflow_app/ios/RunnerTests/RunnerTests.swift | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-e1f6e278ebcc178964e3ce96aa5a849cef0f01ff | vaultflow_app/lib/common/widgets/navigation_bars/README.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-fe0a442ed45ed6d0b41adfcf2f55bb8c260e6eb0 | vaultflow_app/lib/common/widgets/theme/decorators/README.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-573a5c87ee35b77bf15c8f98b519f4964a583a0c | vaultflow_app/lib/core/localization/docs/localization_guide.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-2f84df4c401e1962d30811d2dcac01ee9b07a71e | vaultflow_app/lib/core/notifications/REVERB_REINTEGRATION.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-a08efb815d11d1ad2912c303de3a533002d3af8f | vaultflow_app/lib/core/notifications/docs/migration_strategy.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-8320ae8a770bd857ad383c9c1c8366d2c07bfbae | vaultflow_app/lib/core/notifications/docs/notification_payload_contracts.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-f1281023f824d236168930a001b1775a2c64b966 | vaultflow_app/lib/core/notifications/docs/notification_usage_guidelines.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-c189d699150b2bd1a5d63b03f9aeb709459a5d62 | vaultflow_app/lib/core/notifications/docs/platform_compatibility_matrix.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-597fff80ab94a52e0d064aad7f90e798473c8b85 | vaultflow_app/lib/core/notifications/security/notification_compliance_policy.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | AUTH |
| B-d1066c5673ac1df25a8d518116f3888c6536ed7f | vaultflow_app/pubspec.yaml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d9f53ff0caf4cd9a30ea30fb45144cb61012f6a6 | vaultflow_app/test/core/notifications/e2e/notification_flow_test.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-6c5192daf837a35c6c64fc7513784e139d61bb58 | vaultflow_app/test/core/notifications/local/local_notification_datasource_test.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-0f37cea1cb2582fbdee2300d74da91a71048e148 | vaultflow_app/test/core/notifications/mocks/mock_firebase_messaging.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-a45195fadb9f603a2d95724be2e9e31e42c1787b | vaultflow_app/test/core/notifications/mocks/mock_flutter_local_notifications_plugin.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-c4e5f23d9c246ec204e94d09634fc03a96768d20 | vaultflow_app/test/core/notifications/mocks/mock_notification_port.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-ba98097d0ad34a54d4ace87dbd604fc55b96fc50 | vaultflow_app/test/core/notifications/mocks/mock_push_token_port.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | AUTH |
| B-b715850db9e824dd4c92cc04d52a6c74d3d41321 | vaultflow_app/test/core/notifications/reverb/mocks/mock_reverb_server.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-88bb576545318c861fa9e31cc5a6b99f2a0404d3 | vaultflow_app/test/core/notifications/reverb/reverb_contract_test.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-58909cac7b56455b4cc77917f7c91f64233430a0 | vaultflow_app/test/core/notifications/reverb/reverb_e2e_test.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-1f9175fde8de1e8b6ef0ce4fbe49db8160951c76 | vaultflow_app/test/widget_test.dart | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-8b44ca825b93cc535d3f3ceed529c87c71c8d63c | vaultflow_backend/Dockerfile | feature/vaultflow-next, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-0165a773cef027e7dc2f314808d57e28b22e3813 | vaultflow_backend/README.md | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-bfe07884241311cb46359e1fee1ee003e011ae34 | vaultflow_backend/bootstrap/app.php | feature/vaultflow-next, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-373416677a5e1e4deb6794a26e102bdf6dd34002 | vaultflow_backend/bootstrap/providers.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-c9de3eef099c1067886c786fd4f7e4df37d82ce8 | vaultflow_backend/compose.yaml | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-054dd20576a57897f8a4d3494657e6716f108a72 | vaultflow_backend/composer.json | feature/vaultflow-next, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-7ac34f429bfa0880fa7da2ef4ad613c4ffe70ade | vaultflow_backend/composer.lock | feature/vaultflow-next, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-423eed59f1d47b91b5fd08f3b794e8ad1c8126ff | vaultflow_backend/config/app.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-7d1eb0de5f7b4f549eb75c2db00945d89904808e | vaultflow_backend/config/auth.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | AUTH |
| B-d617203e9f4104743450a7d4ddba09423ff51fea | vaultflow_backend/config/bank_profiles.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | PLAT |
| B-ebc3fb9cf1364b42ab839c17fd48498535b9d4fe | vaultflow_backend/config/broadcasting.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-b32aead257f9e0eb5fa55c7156ca2e841e76642f | vaultflow_backend/config/cache.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-c57fa638bce36875678003170639ccefccb921cf | vaultflow_backend/config/database.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-3d671bd9105e0cd917fdc14d857fdac26f54d151 | vaultflow_backend/config/filesystems.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-5d4e40b6efb0274e74d38369327dcfb96f686ae0 | vaultflow_backend/config/financial_feeds.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-a3ce546b0beb533a339f34f7c06526f301e96d76 | vaultflow_backend/config/l5-swagger.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-9e998a496c8641df4f3c0ecaeaa1ad167e5890c0 | vaultflow_backend/config/logging.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-522b284b8f7ed47c3291b2eb6c30d6613ce16f13 | vaultflow_backend/config/mail.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-79c2c0a23cd06bcb6d22ea0a2b218e22a6d51198 | vaultflow_backend/config/queue.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d7fc88e0866e6f2a51ca7208d18eb6239489f22e | vaultflow_backend/config/reverb.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-44527d684a6d917d62beeafa3d0f836f56cbe02d | vaultflow_backend/config/sanctum.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-20c5fcfaa2672768d40406ec7b593e4e7658f8e9 | vaultflow_backend/config/services.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-5b541b75573dfdba582dc870c51a7274a7fe2a32 | vaultflow_backend/config/session.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-584104c9cf7521e255fad7a01e2cec3658a4d2c4 | vaultflow_backend/database/factories/UserFactory.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-00a0006c5791cae36833f9808242b4074f2ee4f5 | vaultflow_backend/database/seeders/AppConfigSeeder.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-2ac208853772fa7b90837a831b8d764b8172808c | vaultflow_backend/database/seeders/DatabaseSeeder.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-8e81d2e02fb6bf940ebd532a090a11b44e641ebc | vaultflow_backend/database/seeders/TaxBracketSeeder.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | FISC |
| B-bbfcf81d0274c6653ac0f42eebb7c23c841b36ad | vaultflow_backend/phpunit.xml | feature/vaultflow-next, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-3e6abeabab16c401d91916ccd25d64fec720160d | vaultflow_backend/resources/css/app.css | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-e59d6a0adf70fff0492083b03ad0baa283434008 | vaultflow_backend/resources/js/app.js | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-5f1390b015cbf1ee54f580c38fcd47a723eb81f4 | vaultflow_backend/resources/js/bootstrap.js | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-bb3a23ab2881ec6fe9fbe95ac93f31355e6d2386 | vaultflow_backend/resources/views/emails/insights-digest.blade.php | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | AI |
| B-b9144a220e953efc8b6c5dcc5492b7cefc20a327 | vaultflow_frontend/package-lock.json | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-c4d7693c7ddc2e8cf00572fe2dc9b424e3980ccc | vaultflow_frontend/package.json | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-cf74e541a9e4497756de6b44d9f3a8146a439afe | vaultflow_frontend/tsconfig.json | claude/optimistic-hamilton-q1ldsg, develop, feature/vaultflow-next, features/backend-development, features/security-remediation, le-mie-finanze, main | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-f73c4750e86d48d92e3b6f78e6ff6810e42ef862 | AGENTS.md | develop | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-9d3e03737ba51213c81fde052d7455194c3bd5d4 | docker-compose.yml | develop, features/backend-development, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-9323fb93a70193b427f3ccf7dc8d769ce6ed9dac | docs/OPPORTUNITY_FIRST_ARCHITECTURE.md | develop, features/backend-development, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-23c057c4f7f8d1635fdde50b6d8f0d4d12792eb8 | docs/UNIVERSAL_OPPORTUNITY_MODEL.md | develop, features/backend-development, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-dca42050d1217d4dc3847d458645a69db1a3269a | vaultflow_backend/Dockerfile | develop, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-a7ece4c00a10c0578eba113fff7f26cb24ebac24 | vaultflow_backend/bootstrap/app.php | claude/optimistic-hamilton-q1ldsg, develop | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d84a48174da31539f3ddd134c03bddfc6ca90c74 | vaultflow_backend/composer.json | develop | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-be5b16dbe2e7ba791fb0a17d07e6a111f9886851 | vaultflow_backend/composer.lock | claude/optimistic-hamilton-q1ldsg, develop | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d703241533c7f007d11c7f25ea7772f0155fadb8 | vaultflow_backend/phpunit.xml | claude/optimistic-hamilton-q1ldsg, develop, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-7af4e6a281edb6d151593af8bd2356293bba8b74 | docker-compose.yml | claude/optimistic-hamilton-q1ldsg | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-6c5e434e93e0fe19e7234f1f31093813b254ad1b | vaultflow_backend/Dockerfile | claude/optimistic-hamilton-q1ldsg | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-4270077f5cb239bb0dd398487a982ef10edd6383 | vaultflow_backend/composer.json | claude/optimistic-hamilton-q1ldsg | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-c43776a6d646beff61f044b339185a927d9a19fc | vaultflow_next/package-lock.json | feature/vaultflow-next | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-b9f2b327a58e60513b6b0a5ad9bfec9adf726328 | vaultflow_next/package.json | feature/vaultflow-next | ADDITIONAL_SOURCE_CANDIDATE | STRAT |
| B-0a6611c1e369f52c532866101863036c0fe48534 | vaultflow_next/src/app/globals.css | feature/vaultflow-next | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-32ae296dbdd00f2fcb8cfc736e9e672d3cad2cb0 | vaultflow_next/tsconfig.json | feature/vaultflow-next | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-019d2df41806af19ead5fee209f50f140167e5d8 | le_mie_finanze/README.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-3ae108a72d2bf4b0cd4589c89771e352304803b0 | le_mie_finanze/app/index.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-66deb530a4767351d5725b1785f050661b6ff38b | le_mie_finanze/app/index.senza-stato.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-dca6243f876c8bdb3c9f47bc2e25be7d15b96afe | le_mie_finanze/docs/ARCHITETTURA.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-88c98d32113691d681e1465190d2bd1f89aca0e1 | le_mie_finanze/docs/CHANGELOG.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-0c4b8c9667c6147a8bff1fa05afaca5b15e924b1 | le_mie_finanze/docs/DOWNLOADS_API.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-1584a75b1750f6d2f1c809166e7103830c533c0d | le_mie_finanze/docs/FEATURES.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-dea6ac605827c546c47508f7881ff80c0df951bf | le_mie_finanze/docs/FONTI.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-d0ab51adaa81881e01b9e5b905a283734063e7aa | le_mie_finanze/docs/MAPPA_FEATURES.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-5c1406c0122887e54f47788f3493d1e2adaf11ef | le_mie_finanze/docs/PROMPT.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-2347ab5924c75bf70620e32a2c80f9576df2897e | le_mie_finanze/docs/RICONCILIAZIONE.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-43c6b6da262944476de8b29bc1c4db02af266173 | le_mie_finanze/docs/VERIFICA.md | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-900f0d0f04f55dc1e34ff8a883bf56cd98636c03 | le_mie_finanze/patch_v11/check.sh | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-45b9e720900428ca5fb0d3337c816a0d6d7e442b | le_mie_finanze/patch_v11/desk11.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-83285378339d088130aa7187398a12fd49f7c476 | le_mie_finanze/patch_v11/lib.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-7c42a9d8353bed1762112879189cc6534409fb7a | le_mie_finanze/patch_v11/p1.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-c5cce267e64d28c61a50d474d23529ced4855c72 | le_mie_finanze/patch_v11/p2.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-e7f5d9904290adec865959956bc4b0a51790d493 | le_mie_finanze/patch_v11/p3.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-a54095e4c4ed28e0e367a306cd5db38ab8fae045 | le_mie_finanze/patch_v11/p4.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-df9bd8f3c5a68a8412d2d07d10a2a8a6613c7375 | le_mie_finanze/patch_v11/p5.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-7966b229d74dc5b8566d02977015a683de7bf46c | le_mie_finanze/patch_v11/p6.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-6ede031525ff8010bbbc117378956eea682b1c50 | le_mie_finanze/patch_v11/p7.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-63ee2aa3adcfd177e2c5ee4c19fe77c02d96a967 | le_mie_finanze/patch_v11/routes.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-56796fa336cb58a54ecde1adb8c609a56d4bb5c3 | le_mie_finanze/patch_v11/run.sh | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-08e4abcf2aa18bc82472642f3fe2a8096b4c3aeb | le_mie_finanze/patch_v11/shots11.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-208d883980b94ade2ded66cd73886bc646e844a9 | le_mie_finanze/patch_v11/smoke.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-957a3512641be6a7f97fed14661188281ca6fbf8 | le_mie_finanze/patch_v11/test11.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-2a927e1c9473aed1e28af46b8fc4dc9f11fa9b79 | le_mie_finanze/tests/core.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-2dd79dd936a94bdc6ac3ed906aadbd77d079369c | le_mie_finanze/tests/desk10.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-ab09911218a123958c23475f3e545f911cba198d | le_mie_finanze/tests/dump.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-b2e3b49ec7e0c5c596556317d1220afb9a1c02f3 | le_mie_finanze/tests/hist.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-ae89bf65bc91585ffd5fc354563d4d7d9d58fc7a | le_mie_finanze/tests/mod.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-9a67a42e0c677531889f3b3ab1ed66b1e6b86cc4 | le_mie_finanze/tests/patch.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-4766ad4a2e6623926acae3192538f80fafb92818 | le_mie_finanze/tests/shots.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-09aa5b51f39174b6893b79c7d183a69d23b270ec | le_mie_finanze/tests/shots10.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-1f36e5ae5167db8ab2ce4e3a247876877c0bc2f3 | le_mie_finanze/tests/shots7.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-5df0ed02333f77bbf57fecdbac6fbae2b3b5bebf | le_mie_finanze/tests/shots8.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-5af6bfe31c2e98cccaf8651ffbc87a4c5a1be2ec | le_mie_finanze/tests/shots9.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-22ed92aecc8deab83b5b7a7c104b9986789fc8a9 | le_mie_finanze/tests/test_bp.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-ff72ad3bcbb9b21b7b4134d111a0e88c94b6a783 | le_mie_finanze/tests/test_tr.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-bd56554258a4bcd357171d4ed216ea45cfadb95e | le_mie_finanze/tests/vf.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-2535e7731578e4a2420cbbbe17517cafe79ec1ad | le_mie_finanze/tests/vf2.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-fca7d8ffd0b081014c10d418bd875d8923a2c6be | le_mie_finanze/tests/view.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-32766ab545c99e2b7456d7a883488ad00e6cf216 | le_mie_finanze/verifica/analyze.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-fb66dabf555d96a780fdbfd3d1dfc4b7617674e2 | le_mie_finanze/verifica/dump.js | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-ccd1bc8bd0bc4ac5b2df5efd50aae33addc91d65 | le_mie_finanze/verifica/xl.py | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-3841d9cbf4e067848a4268ec77f29af777a27323 | le_mie_finanze/versioni/index.before-fix8.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-c82a6aec510ccc15d42938a7028278fb06f065d9 | le_mie_finanze/versioni/index.v10.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-96830ebcc2cb6f583e337617ba5b093897cc67d7 | le_mie_finanze/versioni/index.v3.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-d75316511a29821da6ffbbdc48b24305d03bd06f | le_mie_finanze/versioni/index.v4.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-1424ceb099a8c134c129d0216e5ebcffa39ce813 | le_mie_finanze/versioni/index.v5.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-b97565c882918d642446ace36e4193a9c5acf736 | le_mie_finanze/versioni/index.v6.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-7d53caac832c1c2f1e00b4074516fe3807694ecd | le_mie_finanze/versioni/index.v7.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-08ba3cc10d381aa92a45f56719c601d7ecc2d38b | le_mie_finanze/versioni/index.v8.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-688695f068d5e48d9c378fa020ef7e3e20074510 | le_mie_finanze/versioni/index.v9.html | le-mie-finanze | ADDITIONAL_SOURCE_CANDIDATE | VAR |
| B-5215bc1092236ca7b3ce4bbb5719bd2be1e5d731 | .github/workflows/backend-ci.yml | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-8969d1e83cf88e21cad437fa053ef9e5f288526e | .github/workflows/backend-privacy-audit.yml | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-4329a908a531ff226ad58cff3a5ee476af428903 | .github/workflows/backend-resolve.yml | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-ea8aef7e7cc7e8ae09c412e5b7ddd3ae71bec6ed | .github/workflows/p1-document-container.yml | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | DOC |
| B-c037d1102bfd4e8dcb70726a8193bd45d938a0f0 | AGENTS.md | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-84649e8f179d0443ab7366158c7efb7501fbb30c | docs/BACKEND_DEVELOPMENT.md | features/backend-development, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-51fede8bb1ed20b8381da34cc714a00b7a703127 | docs/BACKEND_GOAL.md | features/backend-development, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | PROJ |
| B-2aad57d0de2b1164bd419103fd877022e095f164 | docs/BUSINESS_RULES.md | features/backend-development, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-5d28cdc0f99ec18526f576de56117176111f4952 | vaultflow_backend/Dockerfile | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-5429c62994e5b70b1a8135e607920c04ae46ed8d | vaultflow_backend/README.md | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-5947a9e13ae7bf47b02e7cbd6a9e42cda377f22e | vaultflow_backend/app/Console/Commands/RecoverExpiredDocuments.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-a1fed3e48b5d87fc6b17415f8aa67b5086215b15 | vaultflow_backend/app/Contracts/Documents/OcrProvider.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-76b074ef50c64df1bfabc1800570a9ef722fd45c | vaultflow_backend/app/Data/Documents/OcrPage.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-4ba0f8a96e8a8de3fff8129071e6a1d42c11ae88 | vaultflow_backend/app/Data/Documents/PdfExtraction.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-4332a4583f65b60115c58d98fdbe8526d8656755 | vaultflow_backend/app/Data/Documents/StatementMovement.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-1deffdb79f99d8dda0a515bba9bddb8911313c80 | vaultflow_backend/app/Enums/DocumentStatus.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-4caf3e9f1bbc325d6033b31fcd13441e024e6b31 | vaultflow_backend/app/Http/Controllers/Api/V1/DocumentController.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-2dda105793be9f439fb400527213ac1cda3aefd9 | vaultflow_backend/app/Http/Controllers/Api/V1/PayslipController.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-0963df1224a291bce2bae754c02136edb85cf7f6 | vaultflow_backend/app/Http/Middleware/PrivateDocumentResponse.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-ccb50a0c41867c169f2e001bd83073f981898390 | vaultflow_backend/app/Http/Requests/Payslips/StorePayslipRequest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-605a77ee0a5e1251c00a5d06d3091466ced304aa | vaultflow_backend/app/Models/DocumentExtraction.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-af363a698a25efde607150a326860fa38d19409a | vaultflow_backend/app/Models/DocumentReview.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-d786b79ef746843e84d3e0bf64eb3a313d84055b | vaultflow_backend/app/Models/Payslip.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-74d33d80e2d4dac91692a6c9c48b91df07718a76 | vaultflow_backend/app/Providers/AppServiceProvider.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-a1cada476885d4897cba30051a73a26cd7df0ef9 | vaultflow_backend/app/Services/Documents/BancoPostaPositionedLayout.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-c1194934f4f45a3cf11d3b6b11ca76ac3a09bb9b | vaultflow_backend/app/Services/Documents/BancoPostaStatementParser.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-3dff88e0b9c7dea7c5a6408d2f4232c040be29b7 | vaultflow_backend/app/Services/Documents/BoundedDocumentProcess.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-5d9478029198bffb349086e0ee1e882c5dd0120c | vaultflow_backend/app/Services/Documents/CustodyReviewValidator.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-df2f548e318e6fc7217e3155f7a5c754d1739641 | vaultflow_backend/app/Services/Documents/DelimitedStatementParser.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-901782ad7096e4e59914b675493a709ba58ff983 | vaultflow_backend/app/Services/Documents/DocumentClassificationService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-eab382661de996522f28d74411901bca0fffa791 | vaultflow_backend/app/Services/Documents/DocumentCorrectionValidator.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-447b68d7c16fe1705b42d21574d318c3c4e34fa1 | vaultflow_backend/app/Services/Documents/DocumentIngestionService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-5fc6cdf7591759724571ccf5f0f5c2b91bec9373 | vaultflow_backend/app/Services/Documents/DocumentLifecycleService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-15b32613145c50b62c335ee4e188a3214ad17e01 | vaultflow_backend/app/Services/Documents/DocumentParserRegistry.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-59aefb67f138587845d11f505c22834b2104d62d | vaultflow_backend/app/Services/Documents/DocumentProcessingService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-db48b5e502bc754aa823cab8709296f3b01754c0 | vaultflow_backend/app/Services/Documents/DocumentRecoveryService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-133b8ca85b988a71ab82666eddcf0a8c7c5d32d5 | vaultflow_backend/app/Services/Documents/DocumentRetentionService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-b79d543e24094dd9fa770c322ada71bdb790aa52 | vaultflow_backend/app/Services/Documents/DocumentReviewService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-2482f739b233ad4159917e8f4ac437cfe72b2503 | vaultflow_backend/app/Services/Documents/DocumentTypeDetector.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-216184582e28f5091af131a98e34c3810f780ef4 | vaultflow_backend/app/Services/Documents/LabelledCorrectionValidator.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-b93faaeda112cc84e98dba6054f7bb05d6d4668c | vaultflow_backend/app/Services/Documents/LabelledFinancialDocumentParser.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-568ff181f64139af3cb1f01224e2ce86199b4e5c | vaultflow_backend/app/Services/Documents/LocalPdfOcrFallback.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-82fae99ea30ac3eb2b6de8d134118ecdf01a4bbb | vaultflow_backend/app/Services/Documents/OcrEvidence.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-5bd1240f290d5a2b80a1dbdb3c8213f3d715790a | vaultflow_backend/app/Services/Documents/PayslipDocumentParser.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-834e31f1fa0fcbdffc176e17a71adb233cb92ad0 | vaultflow_backend/app/Services/Documents/PdfLayoutRows.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-620297cadff090b0f1f3002a6df42a3346c8a7ab | vaultflow_backend/app/Services/Documents/PopplerPdfExtractor.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-009aea1bd40068d08ae51c7cf07e411568242efa | vaultflow_backend/app/Services/Documents/StatementCorrectionValidator.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-82b6cf1775a071b6a932885aed6e5e82b6fb80b3 | vaultflow_backend/app/Services/Documents/StatementValidator.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-04273686c9ec1903a13cbcd55af82c7e42b0c53e | vaultflow_backend/app/Services/Documents/TesseractOcrProvider.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-fe2e1a8927814bd34d4e08cddab97d59bba34ca4 | vaultflow_backend/app/Services/Documents/TradeRepublicCustodyLayout.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-cae886819b34c412758914ad9baacede37f247ea | vaultflow_backend/app/Services/Documents/TradeRepublicPositionedLayout.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-eba07db2658f9ce276a1ceaec7548ee81f2058be | vaultflow_backend/app/Services/Documents/TradeRepublicStatementParser.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-5a320252e59baf9746ed5d47fc56d2294511532a | vaultflow_backend/app/Services/Payslips/PayslipExtractionService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-bd4396cecc405a1118d0de7d7089258d1ff8b2ad | vaultflow_backend/app/Services/Payslips/PayslipService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-d994e211029abf6a95b16351dec8984b5065f9ad | vaultflow_backend/app/Services/Payslips/PdfTextExtractionService.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-b08c9e339bde242b4d3c7ac55cc8035236a1de32 | vaultflow_backend/app/Services/Payslips/ReviewedPayslipImportService.php | features/backend-development | NEW_SELECTED_BLOB | REC |
| B-3ddaa0f19772fe0caae3590cdc2b507177a87e1d | vaultflow_backend/bootstrap/app.php | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-8a55dbf9599b8f71a0d2b9d29b86743f1328377f | vaultflow_backend/compose.yaml | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-9d4605d9e49c5bbe6073a4d3f210b835b1f67330 | vaultflow_backend/composer.json | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-3438a2ff3f2fe0fac098fd8883ff67b24ad51100 | vaultflow_backend/composer.lock | features/backend-development, features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-9575be506c8b007fa8aed49e06a4c2d2786f2499 | vaultflow_backend/config/database.php | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-51b9d50312083198bc05ad09aa3565efe29d150c | vaultflow_backend/database/migrations/2026_11_29_190200_create_document_extractions_table.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-2d0b1f781a1dfc8b49d48b0c4bd233ce794ed9de | vaultflow_backend/database/migrations/2026_11_29_190300_add_document_processing_metadata.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-1b89935ae136bc9afdf56c2bce5871e3aff9c8e6 | vaultflow_backend/database/migrations/2026_11_29_190400_create_document_classifications_table.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-f33a1af1341cc2cb7e76da28bd69d087e697ed79 | vaultflow_backend/database/migrations/2026_11_29_190500_link_payslips_to_reviewed_documents.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-9120dd0037b638d102a590be574b59e72a4607a5 | vaultflow_backend/docker/create-testing-database.sql | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-a7ef5a4a82c0c53612ad37bc385a584b056380cc | vaultflow_backend/docker/document-sandbox-smoke.php | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | DOC |
| B-2afd414e13b922386c4d7d88bf1d7773900019ce | vaultflow_backend/docker/document-sandbox.c | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | DOC |
| B-080f9078281913a14c90e6f187dd4f2712387c0f | vaultflow_backend/phpunit.xml | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d87482ff1dc652332caf164e7d4593bf3eff43f0 | vaultflow_backend/routes/api.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-c9009f2d918100a921baaea86d32569d61aa21d2 | vaultflow_backend/routes/api/v1/documents.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-26eb80bc939506d1d8ef676dc58ce36d4da4e0db | vaultflow_backend/routes/api/v1/payslips.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-6647981095de9270f38bec195837c4531ca38500 | vaultflow_backend/routes/console.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-97bcc4595e83fa587796c4d559dabe1d7e3c3e77 | vaultflow_backend/tests/Feature/AIPrivacyTest.php | features/backend-development | NEW_SELECTED_BLOB | AI |
| B-6b171c7197f737bf318b1befef9b906b07af4939 | vaultflow_backend/tests/Feature/CustodyReviewTest.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-34d1d0c50c1c2ecc977ae794f3db4316ed7075b2 | vaultflow_backend/tests/Feature/DocumentApiTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-600bd50329d1196fbc91a1a6111d17b1dd664b29 | vaultflow_backend/tests/Feature/DocumentClassificationTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-bf4f08a9e2edf5b3f75b260c6913fd308c166d9b | vaultflow_backend/tests/Feature/DocumentDeduplicationConcurrencyTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-3a197d79140d0fa33f773cbecdeaf2162f69fa69 | vaultflow_backend/tests/Feature/DocumentIntakeAcceptanceTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-beb4acd1df1820927336197449839773219f2329 | vaultflow_backend/tests/Feature/DocumentLifecycleTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-9e8f72ba1204dc711293dea61b57a3fbccc754df | vaultflow_backend/tests/Feature/DocumentOcrIntegrationTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-28ce680efa54bbb61d894aa977af62a1c50e9d21 | vaultflow_backend/tests/Feature/DocumentParserRegistryIntegrationTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-ebf5a0a626dc6777e6b72a87b539c94c543c91f0 | vaultflow_backend/tests/Feature/DocumentPdfIntegrationTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-99551d9204fda75d86ac762a02d4892102bd58fb | vaultflow_backend/tests/Feature/DocumentRecoveryCommandTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-3239d4f9fa4003a98d539fc27d31116e16a2aad0 | vaultflow_backend/tests/Feature/DocumentRegistryAcceptanceTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-531311fedea0830518dbc89d4454545bc83cca90 | vaultflow_backend/tests/Feature/DocumentRetryLimitTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-a60ebb4e8de09d6ebf75c8a83d57231cbbc520e4 | vaultflow_backend/tests/Feature/DocumentReviewHistoryTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-ddcb95bd3c8ffcb1f49968a9e0e3efa367c437ca | vaultflow_backend/tests/Feature/DocumentReviewWorkflowTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-42ed86cb647812be8cab6db7945a11cb4b82741e | vaultflow_backend/tests/Feature/DocumentTypedReviewTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-1715c3dd9b3b299df6543abc04964640a35db5a2 | vaultflow_backend/tests/Feature/LabelledDocumentReviewTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-6f3f54377d3f5a46c12524fda3a2bd165813f8f0 | vaultflow_backend/tests/Feature/PayslipUploadTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-f151ef8480cb165d91368f6186a82730b75d4553 | vaultflow_backend/tests/Feature/ReviewedPayslipImportTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-25204041bfd1552b281a599c14df438d59bcffd1 | vaultflow_backend/tests/Feature/StatementCorrectionReviewTest.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-c8b792f3086016163d429b1f06757ace90a00428 | vaultflow_backend/tests/Support/concurrent_document_upload.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-3c343da49d84b724c1a42fbd2df16da4e8e258c5 | vaultflow_backend/tests/Support/document-resource-probe.c | features/backend-development | ADDITIONAL_SOURCE_CANDIDATE | DOC |
| B-8be765259832ef3629ff439b298c57d92b1bd66a | vaultflow_backend/tests/TestCase.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-ba89746c67202cb4f38e9c98f5dcfb422d5eb3c4 | vaultflow_backend/tests/Unit/BancoPostaPositionedTest.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-45bacad5323a92ed026ea12f1f14086d4cadc6fa | vaultflow_backend/tests/Unit/DocumentProcessResourceTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-61cf07eed1554036c511cf1ce7581eb79508a3fd | vaultflow_backend/tests/Unit/DocumentTypeDetectorTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-d04fc888ae8987d4254c644c37e5c6bc31304411 | vaultflow_backend/tests/Unit/LabelledCorrectionValidatorTest.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-81316c933867112700176afb2ae2c4d623925490 | vaultflow_backend/tests/Unit/LabelledFinancialDocumentParserTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-dc1db0f6edc61f4e8ec0fbafc36e79c4493018d4 | vaultflow_backend/tests/Unit/LocalOcrTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-0d7b7f2aef4cf6e3c05ff1f924615fdb1f7ca26a | vaultflow_backend/tests/Unit/PayslipDocumentParserTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-9e5baa9f6eab917e19aa20762ce8d2eebbb284e2 | vaultflow_backend/tests/Unit/PopplerPdfExtractorTest.php | features/backend-development | NEW_SELECTED_BLOB | DOC |
| B-c9496a8ae2e0f1f2402dc675cd67149d442e875d | vaultflow_backend/tests/Unit/StatementValidatorTest.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-3cbebf6dd4c9f7fa18bb911767a8ac2caa6caa45 | vaultflow_backend/tests/Unit/TradeRepublicCustodyLayoutTest.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-311039db384dbee43ece1add7602b167bf39b0da | vaultflow_backend/tests/Unit/TradeRepublicPositionedTest.php | features/backend-development | NEW_SELECTED_BLOB | X |
| B-37c63f61ec0350508335e56094459d68cb881568 | .github/workflows/backend-ci.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-01ae08d63105f31e8e793b516fef856c51e87eb8 | .github/workflows/backend-privacy-audit.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-25fa7c398362b262e3604102d090fa3815135dc4 | .github/workflows/backend-resolve.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-f8e8ce0ddfc51db50eb2115e873780903b779ecc | .github/workflows/binary-retention-inventory.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-2f459c4c0eccf266b9779f61034c18d7f4ce588b | .github/workflows/confidential-content-audit.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-4fa0222f99e77977d8e78239f42e8340c62f47a2 | .github/workflows/privacy-prevention.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-cd5f06b8bb80d31e39e6d6e4160590e679e614de | .github/workflows/retained-asset-review.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | MARK |
| B-5365a9165a92d54de29789a32c27f78c6af99eb5 | .github/workflows/security-rehearsal.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | AUTH |
| B-aa10fcd859a0955ae97180667dff45e4c6e1a126 | .github/workflows/selective-rehearsal.yml | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-d264e6c3d96ea032be1f6790c10007c10ef7904f | AGENTS.md | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | X |
| B-42fb2485c5ff18c31efb003b41be9c94100c5d71 | vaultflow_backend/bootstrap/app.php | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-a80cd6dd2a2cda89b3642e2326449923a9189738 | vaultflow_backend/composer.json | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | OPS |
| B-805cb2e1787227a2e84bd7ae01bf55207a54577c | vaultflow_backend/config/reverb.php | features/security-remediation | ADDITIONAL_SOURCE_CANDIDATE | ALERT |
| B-e98b9e56b483f466fcbe3d92508a9a3cfe9dac41 | vaultflow_backend/tests/Feature/ReverbAuthorizationTest.php | features/security-remediation | NEW_SELECTED_BLOB | AUTH |
| B-e24e717920ee2fd6ded648e9c5ded78ed3f40276 | vaultflow_backend/tests/Feature/ReverbHttpAuthorizationTest.php | features/security-remediation | NEW_SELECTED_BLOB | AUTH |
| B-78190cd008d248c34288c57f90f3f4d728c52b71 | vaultflow_backend/tests/Unit/ReverbConfigurationTest.php | features/security-remediation | NEW_SELECTED_BLOB | AUTH |

## Monolith symbol residuals

Pinned source le_mie_finanze/app/index.html at e74ea0b34fc29bbdd104f487553561bd1290413c, blob 3ae108a72d2bf4b0cd4589c89771e352304803b0. All rows CRITICAL conservatively; reason: incomplete body, exact policy, formula or callback verification. Destination from rule phase (package mapping CANONICAL_BACKLOG.md); lead of each listed phase plus P0.11 coordinator; review before affected package acceptance, with exact inputs/outputs, units, invariants, errors and synthetic boundary cases. P1 deltas only by dedicated owner. 40 excluded declaration locators remain in LMF_SYMBOL_COVERAGE.md; no promotion of partial symbols. Duplicate name parse accounts for 315 occurrences/314 names, not a syntax-aware parser result. Additional non-declaration objects LMF-OBJ-001, LMF-OBJ-002, LMF-OBJ-003, LMF-OBJ-004, LMF-OBJ-005, LMF-OBJ-006, LMF-OBJ-007, LMF-OBJ-008, LMF-OBJ-009, LMF-OBJ-010, LMF-OBJ-011, LMF-OBJ-012, LMF-OBJ-013, LMF-OBJ-014, LMF-OBJ-015 remain CRITICAL, assigned per linked rule in LMF_SYMBOL_COVERAGE.md to P2–P5 (and P1 owner when applicable); review source ranges, callbacks and tests before relevant package. Unindexed arrow functions and handlers: VAR gate with same pinned source and mandatory P2 intake triage, no unbounded deferral. No source body or private values retained.

| Locator ID | Symbol / line | Rule hints | Destination phases |
|---|---|---|---|
| LMF-SRC-001 | parseIt:985 | LMF-02 | | P1 |
| LMF-SRC-005 | cleanObs:1126 | LMF-06 | | P2 |
| LMF-SRC-009 | catFromName:1175 | BR-09 | | P4 |
| LMF-SRC-010 | cleanAsset:1176 | BR-09/LMF-06 | | P2/P4 |
| LMF-SRC-011 | migrate:1186 | BR-02/LMF-06/LMF-17 | | P2/P3/P5 |
| LMF-SRC-012 | defLink:1235 | LMF-06 | | P2 |
| LMF-SRC-013 | toV10:1243 | LMF-06/LMF-12 | | P2/P3 |
| LMF-SRC-014 | loadInitial:1284 | BR-20/LMF-06 | | P2/P5 |
| LMF-SRC-015 | saveMkt:1303 | LMF-14 | | P4 |
| LMF-SRC-016 | snap:1305 | BR-11/LMF-16 | | P3/P4 |
| LMF-SRC-017 | persist:1312 | BR-20/LMF-06 | | P2/P5 |
| LMF-SRC-018 | exportState:1318 | LMF-18/PL-01 | | P5 |
| LMF-SRC-019 | totals:1323 | LMF-16 | | P4 |
| LMF-SRC-020 | prevSnap:1334 | BR-11 | | P3 |
| LMF-SRC-021 | pacStats:1335 | LMF-15 | | P4 |
| LMF-SRC-022 | nextPac:1343 | LMF-15 | | P4 |
| LMF-SRC-023 | next15:1348 | LMF-15 | | P4 |
| LMF-SRC-024 | liveDD:1349 | LMF-14 | | P4 |
| LMF-SRC-025 | effDD:1350 | LMF-15 | | P4 |
| LMF-SRC-026 | triggerState:1352 | LMF-15 | | P4 |
| LMF-SRC-027 | carIdx:1358 | LMF-16 | | P4 |
| LMF-SRC-028 | simulate:1359 | LMF-16 | | P4 |
| LMF-SRC-029 | projectAll:1364 | LMF-16 | | P4 |
| LMF-SRC-036 | lines:1476 | DOC-01 | | P1 |
| LMF-SRC-037 | clean:1483 | DOC-05 | | P1 |
| LMF-SRC-038 | parse:1499 | DOC-02 | | P1 |
| LMF-SRC-039 | hash:1544 | DOC-05 | | P1 |
| LMF-SRC-040 | categorize:1569 | DOC-06 | | P3 |
| LMF-SRC-041 | plans:1576 | DOC-06/LMF-11 | | P3 |
| LMF-SRC-042 | pages:1594 | DOC-01 | | P1 |
| LMF-SRC-043 | cat:1609 | DOC-04 | | P1 |
| LMF-SRC-044 | trade:1623 | DOC-04 | | P1 |
| LMF-SRC-045 | parse:1629 | DOC-03 | | P1 |
| LMF-SRC-046 | srcDesc:1713 | LMF-06 | | P2 |
| LMF-SRC-047 | fc:1731 | LMF-06 | | P2 |
| LMF-SRC-048 | movTrade:1751 | DOC-04 | | P1 |
| LMF-SRC-049 | cleanImp:1755 | DOC-05/LMF-07 | | P1/P3 |
| LMF-SRC-050 | cleanBusta:1771 | LMF-03/DOC-07 | | P1 |
| LMF-SRC-051 | persistImp:1784 | DOC-05/LMF-06 | | P1/P2 |
| LMF-SRC-052 | saveImpFolder:1789 | PL-01/DOC-05 | | P1/P5 |
| LMF-SRC-053 | loadImpFolder:1796 | BR-20/DOC-05 | | P1/P5 |
| LMF-SRC-054 | mergeStmts:1806 | DOC-05 | | P1 |
| LMF-SRC-055 | movs:1815 | LMF-07 | | P3 |
| LMF-SRC-056 | fullMonths:1829 | LMF-05 | | P2 |
| LMF-SRC-057 | monthStats:1841 | LMF-07/08 | | P3 |
| LMF-SRC-058 | trHoldings:1872 | DOC-04 | | P1 |
| LMF-SRC-059 | quoteEur:1881 | LMF-14 | | P4 |
| LMF-SRC-060 | reg:1882 | DOC-08/LMF-06 | | P2 |
| LMF-SRC-061 | qtyOf:1933 | LMF-06/LMF-14 | | P2/P4 |
| LMF-SRC-062 | bindAssets:1935 | LMF-06 | | P2 |
| LMF-SRC-063 | incObs:1938 | DOC-08/LMF-04/LMF-06 | | P2 |
| LMF-SRC-064 | reliab:1958 | LMF-06 | | P2 |
| LMF-SRC-065 | regTodo:1965 | LMF-06/LMF-17 | | P2/P5 |
| LMF-SRC-066 | addObservation:1975 | LMF-06 | | P2 |
| LMF-SRC-067 | confirmValue:1984 | LMF-06 | | P2 |
| LMF-SRC-068 | useVerified:1985 | LMF-06 | | P2 |
| LMF-SRC-069 | linkSource:1986 | LMF-06 | | P2 |
| LMF-SRC-070 | openSourceDetail:1989 | LMF-06 | | P2 |
| LMF-SRC-071 | regSnap:1993 | LMF-06/DOC-08 | | P2 |
| LMF-SRC-072 | chgBegin:2001 | LMF-06 | | P2 |
| LMF-SRC-073 | chgEnd:2002 | LMF-06 | | P2 |
| LMF-SRC-074 | compFromDesc:2019 | LMF-04 | | P2 |
| LMF-SRC-075 | stipList:2025 | LMF-04/LMF-09 | | P2/P3 |
| LMF-SRC-076 | salary:2037 | LMF-09 | | P3 |
| LMF-SRC-077 | salaryLate:2057 | LMF-09/LMF-17 | | P3/P5 |
| LMF-SRC-078 | dataEnd:2063 | LMF-05 | | P2 |
| LMF-SRC-079 | incomeCal:2064 | LMF-09 | | P3 |
| LMF-SRC-080 | protocol:2077 | LMF-10 | | P3 |
| LMF-SRC-081 | measuredSaving:2084 | LMF-08 | | P3 |
| LMF-SRC-082 | docPeriod:2107 | DOC-07 | | P1 |
| LMF-SRC-083 | periodBlock:2119 | DOC-07/LMF-05 | | P1/P2 |
| LMF-SRC-084 | explicitComp:2128 | LMF-04 | | P2 |
| LMF-SRC-085 | payMatch:2131 | DOC-09 | | P2 |
| LMF-SRC-086 | reconRow:2145 | DOC-09 | | P2 |
| LMF-SRC-087 | reconAll:2162 | DOC-09 | | P2 |
| LMF-SRC-088 | invciv:2168 | LMF-09/LMF-05 | | P2/P3 |
| LMF-SRC-089 | bpGaps:2174 | LMF-05 | | P2 |
| LMF-SRC-090 | confirmBusta:2181 | LMF-03 | | P1 |
| LMF-SRC-091 | addScript:2189 | LMF-01 | | P1 |
| LMF-SRC-092 | pdfLib:2190 | LMF-01 | | P1 |
| LMF-SRC-093 | openPdf:2200 | LMF-01 | | P1 |
| LMF-SRC-094 | b64bytes:2201 | LMF-01 | | P1 |
| LMF-SRC-095 | deskBytes:2202 | LMF-01 | | P1 |
| LMF-SRC-096 | sampleLimits:2209 | LMF-19 | | P5 |
| LMF-SRC-097 | importBP:2216 | DOC-05 | | P1 |
| LMF-SRC-098 | importTR:2233 | DOC-05 | | P1 |
| LMF-SRC-099 | renderPdfImages:2257 | DOC-07 | | P1 |
| LMF-SRC-100 | validateBusta:2267 | DOC-07 | | P1 |
| LMF-SRC-101 | importBusta:2281 | DOC-07 | | P1 |
| LMF-SRC-102 | aiCategorize:2304 | LMF-07 | | P3 |
| LMF-SRC-103 | vCash:2329 | LMF-08 | | P3 |
| LMF-SRC-104 | docCoverage:2373 | LMF-05 | | P2 |
| LMF-SRC-105 | covBox:2375 | LMF-05 | | P2 |
| LMF-SRC-106 | c1Box:2383 | LMF-07 | | P3 |
| LMF-SRC-107 | merchant:2410 | LMF-07 | | P3 |
| LMF-SRC-108 | c2Box:2419 | LMF-10 | | P3 |
| LMF-SRC-109 | c3Box:2431 | LMF-11 | | P3 |
| LMF-SRC-110 | c6Box:2441 | LMF-08 | | P3 |
| LMF-SRC-111 | mvBox:2449 | LMF-07 | | P3 |
| LMF-SRC-112 | mvListHtml:2462 | LMF-07 | | P3 |
| LMF-SRC-113 | salChart:2473 | LMF-09 | | P3 |
| LMF-SRC-114 | rateChart:2480 | LMF-08 | | P3 |
| LMF-SRC-115 | bustaFromForm:2491 | LMF-03/DOC-07 | | P1 |
| LMF-SRC-116 | recDetail:2503 | LMF-04/DOC-09 | | P2 |
| LMF-SRC-117 | recBox:2521 | LMF-04/DOC-09 | | P2 |
| LMF-SRC-118 | merchKey:2584 | LMF-11 | | P3 |
| LMF-SRC-119 | subs:2589 | LMF-11 | | P3 |
| LMF-SRC-120 | cashWeeks:2611 | LMF-11 | | P3 |
| LMF-SRC-121 | carFund:2624 | LMF-16 | | P4 |
| LMF-SRC-122 | credStats:2633 | LMF-12 | | P3 |
| LMF-SRC-123 | interest:2636 | LMF-12 | | P3 |
| LMF-SRC-124 | leave:2649 | LMF-13 | | P3 |
| LMF-SRC-125 | newPlans:2659 | LMF-11/17 | | P3 |
| LMF-SRC-126 | payday:2662 | LMF-09/10/17 | | P3 |
| LMF-SRC-127 | docKind:2737 | LMF-01 | | P1 |
| LMF-SRC-128 | docStatus:2741 | LMF-01 | | P1 |
| LMF-SRC-129 | docDetect:2750 | LMF-01 | | P1 |
| LMF-SRC-130 | docImport:2758 | LMF-01 | | P1 |
| LMF-SRC-131 | regLoadLocal:2772 | LMF-01 | | P1 |
| LMF-SRC-132 | regLoad:2774 | LMF-01/BR-20 | | P1/P5 |
| LMF-SRC-133 | regSave:2775 | LMF-01 | | P1 |
| LMF-SRC-134 | regMark:2781 | LMF-01/DOC-05 | | P1 |
| LMF-SRC-135 | scanDocs:2782 | LMF-01 | | P1 |
| LMF-SRC-136 | e1Months:2813 | LMF-18 | | P5 |
| LMF-SRC-137 | askTools:2825 | LMF-19 | | P5 |
| LMF-SRC-138 | askSend:2853 | LMF-19 | | P5 |
| LMF-SRC-139 | todoBox:2882 | LMF-17 | | P5 |
| LMF-SRC-140 | vAlerts:2888 | LMF-17 | | P5 |
| LMF-SRC-141 | sheetHtml:2901 | LMF-17 | | P5 |
| LMF-SRC-144 | sheetBind:2934 | PL-01 | | P5 |
| LMF-SRC-145 | ntfList:2941 | LMF-17/MOB-10 | | P5 |
| LMF-SRC-146 | payBox:2944 | LMF-10 | | P3 |
| LMF-SRC-147 | leaveBox:2953 | LMF-13 | | P3 |
| LMF-SRC-148 | subsBox:2969 | LMF-11 | | P3 |
| LMF-SRC-149 | cashBox:2983 | LMF-10 | | P3 |
| LMF-SRC-150 | carBox:2996 | LMF-16 | | P4 |
| LMF-SRC-151 | d4Box:3011 | LMF-12 | | P3 |
| LMF-SRC-152 | credBox:3023 | LMF-12 | | P3 |
| LMF-SRC-153 | scanBox:3043 | LMF-01 | | P1 |
| LMF-SRC-154 | bustaReview:3060 | LMF-03/DOC-07 | | P1 |
| LMF-SRC-155 | importBox:3079 | LMF-01 | | P1 |
| LMF-SRC-156 | archiveBox:3087 | LMF-01 | | P1 |
| LMF-SRC-157 | reportBox:3101 | LMF-18 | | P5 |
| LMF-SRC-158 | filesBox:3111 | LMF-18 | | P5 |
| LMF-SRC-159 | dataBox:3122 | LMF-18 | | P5 |
| LMF-SRC-160 | chgLink:3138 | LMF-06 | | P2 |
| LMF-SRC-161 | vDocs:3140 | LMF-18 | | P5 |
| LMF-SRC-162 | vChat:3148 | LMF-19 | | P5 |
| LMF-SRC-163 | askBox:3153 | LMF-19 | | P5 |
| LMF-SRC-166 | credEdit:3178 | LMF-12 | | P3 |
| LMF-SRC-169 | go:3243 | PL-01 | | P5 |
| LMF-SRC-173 | applyView:3277 | PL-01 | | P5 |
| LMF-SRC-177 | cfgSummary:3312 | PL-01 | | P5 |
| LMF-SRC-180 | render:3329 | PL-01 | | P5 |
| LMF-SRC-183 | crossDate:3359 | LMF-16 | | P4 |
| LMF-SRC-184 | vHome:3360 | LMF-16 | | P4 |
| LMF-SRC-185 | roadNotes:3424 | LMF-16 | | P4 |
| LMF-SRC-186 | drawRoad:3430 | LMF-16 | | P4 |
| LMF-SRC-187 | goalsHtml:3454 | LMF-16 | | P4 |
| LMF-SRC-188 | nextPacHtml:3478 | LMF-15 | | P4 |
| LMF-SRC-189 | histData:3489 | BR-11 | | P3 |
| LMF-SRC-190 | histChart:3493 | BR-11 | | P3 |
| LMF-SRC-191 | xetraState:3506 | LMF-14 | | P4 |
| LMF-SRC-192 | srcLine:3514 | LMF-14 | | P4 |
| LMF-SRC-193 | vInv:3520 | LMF-15 | | P4 |
| LMF-SRC-194 | vMkt:3525 | LMF-14 | | P4 |
| LMF-SRC-195 | etfCard:3545 | LMF-14 | | P4 |
| LMF-SRC-196 | ddBlock:3572 | LMF-14 | | P4 |
| LMF-SRC-197 | sparkChart:3577 | LMF-14 | | P4 |
| LMF-SRC-198 | trigBox:3588 | LMF-15 | | P4 |
| LMF-SRC-199 | budgetBox:3600 | LMF-15 | | P4 |
| LMF-SRC-200 | vPac:3631 | LMF-15 | | P4 |
| LMF-SRC-201 | pacBars:3694 | LMF-15 | | P4 |
| LMF-SRC-203 | vGoal:3735 | LMF-16 | | P4 |
| LMF-SRC-204 | savePanel:3771 | LMF-16 | | P4 |
| LMF-SRC-205 | paintGoal:3785 | LMF-16 | | P4 |
| LMF-SRC-206 | syncText:3813 | PL-01 | | P5 |
| LMF-SRC-207 | sanitize:3818 | PL-01/BR-09 | | P4/P5 |
| LMF-SRC-208 | setPath:3827 | PL-01/BR-09 | | P4/P5 |
| LMF-SRC-209 | onBind:3834 | BR-09/LMF-16 | | P4 |
| LMF-SRC-210 | onSlider:3855 | LMF-16 | | P4 |
| LMF-SRC-211 | routeClick:3862 | PL-01 | | P5 |
| LMF-SRC-212 | bindEvents:3868 | LMF-07/10/15/17 | | P3 |
| LMF-SRC-216 | receiptRata:3953 | LMF-15 | | P4 |
| LMF-SRC-217 | relBar:4075 | LMF-06 | | P2 |
| LMF-SRC-218 | relBox:4080 | LMF-06 | | P2 |
| LMF-SRC-219 | chgBox:4086 | LMF-06 | | P2 |
| LMF-SRC-220 | obsTable:4098 | LMF-06 | | P2 |
| LMF-SRC-221 | updForm:4104 | LMF-06 | | P2 |
| LMF-SRC-222 | voceDetail:4113 | LMF-06/LMF-14 | | P2/P4 |
| LMF-SRC-223 | sumLine:4144 | BR-11 | | P3 |
| LMF-SRC-224 | vFonti:4145 | LMF-06 | | P2 |
| LMF-SRC-225 | lvLegend:4184 | LMF-06 | | P2 |
| LMF-SRC-226 | voceEdit:4186 | LMF-06 | | P2 |
| LMF-SRC-227 | fonteSubmit:4210 | LMF-06 | | P2 |
| LMF-SRC-228 | normPerm:4225 | PL-01 | | P5 |
| LMF-SRC-229 | sh:4232 | PL-01 | | P5 |
| LMF-SRC-230 | resolveFolder:4233 | PL-01 | | P5 |
| LMF-SRC-231 | curlErr:4243 | LMF-14 | | P4 |
| LMF-SRC-232 | curlJSON:4244 | LMF-14 | | P4 |
| LMF-SRC-233 | cached:4252 | LMF-14 | | P4 |
| LMF-SRC-234 | tgNum:4259 | LMF-14 | | P4 |
| LMF-SRC-235 | fetchYahoo:4261 | LMF-14 | | P4 |
| LMF-SRC-236 | fetchTradegate:4274 | LMF-14 | | P4 |
| LMF-SRC-237 | fetchTwelve:4282 | LMF-14 | | P4 |
| LMF-SRC-238 | fetchFx:4289 | LMF-14 | | P4 |
| LMF-SRC-239 | toEur:4290 | LMF-14 | | P4 |
| LMF-SRC-240 | getQuote:4291 | LMF-14 | | P4 |
| LMF-SRC-241 | applyQuotes:4303 | LMF-14 | | P4 |
| LMF-SRC-242 | refreshMarket:4304 | LMF-14 | | P4 |
| LMF-SRC-243 | parseCSV:4321 | BR-11 | | P3 |
| LMF-SRC-244 | loadFolder:4325 | BR-20/PL-01 | | P5 |
| LMF-SRC-245 | listReports:4338 | LMF-18 | | P5 |
| LMF-SRC-246 | writeObsFile:4353 | LMF-06 | | P2 |
| LMF-SRC-247 | loadObsFile:4365 | LMF-06/BR-20 | | P2/P5 |
| LMF-SRC-248 | writeHist:4370 | BR-11/LMF-16 | | P3/P4 |
| LMF-SRC-249 | saveFolder:4376 | PL-01/LMF-18 | | P5 |
| LMF-SRC-250 | saveFolderSoon:4390 | PL-01 | | P5 |
| LMF-SRC-253 | updateDesk:4408 | PL-01 | | P5 |
| LMF-SRC-254 | notify:4417 | LMF-17 | | P5 |
| LMF-SRC-255 | checkNotify:4418 | LMF-17 | | P5 |
| LMF-SRC-256 | cfgSteps:4435 | PL-01 | | P5 |
| LMF-SRC-258 | cfSum:4454 | PL-01 | | P5 |
| LMF-SRC-260 | cfTestTable:4460 | PL-01 | | P5 |
| LMF-SRC-261 | cfgHtml:4471 | PL-01 | | P5 |
| LMF-SRC-265 | cfgOpen:4552 | PL-01 | | P5 |
| LMF-SRC-267 | cfgClose:4565 | PL-01 | | P5 |
| LMF-SRC-268 | rpOpts:4617 | LMF-18 | | P5 |
| LMF-SRC-269 | rpKeep:4630 | LMF-18 | | P5 |
| LMF-SRC-270 | rpPeriod:4639 | LMF-18 | | P5 |
| LMF-SRC-271 | rpBars:4648 | LMF-18 | | P5 |
| LMF-SRC-272 | rpLines:4663 | LMF-18 | | P5 |
| LMF-SRC-273 | rpProg:4676 | LMF-18 | | P5 |
| LMF-SRC-274 | goalStatus:4685 | LMF-16/18 | | P4 |
| LMF-SRC-275 | rpSecPat:4700 | LMF-18 | | P5 |
| LMF-SRC-276 | rpSecObj:4725 | LMF-18 | | P5 |
| LMF-SRC-277 | rpSecPac:4736 | LMF-18 | | P5 |
| LMF-SRC-278 | rpSecMkt:4751 | LMF-18 | | P5 |
| LMF-SRC-279 | rpSecInc:4762 | LMF-18 | | P5 |
| LMF-SRC-280 | rpSecExp:4792 | LMF-18 | | P5 |
| LMF-SRC-281 | rpSecSav:4835 | LMF-18 | | P5 |
| LMF-SRC-282 | rpSecCar:4851 | LMF-18 | | P5 |
| LMF-SRC-283 | rpSecCred:4858 | LMF-18 | | P5 |
| LMF-SRC-284 | rpSecInt:4864 | LMF-18 | | P5 |
| LMF-SRC-285 | rpSecPay:4871 | LMF-18 | | P5 |
| LMF-SRC-286 | rpSecMov:4876 | LMF-18 | | P5 |
| LMF-SRC-287 | rpModel:4885 | LMF-18 | | P5 |
| LMF-SRC-288 | rpTag:4924 | LMF-18 | | P5 |
| LMF-SRC-289 | rpCellH:4925 | LMF-18 | | P5 |
| LMF-SRC-290 | rpBlockH:4926 | LMF-18 | | P5 |
| LMF-SRC-291 | rpBody:4939 | LMF-18 | | P5 |
| LMF-SRC-292 | rpDoc:4951 | LMF-18 | | P5 |
| LMF-SRC-293 | rpMd:4957 | LMF-18 | | P5 |
| LMF-SRC-294 | rpTables:4982 | LMF-18 | | P5 |
| LMF-SRC-295 | rpJson:5000 | LMF-18 | | P5 |
| LMF-SRC-296 | crc32:5010 | LMF-18 | | P5 |
| LMF-SRC-297 | zipStore:5011 | LMF-18 | | P5 |
| LMF-SRC-298 | u8b64:5029 | LMF-18 | | P5 |
| LMF-SRC-299 | rpFile:5031 | LMF-18 | | P5 |
| LMF-SRC-300 | rpStep:5052 | LMF-18 | | P5 |
| LMF-SRC-301 | rpHtml:5055 | LMF-18 | | P5 |
| LMF-SRC-302 | rpPaint:5103 | LMF-18 | | P5 |
| LMF-SRC-303 | rpOpen:5108 | LMF-18 | | P5 |
| LMF-SRC-304 | rpClose:5116 | LMF-18 | | P5 |
| LMF-SRC-305 | rpMsg:5121 | LMF-18 | | P5 |
| LMF-SRC-306 | rpUnprint:5122 | LMF-18 | | P5 |
| LMF-SRC-307 | rpCssOnce:5123 | LMF-18 | | P5 |
| LMF-SRC-308 | rpDownload:5124 | LMF-18 | | P5 |
| LMF-SRC-309 | rpFree:5135 | LMF-18 | | P5 |
| LMF-SRC-310 | rpWrite:5136 | LMF-18 | | P5 |
| LMF-SRC-311 | rpBind:5175 | LMF-18 | | P5 |
| LMF-SRC-312 | startAuto:5197 | LMF-14/17 | | P4 |
| LMF-SRC-313 | requestPermissions:5210 | PL-01/LMF-17 | | P5 |
| LMF-SRC-314 | deactivate:5221 | PL-01/LMF-17 | | P5 |
| LMF-SRC-315 | boot:5227 | PL-01 | | P5 |

## Historical variants not reducible to exact duplicates

At the monolith pin, eleven HTML files compared by regex declaration names; ten alternate HTML variants have distinct SHA, including the state-free sibling (same 314 names, not proof of semantic equivalence). Historical-only declaration candidates: d1Box, bpBox, bustaBox, lateBanner, alerts, todo, importScanItem, e1Md, e1Save, e1Free, vTools, ntfBox, e1Box, leaveMini, trBox, d1Mini, vSet, deskBox, listDocs, reportMd, activate, rpGoalsCalc (22 distinct). VAR rows identify exact variant SHA. v10 partial literal-redacted review: rpGoalsCalc combines reserve/PAC targets and sensitivity scenarios while temporarily mutating shared state (LMF-15/16, P4-C02/C04); importScanItem distinguishes deferred payroll review from successful bank import (LMF-01/DOC-05/07, P1 owner and P2-C01); alerts/todo combine payroll, coverage, reserve, PAC, installments, discrepancy and checklist (LMF-17, P5-C07); listDocs enumerates bounded files but swallows failures (LMF-01, P1 owner and P2-C05); activate requests permissions before scheduler (MOB-10/LMF-17, P5-C06/C07); e1Save prevents overwrite but check-then-write is not atomic (LMF-18, P5-C08). No new canonical ID: these are existing rule refinements, not proof all historical behavior survived. Remaining same-name body and callback differences require VAR gate.

## P0.11 handoff and review record format

For each residual: B-ID or LMF locator; source commit+blob+range; domain/package; reviewer role/name; compare current canonical requirement and actual backend; keep/merge/discard with rationale; risk; new or refined rule ID; exact synthetic test/acceptance criterion; review commit and CI evidence; status. Reject closure based only on filenames, grep counts, test presence or identical names. Review results must update rule traceability and acceptance matrix; never overwrite P0.06 or P1 evidence. New sources and changed SHAs reopen only affected entries. No implementation or test execution by P0.10.

## Concurrent documentation-only update

Before publication, branch HEAD advanced to 924f89c8f5d2e038ed8ce43143b62afa46e80edc. Compare against 0797032c668922b38d03662314bf97ce662aeea4 showed exactly two changed documentation paths: CONTINUOUS_PARITY_POLICY.md (added) and P0_PROGRESS.md (modified). No application/source changes; source snapshot stays valid. P0.11 handoff follows the continuous policy and its independent baseline status; no automatic monitoring is claimed. Empty profile repository exact blob exclusion corrected after checking full SHA; 1422 baseline residuals + 293 additional candidates = 1715 distinct blob residual IDs, plus 275 partial LMF declaration locators and 15 grouped callback locators (not additive source blobs).

## Cycle 47 — concurrent P2 source/decision reconciliation

Publication-time source delta at 79022e8c004c2d1f64da3ba61445008d846c5569: 11 added/changed scoped backend paths compared with 924f89c8f5d2e038ed8ce43143b62afa46e80edc, 11 new distinct residual SHA not already in the cycle snapshot register. Earlier 1539/8358 selected scope and 1715 residual blob counts refer to 0797032 snapshot, not this publication HEAD. Updated total open distinct blob IDs: 1726. No body or test review inferred from new path inventory.

Concurrent owner approvals preserved from CONTRACT_CONSISTENCY_REVIEW.md at publication HEAD: CON-02/03/04/10/20/21 are approved product policies (six of 22); G-01/G-02 policy approved; technical gates and remaining 16 entries not closed. P2 evidence only, P3 sole definitive posting authority; actual inclusive statement intervals, acquisition/known time distinct from competence, missing document not proof of unpaid salary, unknown due date not overdue. Owner decisions supersede prior proposal language; no implementation or parity acceptance claimed. See P2_PROGRESS.md and P0_PROGRESS.md for independent implementation/CI evidence.

P2 has already begun foundation work; apply the P0.10 intake gate now before accepting affected packages or reusing the new interfaces. The gate is not retroactive invalidation of independently recorded implementation/CI evidence. P0.11 and P2 owner coordinate review; no unrelated work blocked.

| Residual ID / SHA | Source path at 79022e8c004c2d1f64da3ba61445008d846c5569 | Risk | Target / accountable role | Review trigger |
|---|---|---|---|---|
| B-bb5dc984b54ad0de6179597bfc1e11c19b25448a | vaultflow_backend/app/Contracts/Reconciliation/FinancialPostingPort.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-bb60c7bb13d36116df60f838eb2f8cd9c46a635d | vaultflow_backend/app/Data/Reconciliation/DateRange.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-90a54b6d3d32dd83a9fe1541c74bfb32c664983d | vaultflow_backend/app/Data/Reconciliation/EvidenceReference.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-8e8ff1256a5f72e6506f378d81ef81926512a2fd | vaultflow_backend/app/Data/Reconciliation/ExpectedSalaryObligation.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-231fb19e39785b59bdcb2093faff3b9f250bdf4f | vaultflow_backend/app/Data/Reconciliation/MinorAmount.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-43082e823cb035be9305247cda2e5a06bcd38bd4 | vaultflow_backend/app/Data/Reconciliation/PostingReceipt.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-06ef51c40e7e8cf4d8cb1bfa3a9811fb8d0cd5e0 | vaultflow_backend/app/Data/Reconciliation/PostingRequest.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-1bc85aa57d44aaa1a8ee10ee6c2c7a5cb55d75f4 | vaultflow_backend/app/Enums/ReconciliationStatus.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-4026e4e6b75a0667e2ce4d80b4fa63e087e99f45 | vaultflow_backend/app/Services/Reconciliation/StatementCoverageService.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-bba8af12375f8c9f77f2b4d18b3334df4fc66db6 | vaultflow_backend/tests/Unit/ReconciliationFoundationTest.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
| B-d075f900f2b85cc61cea5c2f84e9f4f7c34a29ad | vaultflow_backend/tests/Unit/StatementCoverageServiceTest.php | CRITICAL | P2-C01–C06 / P2 lead + P0.11; P3-C01 for posting boundary | New source delta; verify scope, evidence, exact arithmetic and assertions before affected package acceptance/reuse |
