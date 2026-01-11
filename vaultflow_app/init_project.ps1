<#
.SYNOPSIS
    Inizializza un nuovo progetto Flutter partendo dal template VaultFlow.

.DESCRIPTION
    Questo script sostituisce tutti i riferimenti al progetto template
    con i nuovi valori forniti. Modifica pubspec.yaml, configurazioni Android/iOS,
    file Dart, documentazione e protocolli.

.PARAMETER AppName
    Nome visualizzato dell'applicazione (es. "DriftSentinel")

.PARAMETER PackageName
    Nome del package Dart (es. "drift_sentinel_app")

.PARAMETER BundleId
    Bundle ID per Android/iOS (es. "com.driftsentinel.app")

.PARAMETER DeepLinkScheme
    Schema per deep linking (es. "driftsentinel")

.PARAMETER Description
    Descrizione del progetto per pubspec.yaml

.PARAMETER ApiUrl
    URL API di produzione

.PARAMETER PrivacyUrl
    URL policy privacy

.PARAMETER ResetVersion
    Resetta la versione a 1.0.0+1 (default: true per nuovi progetti)

.PARAMETER WhatIf
    Mostra le modifiche senza applicarle

.EXAMPLE
    .\init_project.ps1 -AppName "DriftSentinel" -PackageName "drift_sentinel_app" -BundleId "com.driftsentinel.app" -DeepLinkScheme "driftsentinel"

.EXAMPLE
    .\init_project.ps1 -AppName "MyApp" -PackageName "my_app" -BundleId "com.example.myapp" -DeepLinkScheme "myapp" -WhatIf
#>

param(
    [Parameter(Mandatory = $true)]
    [string]$AppName,

    [Parameter(Mandatory = $true)]
    [string]$PackageName,

    [Parameter(Mandatory = $true)]
    [string]$BundleId,

    [Parameter(Mandatory = $true)]
    [string]$DeepLinkScheme,

    [string]$Description = "$AppName - Flutter Application",

    [string]$ApiUrl = "https://api.example.com",

    [string]$PrivacyUrl = "https://example.com/privacy",

    [bool]$ResetVersion = $true,

    [switch]$WhatIf
)

# ═══════════════════════════════════════════════════════════════════════════════
# TEMPLATE PLACEHOLDERS - Valori da sostituire
# ═══════════════════════════════════════════════════════════════════════════════
$templateValues = @{
    # Configurazioni principali (hardcoded nel template)
    "vaultflow_app"        = $PackageName
    "VaultFlow"            = $AppName
    "com.vaultflow.app"    = $BundleId
    "vaultflow"            = $DeepLinkScheme
    
    # URL e domini
    "api.vaultflow.app"    = ($ApiUrl -replace "https?://", "")
    "vaultflow.app"        = ($BundleId -replace "^com\.", "" -replace "\.app$", ".app")
    
    # Placeholder espliciti (per documentazione template-ready)
    "{{APP_NAME}}"         = $AppName
    "{{PACKAGE_NAME}}"     = $PackageName
    "{{BUNDLE_ID}}"        = $BundleId
    "{{DEEP_LINK_SCHEME}}" = $DeepLinkScheme
    "{{API_URL}}"          = $ApiUrl
    "{{PRIVACY_URL}}"      = $PrivacyUrl
}

# Configurazione colori output
$colors = @{
    Info    = "Cyan"
    Success = "Green"
    Warning = "Yellow"
    Error   = "Red"
    Header  = "Magenta"
}

function Write-Step {
    param([string]$Message, [string]$Color = "Cyan")
    Write-Host "  → " -NoNewline -ForegroundColor DarkGray
    Write-Host $Message -ForegroundColor $Color
}

function Write-Header {
    param([string]$Message)
    Write-Host "`n═══════════════════════════════════════════════════════════════" -ForegroundColor $colors.Header
    Write-Host "  $Message" -ForegroundColor $colors.Header
    Write-Host "═══════════════════════════════════════════════════════════════" -ForegroundColor $colors.Header
}

function Replace-InFile {
    param(
        [string]$FilePath,
        [string]$OldValue,
        [string]$NewValue,
        [string]$Description
    )

    if (-not (Test-Path $FilePath)) {
        Write-Step "File non trovato: $FilePath" -Color $colors.Warning
        return $false
    }

    $content = Get-Content $FilePath -Raw -Encoding UTF8
    if ($content -match [regex]::Escape($OldValue)) {
        if ($WhatIf) {
            Write-Step "[WhatIf] $Description" -Color $colors.Info
            Write-Step "         $OldValue → $NewValue" -Color DarkGray
        }
        else {
            $newContent = $content -replace [regex]::Escape($OldValue), $NewValue
            Set-Content $FilePath -Value $newContent -Encoding UTF8 -NoNewline
            Write-Step "$Description" -Color $colors.Success
        }
        return $true
    }
    return $false
}

