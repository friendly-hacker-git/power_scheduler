# Made with Open Code (AI) for the world
# ============================================================================
# Shutdown Scheduler (Windows) - Uninstaller-EXE-Einstieg
# ============================================================================
# Wird als eigene "Shutdown Scheduler Uninstall.exe" gebaut (SFX-Einstieg):
# entfernt Programm, Verknuepfungen, Boot-Task, Firewall-Regeln und den
# Registry-Eintrag. Die Daten (Zeitplaene) bleiben standardmaessig erhalten.
# ============================================================================

$ErrorActionPreference = 'Continue'
Add-Type -AssemblyName System.Windows.Forms

$AppName = 'Shutdown Scheduler'
$installDir = Join-Path $env:LOCALAPPDATA 'Programs\ShutdownScheduler'

$answer = [Windows.Forms.MessageBox]::Show(
    "Remove $AppName and its Start menu entries?`nThe boot task and firewall rules are removed too.`nThe schedules (ProgramData) are KEPT.",
    $AppName,
    [Windows.Forms.MessageBoxButtons]::YesNo,
    [Windows.Forms.MessageBoxIcon]::Question)
if ($answer -ne [Windows.Forms.DialogResult]::Yes) { exit }

# Boot-Task (falls aktiv).
$task = Get-ScheduledTask -TaskName $AppName -ErrorAction SilentlyContinue
if ($task) { Unregister-ScheduledTask -TaskName $AppName -Confirm:$false }

# Firewall-Regeln.
netsh advfirewall firewall delete rule name="$AppName" | Out-Null

# Verknuepfungen.
$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
Remove-Item (Join-Path $startMenu "$AppName.lnk") -ErrorAction SilentlyContinue
Remove-Item (Join-Path $startMenu "$AppName Uninstall.lnk") -ErrorAction SilentlyContinue
$desktop = [Environment]::GetFolderPath('Desktop')
Remove-Item (Join-Path $desktop "$AppName.lnk") -ErrorAction SilentlyContinue

# Registry-Eintrag.
Remove-Item 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\ShutdownScheduler' -ErrorAction SilentlyContinue

# Programmordner.
if (Test-Path $installDir) { Remove-Item $installDir -Recurse -Force }

[Windows.Forms.MessageBox]::Show(
    "$AppName has been removed.`nThe schedules were kept.",
    $AppName,
    [Windows.Forms.MessageBoxButtons]::OK,
    [Windows.Forms.MessageBoxIcon]::Information) | Out-Null
