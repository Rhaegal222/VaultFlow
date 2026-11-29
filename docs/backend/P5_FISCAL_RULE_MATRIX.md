# P5-C12 — fiscal capability matrix (candidate)

CON-15, CON-21, BR-15, PL-03, G-03; issue #12. Contract v1.0.0 is a proposal for P4 review, internal only, no container binding or API. Uses existing MinorAmount. Scope matches jurisdiction, year, operation, instrument, income category, regime, currency and scale; effective interval [from, until), known-at inclusive. No fallback to latest year. Overlapping applicable rules require review rather than silently selecting a version. No rule means UNKNOWN or UNSUPPORTED, missing costs/basis UNKNOWN, never zero; explicit zero estimate is still not verified. All current results fail qualification; VERIFIED enum reserved, construction rejected in this candidate. No taxpayer identity or external access. Required cost list supplied by scenario is not independently validated; no authoritative verification of eligibility or mandatory costs.

| Capability | Version | State | Test/limitations |
|---|---|---|---|
| Typed fiscal port and result | 1.0.0 | Candidate | FiscalQuoteTest authored; not P4-agreed or integrated |
| Dated in-memory assumption registry | 1.0.0 | Candidate | Exact scope/cutoffs, duplicate and overlap tests; no persistent revisions or statutory registry |
| Progressive estimate | 1.0.0 | Candidate | Integer basis points, aggregate half-even rounding for estimates only; no statutory rounding, credit, deduction or net liability |
| Italian IRPEF | — | Not supported | Official source intake: DPR 917/1986 art. 11 and D.Lgs. 117/2026 art. 11 on Normattiva; effective/transitional provisions, applicable year, scope and rounding must be reviewed before any rule activation |
| Investment taxes, withholding, fees, employment aggregation, calendar | — | Not supported | Official source review, eligibility, exact dated rules and P3-C14 integration pending |

Official source locators (research only; no legal parameters activated): https://www.normattiva.it/eli/id/1986/12/31/086U0917/CONSOLIDATED ; D.Lgs. 19 June 2026 n. 117 (Gazzetta Ufficiale 3 July 2026, code 26G00131). Existing ReferenceDataService/TaxBracket are legacy reference lookup; CostAndTaxEngine is a legacy scenario helper, not fiscal authority. No changes to existing consumers. Independent P0.11 acceptance and P4 integration remain outstanding.


## Candidate 1.1.0 — mandatory cost scope (cycle 02)

Code pin `28286cd343741928fa2339f8cc5fb2c8a5c3ba29`; #12 P4 review comment 7264648607. FiscalRule now optionally declares a bounded unique list of mandatory cost keys independent of the quote's supplied map. Null scope is unknown, explicitly empty scope is distinct. FiscalCostAssessment carries requiredKeys, missingKeys (absent), unknownKeys (supplied null), and status SCOPE_UNKNOWN / INCOMPLETE / DECLARED_COMPLETE. Omitted required category or unknown supplied cost results in UNKNOWN tax (retains conservative prior null-input behavior); a supplied zero is distinct from missing, and declared-complete costs remain unverified. Unknown scope may still yield an explicitly nonqualifying scenario estimate, never VERIFIED. No mandatory-cost values or categories are asserted statutory. No independently verified cost amount, signed dated cost schedule, identity digest, authority, jurisdiction date convention, expiry or revocation; those remain gates. Tax and cost completeness dimensions exposed, but independent tax calculation with unknown costs still requires P4 contract review. No consumer binding or automatic qualification.

New unit regression: FiscalQuoteTest::test_rule_declared_mandatory_costs_cannot_be_omitted_or_replaced_with_null, synthetic empty map, null cost, explicit zero plus known cost and legacy unknown scope. Authored, exact CI 46325063943 pending at observation; previously integrated 1.0.0 candidate green at d98f043 (478/3385). No statutory claims, no new dependencies.