function Replace-InFileRegex {
    param(
        [string]$FilePath,
        [string]$Pattern,
        [string]$Replacement,
        [string]$Description
    )

    if (-not (Test-Path $FilePath)) {
        Write-Step "File non trovato: $FilePath" -Color $colors.Warning
        return $false
    }

    $content = Get-Content $FilePath -Raw -Encoding UTF8
    if ($content -match $Pattern) {
        if ($WhatIf) {
            Write-Step "[WhatIf] $Description" -Color $colors.Info
        }
        else {
            $newContent = $content -replace $Pattern, $Replacement
            Set-Content $FilePath -Value $newContent -Encoding UTF8 -NoNewline
            Write-Step "$Description" -Color $colors.Success
        }
        return $true
    }
    return $false
}

function Replace-AllPlaceholders {
    param(
        [string]$FilePath,
        [hashtable]$Replacements
    )
    
    if (-not (Test-Path $FilePath)) { return 0 }
    
    $content = Get-Content $FilePath -Raw -Encoding UTF8
    $originalContent = $content
    $replacementCount = 0
    
    foreach ($key in $Replacements.Keys) {
        if ($content -match [regex]::Escape($key)) {
            $content = $content -replace [regex]::Escape($key), $Replacements[$key]
            $replacementCount++
        }
    }
    
    if ($content -ne $originalContent -and -not $WhatIf) {
        Set-Content $FilePath -Value $content -Encoding UTF8 -NoNewline
    }
    
    return $replacementCount
}

# ─────────────────────────────────────────────────────────────────────────────
# MAIN
# ─────────────────────────────────────────────────────────────────────────────

$scriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $scriptDir

Write-Host "`n" -NoNewline
Write-Host "╔═══════════════════════════════════════════════════════════════╗" -ForegroundColor $colors.Header
Write-Host "║          FLUTTER TEMPLATE INITIALIZER v2.0                    ║" -ForegroundColor $colors.Header
Write-Host "╚═══════════════════════════════════════════════════════════════╝" -ForegroundColor $colors.Header

Write-Host "`nConfigurazione:" -ForegroundColor White
Write-Host "  App Name:        " -NoNewline -ForegroundColor DarkGray
Write-Host $AppName -ForegroundColor White
Write-Host "  Package Name:    " -NoNewline -ForegroundColor DarkGray
Write-Host $PackageName -ForegroundColor White
Write-Host "  Bundle ID:       " -NoNewline -ForegroundColor DarkGray
Write-Host $BundleId -ForegroundColor White
Write-Host "  Deep Link:       " -NoNewline -ForegroundColor DarkGray
Write-Host "${DeepLinkScheme}://" -ForegroundColor White
Write-Host "  Reset Version:   " -NoNewline -ForegroundColor DarkGray
Write-Host $ResetVersion -ForegroundColor White

if ($WhatIf) {
    Write-Host "`n  [MODALITÀ SIMULAZIONE - Nessuna modifica verrà applicata]" -ForegroundColor $colors.Warning
}

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "1. Aggiornamento pubspec.yaml"
# ─────────────────────────────────────────────────────────────────────────────

$pubspecPath = "pubspec.yaml"
Replace-InFileRegex -FilePath $pubspecPath `
    -Pattern "^name:\s*vaultflow_app" `
    -Replacement "name: $PackageName" `
    -Description "Nome package"

Replace-InFileRegex -FilePath $pubspecPath `
    -Pattern "description:\s*>[\s\S]*?publish_to:" `
    -Replacement "description: >-`n  $Description`npublish_to:" `
    -Description "Descrizione"

