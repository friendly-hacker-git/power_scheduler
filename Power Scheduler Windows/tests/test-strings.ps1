# Made with Open Code (AI) for the world
# ============================================================================
# Shutdown Scheduler - strings test (language tables)
# ============================================================================
# Mirrors the Windows Updater language test: completeness + placeholder
# preservation + language resolution. Run with PowerShell:
#     powershell -ExecutionPolicy Bypass -File .\tests\test-strings.ps1
# ============================================================================

$script:Here = Split-Path -Parent $PSScriptRoot
. (Join-Path $script:Here 'windowsscheduler\lang\strings.ps1')

$failures = 0
function Assert([string]$Name, [bool]$Condition) {
    if ($Condition) {
        Write-Output ("PASS  " + $Name)
    } else {
        Write-Output ("FAIL  " + $Name)
        $script:failures++
    }
}

$enTable = $script:LanguageTables[$script:FallbackLanguage]
$keyCount = $enTable.Keys.Count
Assert ("fallback language has all $keyCount strings") ($keyCount -eq 51)

$badLangs = @()
$badPlaceholders = @()
foreach ($lang in $script:LanguageTables.Keys) {
    $s = Get-Strings $lang
    # merged table must be complete for every language
    foreach ($k in $enTable.Keys) {
        if (-not $s.Table.ContainsKey($k) -or [string]::IsNullOrEmpty([string]$s.Table[$k])) {
            $badLangs += "$lang missing $k"
        }
    }
    # placeholders from English must survive in every translation
    foreach ($k in @('onceOn', 'everyDays', 'nextRun', 'addDialogTitle', 'deleteAsk', 'sysTime', 'runReload')) {
        $enPh = [regex]::Matches([string]$enTable[$k], '\{\d\}')
        $mine = [string]$s.Table[$k]
        foreach ($ph in $enPh) {
            if ($mine -notlike "*$($ph.Value)*") { $badPlaceholders += "$lang $k lacks $($ph.Value)" }
        }
    }
}
Assert "all $($script:LanguageTables.Count) languages merge to a complete table" ($badLangs.Count -eq 0)
if ($badLangs.Count -gt 0) { Write-Output ("      -> " + (($badLangs | Select-Object -First 3) -join '; ')) }
Assert "all translations keep their {0}/{1} placeholders" ($badPlaceholders.Count -eq 0)
if ($badPlaceholders.Count -gt 0) { Write-Output ("      -> " + (($badPlaceholders | Select-Object -First 3) -join '; ')) }

$sAuto = Get-Strings 'auto'
Assert 'auto resolves to some language' ($sAuto.Language -ne '')
$sXX = Get-Strings 'xx-XX'
Assert 'unknown code falls back to en-US' ($sXX.Language -eq 'en-US')
$sShort = Get-Strings 'de'
Assert 'short code de resolves to de-DE' ($sShort.Language -eq 'de-DE')

# Day list parses to 7 entries in every language
$badDays = @()
foreach ($lang in $script:LanguageTables.Keys) {
    $parts = ([string]$script:LanguageTables[$lang]['daysShort']).Split(',')
    if ($parts.Count -ne 7) { $badDays += $lang }
}
Assert 'daysShort has 7 entries in every language' ($badDays.Count -eq 0)

if ($failures -eq 0) {
    Write-Output "ALL STRINGS TESTS PASSED"
    exit 0
}
Write-Output "SOME TESTS FAILED"
exit 1
