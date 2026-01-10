# Notification Compliance Policy (GDPR & Privacy)

## 1. Data Minimization

- **Payloads**: Notification payloads MUST NOT contain sensitive PII (Personally Identifiable Information) such as passwords, financial data, or health records in clear text.
- **Logging**: When logging notification events, the `body` and sensitive `data` fields MUST be redacted using `NotificationPayloadSanitizer`.

## 2. User Consent (Opt-In/Opt-Out)

- **Marketing**: Marketing notifications require explicit opt-in or must provide an easy opt-out mechanism.
- **Transactional**: Transactional notifications (e.g., order updates) are generally permitted under "Legitimate Interest" or "Contractual Necessity" but users should still be able to mute them if not critical.
- **System**: Critical system alerts cannot be opted out of.

## 3. Data Retention

- Notification logs on the device should be rotated and deleted after X days (e.g., 7 days).
- Analytics events related to notifications should be anonymized where possible.

## 4. Right to be Forgotten

- If a user requests account deletion, all local notification preferences and logs must be cleared.
- The push token must be invalidated and removed from the backend.

## 5. Third Party Processors

- We use Firebase Cloud Messaging (FCM) and Apple Push Notification service (APNs).
- Review their respective privacy policies for compliance.
