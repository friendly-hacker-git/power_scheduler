# Made with Open Code (AI) for the world
# ============================================================================
# Windows Shutdown Scheduler - installer
# ============================================================================
# Copies the program to %LOCALAPPDATA%\Programs\ShutdownScheduler, takes the
# EXE when it lies next to the sources, creates the Start menu shortcut and
# (with -DesktopShortcut) a desktop shortcut. The firewall exception for the
# EXE is created automatically (schtasks works without it, the EXE itself
# opens no port - the exception is purely precautionary for enterprise
# filters). No UAC problems: the installer asks for elevation itself.
#
# Usage (PowerShell, as admin):
#     powershell -ExecutionPolicy Bypass -File .\install.ps1
#     powershell ... -DesktopShortcut
# ============================================================================

param([switch]$DesktopShortcut)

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
$ExeName = 'Shutdown Scheduler.exe'
$SourceExe = Join-Path $PSScriptRoot $ExeName
$TargetExe = Join-Path $InstallDir $ExeName

New-Item -ItemType Directory -Path $InstallDir -Force | Out-Null

# Program: EXE (if built) or the scripts.
if (Test-Path $SourceExe) {
    Copy-Item $SourceExe $TargetExe -Force
    Copy-Item (Join-Path $PSScriptRoot 'ShutdownScheduler.ps1') $InstallDir -Force
    Copy-Item (Join-Path $PSScriptRoot 'windowsscheduler') $InstallDir -Force -Recurse
} else {
    Copy-Item (Join-Path $PSScriptRoot 'ShutdownScheduler.ps1') $InstallDir -Force
    Copy-Item (Join-Path $PSScriptRoot 'windowsscheduler') $InstallDir -Force -Recurse
    Write-Output "NOTE: $ExeName not found - the .ps1 launcher was installed instead."
    Write-Output '      Build it with make-exe.ps1 (ps2exe) for the full app feeling.'
}

# Firewall exception (precautionary; the program opens no ports itself).
if (Test-Path $TargetExe) {
    netsh advfirewall firewall add rule name="$AppName" dir=out action=allow program="$TargetExe" enable=yes | Out-Null
    netsh advfirewall firewall add rule name="$AppName" dir=in action=allow program="$TargetExe" enable=yes | Out-Null
}

# Start menu shortcut.
$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut((Join-Path $startMenu "$AppName.lnk"))
if (Test-Path $TargetExe) {
    $shortcut.TargetPath = $TargetExe
} else {
    $shortcut.TargetPath = 'powershell.exe'
    $shortcut.Arguments = '-NoProfile -ExecutionPolicy Bypass -File "' + (Join-Path $InstallDir 'ShutdownScheduler.ps1') + '"'
}
$shortcut.WorkingDirectory = $InstallDir
$shortcut.Description = 'Schedule reboots and shutdowns for Windows'
$shortcut.Save()

if ($DesktopShortcut) {
    $desktop = [Environment]::GetFolderPath('Desktop')
    $deskShortcut = $shell.CreateShortcut((Join-Path $desktop "$AppName.lnk"))
    $deskShortcut.TargetPath = $shortcut.TargetPath
    $deskShortcut.Arguments = $shortcut.Arguments
    $deskShortcut.WorkingDirectory = $InstallDir
    $deskShortcut.Save()
}

# Uninstaller for "Apps & features" (system settings).
$uninstallPs1 = Join-Path $InstallDir 'uninstall.ps1'
Copy-Item (Join-Path $PSScriptRoot 'uninstall.ps1') $uninstallPs1 -Force
$regKey = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\ShutdownScheduler'
New-Item -Path $regKey -Force | Out-Null
Set-ItemProperty $regKey -Name DisplayName -Value $AppName
Set-ItemProperty $regKey -Name DisplayVersion -Value '1.0.0'
Set-ItemProperty $regKey -Name Publisher -Value 'Open Code (AI) with @FriendlyHacker'
Set-ItemProperty $regKey -Name NoModify -Value 1
Set-ItemProperty $regKey -Name NoRepair -Value 1
if (Test-Path $TargetExe) {
    Set-ItemProperty $regKey -Name DisplayIcon -Value $TargetExe
}
Set-ItemProperty $regKey -Name UninstallString -Value ('powershell.exe -NoProfile -ExecutionPolicy Bypass -File "' + $uninstallPs1 + '"')

[System.Windows.Forms.MessageBox]::Show(
    "The application has been installed.`nStart: Start menu > $AppName`nUninstall: Start menu > Settings > Apps & features",
    $AppName,
    [System.Windows.Forms.MessageBoxButtons]::OK,
    [System.Windows.Forms.MessageBoxIcon]::Information) | Out-Null
