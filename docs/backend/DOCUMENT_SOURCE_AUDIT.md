# Document domain source audit (P0.10 / P0.11)
Source: le-mie-finanze @ e74ea0b34fc29bbdd104f487553561bd1290413c, le_mie_finanze/app/index.html. Compared with backend @ 1613361f11bc25613d772e0fa25b737ed84c76c0. No source personal literals or datasets copied.

| Rule | Source | Required behavior | Backend parity |
|---|---|---|---|
| DOC-01 | BP.lines, BP.pages | Extract positioned text, group by vertical tolerance, sort by horizontal position; preserve page boundaries. | PdfTextExtractionService only returns plain text; missing positioned adapter. |
| DOC-02 | BP.parse | Identify opening/closing balances and printed debit/credit totals; detect columns from totals, join wrapped descriptions, preserve booking/value dates; signed cents; validate exact totals and closing balance before accepting. | No equivalent parser identified. |
| DOC-03 | TR.isTR, TR.parse | Detect institution and statement sections; extract period and cash summary, locate credit/debit/balance columns per page; parse split dates and descriptions, validate each running balance and aggregate totals; reject incomplete rows. | No equivalent parser identified. |
| DOC-04 | TR.trade, TR.cat | Extract instrument identifier and signed decimal quantity, distinguish trades, savings plans, interest, dividends, refunds, taxes and card payments; cash/custody/MMF summaries separate. | Crypto pricing exists, bank trade extraction not identified. |
| DOC-05 | BP.clean, BP.hash, mergeStmts, importBP, importTR | Owner/account scoped document digest, stable bank reference when available, preserve duplicate identical legitimate rows, reconcile overlapping statement periods; changed statements require review. Redact logs, not canonical evidence; no weak hash or personal name rules. | TransactionService batch import lacks this verified contract. |
| DOC-06 | BP.categorize, BP.plans | Rule-based categories with configurable precedence; transfer candidates need ownership evidence; recurring installment grouping by provider, amount and interval; ambiguous group review; unknown remaining balance not zero. | Transfer matcher exists, category/plan parity unverified. |
| DOC-07 | importBusta, renderPdfImages, validateBusta, docPeriod | Text or bounded OCR, distinguish CU, regular and additional payroll, strict competence and employer, extract gross/net/deductions/rounding, contributions, withholding, leave and hours; unknown values nullable; review before confirmation. | PayslipExtractionService currently defaults missing month to now, prompts missing money as zero, immediately persists AI output. Missing confirmation and structured extra fields. |
| DOC-08 | reg, incObs, reliab | Derive valuation from statement balances and linked observations; quantity x quote uses older effective date; select by explicit policy, track source, freshness, discrepancies, pins and supersession; distinguish absent from zero. Keep contractual due, payslip net and actual receipt separate. | No observation registry identified; PortfolioSnapshotService requires detailed comparison. |
| DOC-09 | payMatch, reconRow, reconAll | Unique explicit competence then unique amount/window; no cross-employer or reused payment; preserve manual decisions; distinguish ambiguity, mismatch, missing evidence and overdue with confirmed coverage. | PayslipAnomalyService is historical anomaly detection, not salary reconciliation. |

## Acceptance scenarios (synthetic only)
- Opening 12000 cents, credit 3000, debit 700, closing 14300: accept only when all printed totals agree.
- Correct final balance but incorrect printed credit/debit: reject.
- Incorrect intermediate running balance with correct final total: reject.
- Negative opening balance, year transition, invalid calendar date, multi-page wrapped descriptions, ambiguous columns, scanned/encrypted/malformed files.
- Two identical legitimate payments remain distinct; replay and overlapping imports do not duplicate them; cross-account identical rows remain separate.
- Payroll with unknown competence or amount: review, never fabricate current month or zero. Distinguish extra salary and multiple employers.
- Unverified payroll differs from bank credit: preserve both, don't silently choose a single number.
- No statement coverage: unknown, not unpaid; coverage with gaps cannot certify a full period.
- No real personal identifiers or amounts in fixtures.

## Required P1 design
Positioned PDF interface -> institution parser -> normalized statement DTO -> pure exact-cent validator -> private review/import transaction. OCR provider separately bounded; no external AI without explicit processing authorization. No posting on parser error. Existing PDF text adapter should be reused where appropriate, not mistaken for positioned extraction.

P0 remains open: this is a reviewed domain slice, not exhaustive review of all branch source variants. P1 implementation not started in this commit.
