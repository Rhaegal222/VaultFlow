# Binary disposition — historical inventory 46295379605

194 NUL-detected binary objects: 117 already excluded by candidate cleanup policy, 77 retained for review. Of those 77, 42 were localized using branch-tip trees, 34 additional objects using historical trees. One remains unlocalized (e6a6e18bd9ae9f4d3fe045d196454cd021da2182, image, 344134 bytes).

| Class | Count | Proposed disposition |
|---|---:|---|
| Previously excluded screenshots and verification images | 117 | Remove under existing trial policy |
| Current app icons, logos, launch images | 26 | Preserve, functional path evidence |
| Historical ValueFlow icons | 18 | Preserve, functional path evidence |
| Historical ValueFlow logos | 3 | Preserve, functional path evidence |
| Fonts | 10 | Preserve, functional path and MIME evidence |
| Figma design references | 6 | Preserve pending content review |
| Historical Fastlane screenshots | 10 | Trial removal, privacy-risk precaution |
| Historical iOS certificate and provisioning profile | 2 | Trial removal, obsolete signing material |
| Python bytecode cache | 1 | Trial removal, retain source |
| Unlocalized image | 1 | Review; no blanket removal |

Additional candidate paths: valueflow_app/ios/fastlane/screenshots/it/ (images only), valueflow_app/ios/Y8278V7FXX.cer, valueflow_app/ios/AppStore_it.kernel.kmsmobile.mobileprovision, le_mie_finanze/patch_v11/__pycache__/lib.cpython-313.pyc. Signing files localized at 156c286; screenshots at 156c286 and 65105de. These additions are proposed, not applied to the rewrite script while reconstruction is deferred. 130 objects would be excluded if the 13 additional candidates are approved and applied, leaving 64. 193/194 localized or policy-associated; not a semantic certification. The image contents have not been independently visually reviewed. No external credentials or personal repository accessed. No remote rewrite.

Follow-up: historical alias classification added to read-only inventory. Target image lookup limited to safe application asset path patterns; other paths are flagged for local review. Direct API exhaustive lookup exceeded tool-call budget; CI result pending. No rewrite change.

## Complete historical alias inventory
Run 46296044031 succeeded: 194 NUL-detected binary objects, 117 excluded under existing candidate policy, 77 retained classified across all visible historical aliases: 48 app assets, 10 font assets, 6 design references, 10 store screenshots, 2 signing files, 1 bytecode cache. Previously unresolved image e6a6e18bd9ae9f4d3fe045d196454cd021da2182 is vaultflow_app/assets/logo/icon.png. No other_path aliases reported. Proposed final binary disposition: 130 removal candidates and 64 retained assets. Functional classification complete within inventory scope; content semantic review remains outstanding, including design references and asset metadata. No changes to deferred rewrite script. Prevention 46296044004 and backend CI 46296044011 passed. No remote rewrite or production changes.

Retained asset review added: decode image/font formats, inspect image metadata and font name records, report only aggregate candidate counts. Expected scope 64 assets; scope drift or decode failure blocks success. Visual content still requires independent inspection; font licensing contact information may trigger email candidates. No rewrite, no raw text or image artifacts. Parser dependency versions are not yet locked; CI evidence pending.

Run 46296486349 failed: 64 examined, 10 fonts and 2 images decoded, 52 image validation failures. Suspected Pillow verify ordering: verify must precede metadata operations that load image data. Separate verification from decoding/metadata extraction; log exception class only. Pin parser versions to those installed in original run. Correction pending CI. Prevention and backend CI passed. No visual certification or rewrite.

Owner validation received for all eight categories; see OWNER_VALIDATION.md and STRATEGY_DATA_SEPARATION.md. Proposed 130 binary removals approved, 64 retained assets classified (visual categories attested by owner; fonts technically decoded). Metadata review still outstanding: 21 assets, 29 fields, zero priority/email candidates. Strategy instance contains personal data per owner; structural separation documented, backend parity not yet verified. No remote deletion or changes to deferred rewrite implementation.

Run 46297624826 passed: 64 assets decoded, 20/20 comments recognized as software, 9 EXIF identity/device-related fields, six XMP structures parsed with 32 review fields; zero reported GPS blocks, priority/email candidates or decode errors. Added in-memory PNG metadata removal trial: strip only textual and EXIF chunks, preserve all other chunks exactly, verify CRC, compare raw and RGBA pixels and rendering metadata, refuse non-default EXIF orientation or animated PNG, report remaining flags. Non-PNG assets need separate review. No transformed assets persisted or pushed; trial pending CI, no rewrite changes. Owner visual attestation remains distinct from independent review.

Run 46297757180 passed: 25 PNG pixel-identical transformations, 30 removed chunks, 27 PNG no removal required, two non-PNG review objects, zero decode failures. Prevention 46297757168 and backend CI 46297757098 passed. Added conservative JPEG pre-scan metadata stripping trial preserving compressed scan data, decoded pixels and rendering metadata; unsupported formats, orientation and unresolved metadata remain review cases. Trial only, no history rewrite or persisted images. JPEG metadata after first scan is not comprehensively stripped by this trial. Prior asset metadata flag count 54 includes trial counters and should not be interpreted as 54 sensitive assets.

Run 46297993667 passed: 64 decoded (54 images, 10 fonts); 25 PNG transformations preserve pixels/rendering metadata, 27 PNG require no selected removal, two JPEG preserve pixels with zero selected segments removed; 30 PNG chunks removed in memory, zero decode errors. Owner confirms visual content categories. JPEG post-scan metadata limitation remains; no persisted transformation or remote cleanup. Prevention 46297993681 passed; backend CI 46297993678 running at check. Metadata cleanup is a candidate transformation, not completed remediation.

## JPEG full-scan validation increment
Commits 34987a1, c4097d2 and f400aa7 extend JPEG marker traversal through all scans and EOI, introduce synthetic regressions and require them in retained-asset CI. An isolated local transcription of the parser at f400aa7 passed four synthetic tests (baseline, progressive, trailing bytes, missing EOI) using Pillow 12.3.0; baseline/progressive assertions include byte-identical restoration and idempotence. Metadata-classification callbacks were stubbed in this isolated test, so this is not full-module or pinned-CI evidence. Earlier run 46297993667 independently rechecked through GitHub job status: success. Connector commit workflow lookup is limited to PR runs and returns no latest push-run evidence; current pinned-parser CI and fresh 64-asset validation remain unverified. No remote rewrite, no new inspection of personal data. Do not mark final binary acceptance complete until the full workflow passes and remaining review flags are resolved.

## Owner CI confirmation — 2026-11-29
Owner reports success for retained asset review, backend CI, confidential content audit and privacy prevention. Latest run IDs and detailed counters for these four runs were not provided; this is owner-reported evidence, not independent retrieval. Selective rehearsal run 46299687092, job 141461498111 independently verified failed after reporting 25 image replacements and 30 removed metadata chunks. These counts establish preparation of candidate transformations, not successful historical reconstruction. Binary classification remains distinct from final removal and residual metadata acceptance. No remote rewrite or production change performed.
