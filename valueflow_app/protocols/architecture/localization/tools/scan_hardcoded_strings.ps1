param(
    [string]$RootPath = ".",
    [string]$OutputFile = ".\hardcoded_strings_report.md"
)

# Config
$libPath = Join-Path $RootPath "lib"

# Regex per stringhe tra '...' o "..."
# Usa backtick per escape dei doppi apici in PowerShell
$stringPattern = "'([^'\\n]+)'|`"([^`"\\n]+)`""

# Pattern da ignorare
$ignorePatterns = @(
    "package:",
    "dart:",
    "http://",
    "https://",
    "asset/",
    "lib/",
    "DEBUG",
    "TODO",
    "TODO:",
    "json",
    "key",
    "value",
    "l10n",
    "context.l10n",
    "@",
    "utf-8",
    "UTF-8"
)

Write-Host "Scanning for hardcoded strings in '$libPath'..."
$results = @()

Get-ChildItem -Path $libPath -Recurse -Include *.dart | ForEach-Object {
    $file = $_.FullName
    $relativePath = Resolve-Path -LiteralPath $file | ForEach-Object {
        $_.Path.Replace((Resolve-Path -LiteralPath $RootPath).Path, "").TrimStart('\', '/')
    }

    $lines = Get-Content -LiteralPath $file

    for ($i = 0; $i -lt $lines.Count; $i++) {
        $lineNumber = $i + 1
        $line = $lines[$i]

        if ([string]::IsNullOrWhiteSpace($line)) { continue }

        $foundMatches = [regex]::Matches($line, $stringPattern)
        if ($foundMatches.Count -eq 0) { continue }

        foreach ($m in $foundMatches) {
            $value = $m.Value.Trim()

            if ($value.StartsWith("'") -and $value.EndsWith("'")) {
                $value = $value.Substring(1, $value.Length - 2)
            }
            elseif ($value.StartsWith('"') -and $value.EndsWith('"')) {
                $value = $value.Substring(1, $value.Length - 2)
            }

            if ($value.Length -lt 3) { continue }
            # Fix regex spaces
            if ($value -match "^[\s\p{P}\p{S}]+$") { continue }

            $skip = $false
            foreach ($p in $ignorePatterns) {
                if ($value -like "*$p*") {
                    $skip = $true
                    break
                }
            }
            if ($skip) { continue }

            $results += [PSCustomObject]@{
                File       = $relativePath
                LineNumber = $lineNumber
                Text       = $value
            }
        }
    }
}

"## Hardcoded strings report" | Out-File -FilePath $OutputFile -Encoding UTF8
"Generated: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')" | Out-File -FilePath $OutputFile -Encoding UTF8 -Append
"" | Out-File -FilePath $OutputFile -Encoding UTF8 -Append

if ($results.Count -eq 0) {
    "Nessuna stringa hardcoded trovata in lib/." | Out-File -FilePath $OutputFile -Encoding UTF8 -Append
    Write-Host "No hardcoded strings found."
    exit 0
}

$grouped = $results | Sort-Object File, LineNumber | Group-Object File

foreach ($g in $grouped) {
    "### $($g.Name)" | Out-File -FilePath $OutputFile -Encoding UTF8 -Append
    "" | Out-File -FilePath $OutputFile -Encoding UTF8 -Append

    foreach ($item in $g.Group) {
        $safeText = $item.Text.Replace('`', '``')
        "- Line $($item.LineNumber): `"$safeText`"" | Out-File -FilePath $OutputFile -Encoding UTF8 -Append
    }

    "" | Out-File -FilePath $OutputFile -Encoding UTF8 -Append
}

Write-Host "Found $($results.Count) hardcoded strings."
Write-Host "Report written to $OutputFile"
