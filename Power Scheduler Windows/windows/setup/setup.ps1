# Made with Open Code (AI) for the world
# ============================================================================
# Shutdown Scheduler (Windows) - Setup (laeuft aus dem Install-SFX heraus)
# ============================================================================
# Installiert die App-EXE (mit eingebettetem Uninstaller) nach
# %LOCALAPPDATA%\Programs\ShutdownScheduler, legt die Startmenue-Verknuepfung
# an (optional Desktop) und registriert den Deinstaller in "Apps & Features".
# Per-User-Installation: keine Admin-Rechte, keine Firewall-Regeln noetig
# (das Programm oeffnet keine Ports).
# ============================================================================

param([switch]$DesktopShortcut)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Windows.Forms

$AppName = 'Shutdown Scheduler'
# File names as shipped inside the setup SFX (build.json outputs, no spaces).
$ExeName = 'Shutdown_Scheduler.exe'
$UninstallExeName = 'Shutdown_Scheduler_Uninstall.exe'
$installDir = Join-Path $env:LOCALAPPDATA 'Programs\ShutdownScheduler'
$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'

$sourceExe = Join-Path $PSScriptRoot $ExeName
$sourceUninstall = Join-Path $PSScriptRoot $UninstallExeName

if (-not (Test-Path -LiteralPath $sourceExe)) {
    throw 'The program file is missing from the install package.'
}

New-Item -ItemType Directory -Path $installDir -Force | Out-Null
Copy-Item -LiteralPath $sourceExe -Destination (Join-Path $installDir $ExeName) -Force
if (Test-Path -LiteralPath $sourceUninstall) {
    Copy-Item -LiteralPath $sourceUninstall -Destination (Join-Path $installDir $UninstallExeName) -Force
}

# Firewall: not needed - the program opens no network ports, so no rules
# are created (an unelevated netsh call would fail silently anyway).

# Startmenue (+ optional Desktop).
if (-not (Test-Path -LiteralPath $startMenu)) {
    New-Item -ItemType Directory -Path $startMenu -Force | Out-Null
}
$shell = New-Object -ComObject WScript.Shell
$shortcut = $shell.CreateShortcut((Join-Path $startMenu ($AppName + '.lnk')))
$shortcut.TargetPath = Join-Path $installDir $ExeName
$shortcut.WorkingDirectory = $installDir
$shortcut.Description = 'Schedule reboots and shutdowns for Windows'
$shortcut.Save()

if ($DesktopShortcut) {
    $desktop = [Environment]::GetFolderPath('Desktop')
    $deskShortcut = $shell.CreateShortcut((Join-Path $desktop ($AppName + '.lnk')))
    $deskShortcut.TargetPath = $shortcut.TargetPath
    $deskShortcut.WorkingDirectory = $installDir
    $deskShortcut.Save()
}

# Deinstaller-Verknuepfung + Registry-Eintrag ("Apps & Features").
$uninstallExe = Join-Path $installDir $UninstallExeName
if (Test-Path -LiteralPath $uninstallExe) {
    $uninstallShortcut = $shell.CreateShortcut((Join-Path $startMenu ($AppName + ' Uninstall.lnk')))
    $uninstallShortcut.TargetPath = $uninstallExe
    $uninstallShortcut.WorkingDirectory = $installDir
    $uninstallShortcut.Save()
}

$regKey = 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\ShutdownScheduler'
New-Item -Path $regKey -Force | Out-Null
Set-ItemProperty $regKey -Name DisplayName -Value $AppName
Set-ItemProperty $regKey -Name DisplayVersion -Value '1.0.1'
Set-ItemProperty $regKey -Name Publisher -Value 'Open Code (AI) with @FriendlyHacker'
Set-ItemProperty $regKey -Name NoModify -Value 1
Set-ItemProperty $regKey -Name NoRepair -Value 1
Set-ItemProperty $regKey -Name DisplayIcon -Value (Join-Path $installDir $ExeName)
if (Test-Path -LiteralPath $uninstallExe) {
    Set-ItemProperty $regKey -Name UninstallString -Value ('"' + $uninstallExe + '"')
}

[Windows.Forms.MessageBox]::Show(
    "The application has been installed.`nStart: Start menu > $AppName`nUninstall: Start menu > $AppName Uninstall (or Apps & Features)",
    $AppName,
    [Windows.Forms.MessageBoxButtons]::OK,
    [Windows.Forms.MessageBoxIcon]::Information) | Out-Null
