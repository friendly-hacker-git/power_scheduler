# Made with Open Code (AI) for the world
# ============================================================================
# Windows Shutdown Scheduler - uninstaller
# ============================================================================
# Called from "Apps & features" (or directly). Removes the program, the
# shortcuts, the firewall rules, the boot task and the registry entry.
# The schedules/activity data in ProgramData can be kept (-KeepData is the
# default; -RemoveData deletes them too).
# ============================================================================

param([switch]$RemoveData)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Windows.Forms

$principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    Start-Process -FilePath 'powershell.exe' `
        -ArgumentList "-NoProfile -ExecutionPolicy Bypass -File `"$PSCommandPath`"" -Verb RunAs
    exit
}

$AppName = 'Shutdown Scheduler'
$InstallDir = Join-Path $env:LOCALAPPDATA 'Programs\ShutdownScheduler'

$answer = [System.Windows.Forms.MessageBox]::Show(
    "Remove $AppName and its Start menu entries?`nThe boot task and firewall rules are removed too.",
    $AppName,
    [System.Windows.Forms.MessageBoxButtons]::YesNo,
    [System.Windows.Forms.MessageBoxIcon]::Question)
if ($answer -ne [System.Windows.Forms.DialogResult]::Yes) { exit }

# Boot task (if the autostart was active).
$task = Get-ScheduledTask -TaskName $AppName -ErrorAction SilentlyContinue
if ($task) { Unregister-ScheduledTask -TaskName $AppName -Confirm:$false }

# Firewall rules.
netsh advfirewall firewall delete rule name="$AppName" | Out-Null

# Shortcuts.
$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
Remove-Item (Join-Path $startMenu "$AppName.lnk") -ErrorAction SilentlyContinue
$desktop = [Environment]::GetFolderPath('Desktop')
Remove-Item (Join-Path $desktop "$AppName.lnk") -ErrorAction SilentlyContinue

# Registry entry.
Remove-Item 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\ShutdownScheduler' -ErrorAction SilentlyContinue

# Program folder.
if (Test-Path $InstallDir) { Remove-Item $InstallDir -Recurse -Force }

# Data (schedules + activity) - kept by default.
if ($RemoveData) {
    Remove-Item (Join-Path $env:ProgramData 'ShutdownScheduler') -Recurse -Force -ErrorAction SilentlyContinue
}

[System.Windows.Forms.MessageBox]::Show(
    "$AppName has been removed.`nThe schedules were kept (use -RemoveData to delete them too).",
    $AppName,
    [System.Windows.Forms.MessageBoxButtons]::OK,
    [System.Windows.Forms.MessageBoxIcon]::Information) | Out-Null
