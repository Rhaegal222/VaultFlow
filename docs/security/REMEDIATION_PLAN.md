# Remediation plan

Prioritize containment and confidential offline scans. Inventory refs including PRs and retain only sanitized findings. Classify potential secrets without live verification; coordinate revocation and rotation with service owners. Preserve generic behavior using independent synthetic fixtures and regression tests. Select rewrite versus clean migration only after confidential review; rehearse offline with no remote writes. Require explicit approval for destructive actions. Keep deployment blocked until acceptance. Do not copy raw data to another repository or CI artifact.
