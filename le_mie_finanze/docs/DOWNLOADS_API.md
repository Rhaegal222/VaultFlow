# Capability `downloads` (contract 0.2.99)
Declare `capabilities:{downloads:true}` (Claude does it at publish). `const downloads = await claude.use("downloads")` → null means unavailable: hide the affordance.
`await downloads.save({filename, data})` → resolves {status:"saved"|"delivered"}; rejects {code,message}.
- data: string (UTF-8) | Blob (preferred for big) | ArrayBuffer (transferred) | view. Non-empty.
- filename with extension in allowlist: gif png jpg jpeg webp mp4 webm mov txt json md docx pptx epub csv ttf html svg pdf xlsx zip fig. MIME from extension.
- Viewer sees a confirmation and may decline. Call only from an explicit click handler. One prompt at a time.
- Error codes: rejected_extension, extension_not_enabled (tell user, stop), too_large (offer smaller), declined (never auto-retry), rate_limited (wait then retry), bad_request, host_unavailable (tell user to open in browser/computer), unavailable / not_granted / capability_disabled / capability_removed (hide save UI), transform_error (like bad_request). Unknown codes = unavailable.
