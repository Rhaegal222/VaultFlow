# Credential rotation checklist

No confirmed active credential inventory yet. Confidentially classify environment, provider, database, SMTP, OAuth, SSH, webhook and application encryption credentials. Record anonymous ID, owner, scope, status, dependent services and rotation evidence only. Revoke confirmed exposed credentials and coordinate replacements, deployment, verification and old-token invalidation. Laravel APP_KEY rotation requires assessment of encrypted data, cookies and migration strategy. Never test live credentials or rotate service credentials without authorization. Never record actual values here.

Priority: one historical plausible PEM key and one unresolved provider token reachable from all branches and PR refs. Owner must identify service and scope privately, revoke/rotate with dependency checks; no external credential use or rotation has been authorized. No live credentials confirmed.
