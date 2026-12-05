# Client variant review
React at cb71b051323ef2d31c25f5476e980fded71ecddf; Next.js at b8450b7395399d600e5b696bb321bdf8ed6b7f59.
298 React TS/TSX paths, 108 identical corresponding Next paths. Compared trimmed line differences in all 25 divergent application/domain/context/service paths identified previously. This comparison does not certify full semantic equivalence or UI-embedded rule coverage.

- 15 application hooks: differences limited to client directive, typing, lint comment and const/let.
- FinanceContext: reconciliation defaults, annual financial data existence guard and migration key typing; preserve explicit reconciliation state.
- Transaction types: legacy category label compatibility; normalize canonical category ID.
- Crypto pricing: React uses backend holdings endpoint, Next calls public provider directly. Retain backend provider/cache architecture and explicit stale/missing prices.
- Remaining contexts, sync service, API client/config, financeService: browser/SSR guards, environment and type changes. Both client configs have legacy API base suffix; canonical backend routes are authoritative.

## Flutter reviewed contracts
Source under vaultflow_app/lib/features: auth/data/repositories/auth_repository_impl.dart, auth/data/datasources/auth_remote_datasource.dart (partial body), assets/data/datasources/asset_remote_datasource.dart, transactions/data/datasources/transaction_remote_datasource.dart, smart_capture/data/datasources/smart_capture_remote_datasource.dart.
| ID | Requirement | Destination |
|---|---|---|
| MOB-01 | Device-scoped session identity and expiry | AuthService |
| MOB-02 | Revoke access and associated refresh credentials; local logout cannot guarantee server revocation | AuthService |
| MOB-03 | Desktop QR authorization currently mocked; one-use expiring server challenge, explicit authenticated approval, anti-replay; no simulated token acceptance | Device authorization |
| MOB-04 | Password recovery contract, verify reset code if supported; never disclose OTP | AuthService |
| MOB-05 | Server-side authorization, permission response contract | Policies/auth |
| MOB-06 | Consistent response envelopes, versioned paths, bounded pagination and owner scope | API contracts |
| MOB-07 | Smart capture language option, structured validation and review | SmartCaptureService |
| MOB-08 | Offline access is local only, never grants server privileges; sync conflict and replay controls | Sync service |

No client modifications. Remaining: full Flutter variant and other feature inventory, UI-embedded rules, historical branch variants, parity acceptance tests, security history review. P0.10/11 remain open.
