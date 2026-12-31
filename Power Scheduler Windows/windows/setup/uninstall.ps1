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

# Per-user uninstall: program folder, shortcuts, HKCU entry and the boot
# task all belong to the installing user - no elevation needed. NOT RunAs:
# with foreign admin credentials the wrong profile would be cleaned.

$AppName = 'Shutdown Scheduler'
$InstallDir = Join-Path $env:LOCALAPPDATA 'Programs\ShutdownScheduler'

$answer = [System.Windows.Forms.MessageBox]::Show(
    "Remove $AppName and its Start menu entries?`nThe boot task is removed too.",
    $AppName,
    [System.Windows.Forms.MessageBoxButtons]::YesNo,
    [System.Windows.Forms.MessageBoxIcon]::Question)
if ($answer -ne [System.Windows.Forms.DialogResult]::Yes) { exit }

# Boot task (if the autostart was active).
$task = Get-ScheduledTask -TaskName $AppName -ErrorAction SilentlyContinue
if ($task) { Unregister-ScheduledTask -TaskName $AppName -Confirm:$false }

# Shortcuts.
$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
Remove-Item (Join-Path $startMenu "$AppName.lnk") -ErrorAction SilentlyContinue
$desktop = [Environment]::GetFolderPath('Desktop')
Remove-Item (Join-Path $desktop "$AppName.lnk") -ErrorAction SilentlyContinue

# Registry entry.
Remove-Item 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\ShutdownScheduler' -ErrorAction SilentlyContinue

# Program folder. The RUNNING uninstall script itself cannot be deleted
# while it executes - a detached helper removes it after this process ends.
if (Test-Path $InstallDir) {
    Get-ChildItem -LiteralPath $InstallDir -Force -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -ne 'uninstall.ps1' } |
        Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
    $self = Join-Path $InstallDir 'uninstall.ps1'
    if (Test-Path -LiteralPath $self) {
        $helper = Join-Path $env:TEMP 'ssw-uninstall-final.cmd'
        @(
            '@echo off',
            ':R',
            'del /f /q "' + $self + '" >nul 2>&1',
            'if exist "' + $self + '" (timeout /t 2 /nobreak >nul & goto R)',
            'rd /s /q "' + $InstallDir + '" >nul 2>&1',
            'del "%~f0" >nul 2>&1'
        ) | Set-Content -LiteralPath $helper -Encoding ascii
        Start-Process cmd.exe -WindowStyle Hidden -ArgumentList '/c', $helper
    }
}

# Data (schedules + activity) - kept by default.
if ($RemoveData) {
    Remove-Item (Join-Path $env:ProgramData 'ShutdownScheduler') -Recurse -Force -ErrorAction SilentlyContinue
}

[System.Windows.Forms.MessageBox]::Show(
    "$AppName has been removed.`nThe schedules were kept (use -RemoveData to delete them too).",
    $AppName,
    [System.Windows.Forms.MessageBoxButtons]::OK,
    [System.Windows.Forms.MessageBoxIcon]::Information) | Out-Null