if ($ResetVersion) {
    Replace-InFileRegex -FilePath $pubspecPath `
        -Pattern "version:\s*[\d.]+\+\d+" `
        -Replacement "version: 1.0.0+1" `
        -Description "Reset versione a 1.0.0+1"
}

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "2. Aggiornamento Android Configuration"
# ─────────────────────────────────────────────────────────────────────────────

$buildGradlePath = "android/app/build.gradle.kts"
Replace-InFile -FilePath $buildGradlePath `
    -OldValue 'namespace = "com.vaultflow.app"' `
    -NewValue "namespace = `"$BundleId`"" `
    -Description "Android namespace"

Replace-InFile -FilePath $buildGradlePath `
    -OldValue 'applicationId = "com.vaultflow.app"' `
    -NewValue "applicationId = `"$BundleId`"" `
    -Description "Android applicationId"

$manifestPath = "android/app/src/main/AndroidManifest.xml"
Replace-InFile -FilePath $manifestPath `
    -OldValue 'android:scheme="vaultflow"' `
    -NewValue "android:scheme=`"$DeepLinkScheme`"" `
    -Description "Android deep link scheme"

Replace-InFile -FilePath $manifestPath `
    -OldValue 'android:name="com.vaultflow.app' `
    -NewValue "android:name=`"$BundleId" `
    -Description "Android meta-data namespace"

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "3. Aggiornamento iOS Configuration"
# ─────────────────────────────────────────────────────────────────────────────

$pbxprojPath = "ios/Runner.xcodeproj/project.pbxproj"
Replace-InFile -FilePath $pbxprojPath `
    -OldValue 'PRODUCT_BUNDLE_IDENTIFIER = com.vaultflow.app' `
    -NewValue "PRODUCT_BUNDLE_IDENTIFIER = $BundleId" `
    -Description "iOS PRODUCT_BUNDLE_IDENTIFIER (Runner)"

Replace-InFile -FilePath $pbxprojPath `
    -OldValue 'PRODUCT_BUNDLE_IDENTIFIER = com.vaultflow.app.RunnerTests' `
    -NewValue "PRODUCT_BUNDLE_IDENTIFIER = $BundleId.RunnerTests" `
    -Description "iOS PRODUCT_BUNDLE_IDENTIFIER (Tests)"

Replace-InFile -FilePath $pbxprojPath `
    -OldValue 'INFOPLIST_KEY_CFBundleDisplayName = "VaultFlow"' `
    -NewValue "INFOPLIST_KEY_CFBundleDisplayName = `"$AppName`"" `
    -Description "iOS CFBundleDisplayName"

$infoPlistPath = "ios/Runner/Info.plist"
Replace-InFileRegex -FilePath $infoPlistPath `
    -Pattern "<key>CFBundleDisplayName</key>\s*<string>[^<]+</string>" `
    -Replacement "<key>CFBundleDisplayName</key>`n`t<string>$AppName</string>" `
    -Description "Info.plist CFBundleDisplayName"

Replace-InFileRegex -FilePath $infoPlistPath `
    -Pattern "<key>CFBundleName</key>\s*<string>[^<]+</string>" `
    -Replacement "<key>CFBundleName</key>`n`t<string>$PackageName</string>" `
    -Description "Info.plist CFBundleName"

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "4. Aggiornamento App Config"
# ─────────────────────────────────────────────────────────────────────────────

$appConfigPath = "assets/config/app_config.yaml"
Replace-InFileRegex -FilePath $appConfigPath `
    -Pattern 'APP_NAME:\s*"[^"]+"' `
    -Replacement "APP_NAME: `"$AppName`"" `
    -Description "APP_NAME in app_config.yaml"

Replace-InFileRegex -FilePath $appConfigPath `
    -Pattern 'API_RELEASE_URL:\s*"[^"]+"' `
    -Replacement "API_RELEASE_URL: `"$ApiUrl`"" `
    -Description "API_RELEASE_URL in app_config.yaml"

Replace-InFileRegex -FilePath $appConfigPath `
    -Pattern 'PRIVACY_URL:\s*"[^"]+"' `
    -Replacement "PRIVACY_URL: `"$PrivacyUrl`"" `
    -Description "PRIVACY_URL in app_config.yaml"

if ($ResetVersion) {
    Replace-InFileRegex -FilePath $appConfigPath `
        -Pattern 'APP_VERSION:\s*"[^"]+"' `
        -Replacement "APP_VERSION: `"1.0.0`"" `
        -Description "APP_VERSION reset a 1.0.0"
    
    Replace-InFileRegex -FilePath $appConfigPath `
        -Pattern 'APP_BUILD:\s*"[^"]+"' `
        -Replacement "APP_BUILD: `"1`"" `
        -Description "APP_BUILD reset a 1"
}

# Aggiorna anche il fallback in app_config.dart
$appConfigDartPath = "lib/app/config/app_config.dart"
Replace-InFile -FilePath $appConfigDartPath `
    -OldValue "fallback: 'VaultFlow'" `
    -NewValue "fallback: '$AppName'" `
    -Description "Fallback APP_NAME in app_config.dart"

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "5. Aggiornamento Firebase Options"
# ─────────────────────────────────────────────────────────────────────────────

$firebasePath = "lib/firebase_options.dart"
if (Test-Path $firebasePath) {
    Replace-InFile -FilePath $firebasePath `
        -OldValue "iosBundleId: 'com.vaultflow.app'" `
        -NewValue "iosBundleId: '$BundleId'" `
        -Description "Firebase iosBundleId"
}

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "6. Aggiornamento Import Dart"
# ─────────────────────────────────────────────────────────────────────────────

