# Sanitized findings register

| ID | Category | Evidence | Confidence | Priority | State |
|---|---|---|---|---|---|
| F-01 | Tracked environment files | 110 historical commits in path audit | High for path; unknown for live secrets | High pending content review | Open |
| F-02 | Gitlinks | 71 historical commits in path audit | High for gitlink; exposure scope unknown | High | Open |
| F-03 | Personal finance fixtures | AGENTS.md and incident review acknowledge historical data | High for historical risk; scope unknown | High | Open |
| F-04 | Document/keylike paths | 166/6 commits respectively | High for path; content unknown | Unclassified | Open |
| F-05 | Branch protection | 0 of 6 original branches flagged protected; rulesets API 403 | High for observed flags | High | Open |
| F-06 | Pull request refs | Five PR refs beyond six branch refs | High | High for rewrite scope | Open |

Priorities are provisional, not verified credential compromise or breach determinations. No raw matches retained.

## Content scan increment
Run 46290400013: historical object counts: private key marker 1, provider token 1, credential URL 1, credential assignments 331, IBAN 1, tax ID 10, email 296, financial context 69. Current tree: private key/token/IBAN/tax ID zero, URL 1 (scanner source synthetic fixture independently identified; rerun required), assignments 63, email 27, financial context 13. Categories overlap and are heuristic. No live credential confirmation. Binary review 194 historical objects / 34 current. Prioritize confidential classification of marker/token and personal-data candidates; do not retain values in Git.

Run 46290804201: historical structural triage found one plausible PEM body, one unresolved provider token, one checksum-valid IBAN object and ten checksum-valid Italian tax-ID objects. Treat the first two as critical investigation priorities; identifiers high. Neither authenticity nor current validity is established. Current-tree high-signal gate passed. No raw values recorded.

Run 46290965123: all seven branch ancestries and five PR refs contain the same one key, one token and ten tax-ID candidate objects; IBAN candidate only in le-mie-finanze. 181 image-signature and 13 other binary objects; current 26/8. No actual key/token validity established.

Independent Gitleaks scan of original history produced 22 findings (run 46291160433), not necessarily unique active credentials. Clean-root heuristic scan returned zero high-signal keys/tokens/URLs/IBAN/tax-ID patterns; 63 assignment and 34 binary candidates remain. No raw results persisted.

## Owner attestation — 2026-11-29
Owner reviewed the five groups of the 22 Gitleaks findings from run 46292493044: 11 legacy encrypted application exports declared non-sensitive; 2 iOS PKCS#12/private-key findings declared non-real (no Apple developer account); 2 Firebase options declared placeholders; 1 Reverb client configuration to be replaced during reconfiguration; 6 TSX findings declared irrelevant/non-sensitive. No external credential validation was performed. No confirmed live credential requiring emergency rotation has been identified in these 22 findings. Owner authorized removal of obsolete PKCS#12 files. Treat rotation for these groups as not applicable on owner attestation, with Reverb reconfiguration tracked separately. This does not resolve other heuristic candidates, historical personal-data findings, or binary-content review. No raw values recorded.
