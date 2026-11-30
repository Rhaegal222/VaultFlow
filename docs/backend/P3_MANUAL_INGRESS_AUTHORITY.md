# P3 — Manual ingress authority inventory (#45)

Status: initial source inventory and narrow partial-update correction; not a cutover. Exact source intake 1a736da04d1b508156ea7774fcf7b4bac04c7f41; BR-01, G-01/G-02, CON-03, #6/#9/#28/#29/#36 and #26 dependencies.

| Route | Current command/storage | Authority and residual |
| --- | --- | --- |
| POST assets | StoreAssetRequest -> AssetData -> AssetService::create -> AssetRepository::create | Legacy asset metadata and declared decimal balance; not a canonical opening. DTO float/default and canonical enrollment remain separate. |
| PUT/PATCH assets/{asset} | UpdateAssetRequest -> AssetController::update -> partial validated fields -> AssetRepository::update | Name/tracking are metadata; balance/type/config may affect legacy economics/valuation; no journal write. Fix omitted-field resets only. Existing explicit legacy balance and config compatibility retained, not approved cutover. |
| DELETE assets/{asset} | AssetRepository::delete | Owner/asset locks and linked legacy transfer protection; audit all canonical FK/retention guards, reject deletion of referenced history, no automatic deletion at cutover. |
| POST transactions | TransactionData -> TransactionService::create -> TransactionRepository::create | Owned legacy row, not ledger authority; no automatic posting. |
| PUT/PATCH transactions/{transaction} | TransactionService::update -> TransactionRepository::update | Legacy mutable row, linked flags guarded; canonical correction command remains separate. DTO partial update audit pending. |
| DELETE transactions/{transaction} | TransactionRepository::delete | Legacy mutable row with linked protection; no canonical historical deletion. |
| POST transactions/import | TransactionService::importBatch | Bounded legacy batch/optional operation UUID historical receipt, legacy matching flags not canonical evidence; no automatic replay as journal. |
| POST legacy-transfer-review / quarantine | P2 dedicated legacy evidence commands | Not posting authority; preserve existing decisions and ownership. |
| Canonical FinancialPostingPort / LedgerJournal | Internal typed owner-scoped exact-minor commands, correction/reversal separate | Authoritative ledger, no automatic legacy route promotion. #29/#36 remain separately gated. |

Source paths inspected: routes/api/v1/assets.php, transactions.php, app/Http/Controllers/Api/V1/AssetController.php, TransactionController.php, app/Http/Requests/Assets/StoreAssetRequest.php, UpdateAssetRequest.php, app/Data/Assets/AssetData.php, app/Services/AssetService.php, TransactionService.php, app/Repositories/AssetRepository.php, TransactionRepository.php, app/Models/Asset.php, app/Policies/AssetPolicy.php. All paths relative to vaultflow_backend. Exact original blobs recorded in #45.

Narrow correction: use field-presence validated array for HTTP asset update instead of creation DTO (required name/type and defaults balance=0/tracking=true/config=null); serialize repository update owner then asset, protect identity, preserve absent fields and explicit null/zero; nested config remains whole-field replacement, not a new patch semantics. Retain existing service full DTO method for compatibility pending caller inventory. Two synthetic API tests assert omitted balance/config/tracking/type preserved, explicit null/zero, foreign denial, unchanged canonical posting/balance and no new ledger/legacy transaction on metadata update. No change to explicit legacy writes or deletion, no new authority, route cutover, auto-post or policy. Tests authored, exact CI pending.

Next acceptance: inventory direct/internal callers and read projections (asset balance vs canonical journal, crypto config, portfolio/dossier/alerts), transaction DTO omission and idempotency, exact enrolled asset write/deletion policy and P5 compatibility. Coordinate P2 evidence and P5 owner/device/retry; obtain explicit decision only where an economic policy is required; implement typed canonical ingress separately with correction/closed period/conservation/replay/rollback/real PG races. No destructive legacy cleanup or automatic migration. P0.11 independent QA and P6 integration; #14/#16 gates remain.