$dartFiles = Get-ChildItem -Path "lib" -Filter "*.dart" -Recurse
$dartFilesTest = Get-ChildItem -Path "test" -Filter "*.dart" -Recurse -ErrorAction SilentlyContinue
$dartFilesTools = Get-ChildItem -Path "lib/tools" -Filter "*.dart" -Recurse -ErrorAction SilentlyContinue

$allDartFiles = @($dartFiles) + @($dartFilesTest) + @($dartFilesTools) | Where-Object { $_ -ne $null }
$totalFiles = $allDartFiles.Count
$modifiedFiles = 0

if (-not $WhatIf) {
    Write-Step "Elaborazione $totalFiles file Dart..." -Color $colors.Info
    
    # Pattern da sostituire nei file Dart
    $dartReplacements = @{
        "package:vaultflow_app"        = "package:$PackageName"
        "vaultflow_foreground_service" = "${DeepLinkScheme}_foreground_service"
        "VaultFlow Location Tracking"  = "$AppName Background Service"
        "VaultFlow Background Service" = "$AppName Background Service"
    }
    
    foreach ($file in $allDartFiles) {
        $content = Get-Content $file.FullName -Raw -Encoding UTF8
        $original = $content
        
        foreach ($key in $dartReplacements.Keys) {
            if ($content -match [regex]::Escape($key)) {
                $content = $content -replace [regex]::Escape($key), $dartReplacements[$key]
            }
        }
        
        if ($content -ne $original) {
            Set-Content $file.FullName -Value $content -Encoding UTF8 -NoNewline
            $modifiedFiles++
        }
    }
    
    Write-Step "Modificati $modifiedFiles file su $totalFiles" -Color $colors.Success
}
else {
    $filesToModify = $allDartFiles | Where-Object {
        (Get-Content $_.FullName -Raw -Encoding UTF8) -match "package:vaultflow_app"
    }
    Write-Step "[WhatIf] Verranno modificati $($filesToModify.Count) file su $totalFiles" -Color $colors.Info
}

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "7. Aggiornamento Documentazione e Protocolli"
# ─────────────────────────────────────────────────────────────────────────────

$docFiles = Get-ChildItem -Path "docs" -Filter "*.md" -Recurse -ErrorAction SilentlyContinue
$protocolFiles = Get-ChildItem -Path "protocols" -Include "*.md", "*.json" -Recurse -ErrorAction SilentlyContinue

$allDocFiles = @($docFiles) + @($protocolFiles) | Where-Object { $_ -ne $null }
$docModified = 0

if (-not $WhatIf -and $allDocFiles.Count -gt 0) {
    Write-Step "Elaborazione $($allDocFiles.Count) file documentazione..." -Color $colors.Info
    
    foreach ($file in $allDocFiles) {
        $count = Replace-AllPlaceholders -FilePath $file.FullName -Replacements $templateValues
        if ($count -gt 0) { $docModified++ }
    }
    
    Write-Step "Aggiornati $docModified file documentazione" -Color $colors.Success
}

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "8. Pulizia Cache e Generazione"
# ─────────────────────────────────────────────────────────────────────────────

if (-not $WhatIf) {
    Write-Step "Pulizia cache Flutter..." -Color $colors.Info
    
    # Rimuovi cartelle build
    $foldersToRemove = @(
        ".dart_tool",
        "build",
        "android/.gradle",
        "android/app/build",
        "ios/Pods",
        "ios/.symlinks"
    )
    
    foreach ($folder in $foldersToRemove) {
        if (Test-Path $folder) {
            Remove-Item $folder -Recurse -Force -ErrorAction SilentlyContinue
            Write-Step "Rimosso: $folder" -Color DarkGray
        }
    }
    
    # Esegui flutter pub get
    Write-Step "Esecuzione flutter pub get..." -Color $colors.Info
    $null = flutter pub get 2>&1
    
    if ($LASTEXITCODE -eq 0) {
        Write-Step "flutter pub get completato" -Color $colors.Success
    }
    else {
        Write-Step "Errore in flutter pub get - esegui manualmente" -Color $colors.Warning
    }
}

# ─────────────────────────────────────────────────────────────────────────────
Write-Header "Completato!"
# ─────────────────────────────────────────────────────────────────────────────

Write-Host "`nProssimi passi:" -ForegroundColor White
Write-Host "  1. Sostituisci gli assets in assets/logo/ con il tuo logo" -ForegroundColor DarkGray
Write-Host "  2. Crea assets/config/app_config.local.yaml con le tue configurazioni" -ForegroundColor DarkGray
Write-Host "  3. Configura Firebase (flutterfire configure) se necessario" -ForegroundColor DarkGray
Write-Host "  4. Esegui: flutter pub run build_runner build" -ForegroundColor DarkGray
Write-Host "  5. Esegui: flutter run" -ForegroundColor DarkGray
Write-Host ""
