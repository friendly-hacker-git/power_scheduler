# Made with Open Code (AI) for the world
# ============================================================================
# Windows Shutdown Scheduler - EXE builder (PS2EXE)
# ============================================================================
# Builds "Shutdown Scheduler.exe" from ShutdownScheduler.ps1 so the program
# starts like a normal application (no PowerShell window, asks for
# administrator rights itself).
#
# Requirements (one-time, per machine):
#     Install-Module ps2exe -Scope CurrentUser
#
# Usage (PowerShell):
#     powershell -ExecutionPolicy Bypass -File .\make-exe.ps1
# ============================================================================

param([string]$IconFile = '')

$ErrorActionPreference = 'Stop'

$source = Join-Path $PSScriptRoot 'ShutdownScheduler.ps1'
$output = Join-Path $PSScriptRoot 'Shutdown Scheduler.exe'

if (-not (Test-Path $source)) {
    Write-Output "ERROR: ShutdownScheduler.ps1 not found next to make-exe.ps1."
    exit 1
}

$arguments = @{
    InputFile     = $source
    OutputFile    = $output
    NoConsole     = $true
    RequireAdmin  = $true
    Title         = 'Shutdown Scheduler'
    Description   = 'Schedule reboots and shutdowns for Windows'
    Company       = 'Open Code (AI)'
    Product       = 'Shutdown Scheduler'
}
if ($IconFile -ne '' -and (Test-Path $IconFile)) {
    $arguments.IconFile = $IconFile
}

Invoke-PS2EXE @arguments
if (Test-Path $output) {
    Write-Output "OK: $output"
} else {
    Write-Output "ERROR: the EXE was not built. Is ps2exe installed?"
    exit 1
}
