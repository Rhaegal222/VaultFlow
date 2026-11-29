# Reverb reconfiguration and acceptance

Read-only review of backend-development at 9640227f0cdcd59d0ba256d122827b49e3cfc93a: broadcasting and Reverb read REVERB_APP_ID, REVERB_APP_KEY, REVERB_APP_SECRET, REVERB_HOST, REVERB_PORT and REVERB_SCHEME from environment. Backend .env.example leaves ID, key and secret empty. Reverb allowed_origins is a wildcard. No external credential tested or rotated.

## Deployment checklist
- Keep broadcasting disabled or local until service configuration and authorization are validated.
- Generate new application ID, public application key and independent high-entropy server secret in the deployment secret store; never commit values. Public client key is not the server secret.
- Replace wildcard origins with explicitly approved production origins; verify browser and native client compatibility in staging.
- Configure TLS, public endpoint, private bind address, proxy upgrade headers and trusted network boundaries.
- Confirm private/presence channel authorization rejects cross-user subscription; validate unauthenticated, expired and invalid token cases.
- Verify old client configuration is not relied on; coordinate replacement with client owners without modifying clients in P0.06.
- Verify connection, authenticated subscription, disconnect/reconnect, rate limits and log redaction using synthetic accounts.
- Record configuration identifiers and test results only, never actual secrets.

Actual production domains, secret-store access and deployment topology are unavailable in this session. No runtime configuration change made; this is a readiness checklist, not evidence of deployment or completed reconfiguration.

## Implemented code and owner-reported CI evidence
- 84336da: local default bind and explicit origin allowlist; wildcard entries rejected.
- 0c3080e: sample environment disables broadcasting rather than logging event payloads.
- a0bc90d: origin configuration regression test.
- cb0d2f2: four broadcaster authorization tests for owner, cross-user, pending 2FA and anonymous scenarios.
- 96d4bcf: existing /broadcasting/auth endpoint explicitly uses api, auth:sanctum, two-factor and throttle:60,1 middleware.
- bbc7a3d: seven HTTP bearer-token lifecycle and channel ownership regression tests.
Owner subsequently reported Backend CI success; latest run identifier, tested commit and individual test outcomes were not supplied. Treat as owner-reported CI status, not independent evidence that each regression ran. Rate limit and compatibility are provisional until staging. Production credentials, origin list, TLS/proxy configuration and WebSocket runtime remain unverified. No deployment approval.
