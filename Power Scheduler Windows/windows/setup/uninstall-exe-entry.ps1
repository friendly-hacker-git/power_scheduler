# Made with Open Code (AI) for the world
# ============================================================================
# Shutdown Scheduler (Windows) - Uninstaller-EXE-Einstieg
# ============================================================================
# Wird als eigene "Shutdown_Scheduler_Uninstall.exe" gebaut (SFX-Einstieg):
# entfernt Programm, Verknuepfungen, Boot-Task und den Registry-Eintrag.
# Die Daten (Zeitplaene) bleiben standardmaessig erhalten.
# ============================================================================

$ErrorActionPreference = 'Continue'
Add-Type -AssemblyName System.Windows.Forms

$AppName = 'Shutdown Scheduler'
$UninstallSelfName = 'Shutdown_Scheduler_Uninstall.exe'
$installDir = Join-Path $env:LOCALAPPDATA 'Programs\ShutdownScheduler'

$answer = [Windows.Forms.MessageBox]::Show(
    "Remove $AppName and its Start menu entries?`nThe boot task is removed too.`nThe schedules (ProgramData) are KEPT.",
    $AppName,
    [Windows.Forms.MessageBoxButtons]::YesNo,
    [Windows.Forms.MessageBoxIcon]::Question)
if ($answer -ne [Windows.Forms.DialogResult]::Yes) { exit }

# Boot-Task (falls aktiv).
$task = Get-ScheduledTask -TaskName $AppName -ErrorAction SilentlyContinue
if ($task) { Unregister-ScheduledTask -TaskName $AppName -Confirm:$false }

# Verknuepfungen.
$startMenu = Join-Path $env:APPDATA 'Microsoft\Windows\Start Menu\Programs'
Remove-Item (Join-Path $startMenu "$AppName.lnk") -ErrorAction SilentlyContinue
Remove-Item (Join-Path $startMenu "$AppName Uninstall.lnk") -ErrorAction SilentlyContinue
$desktop = [Environment]::GetFolderPath('Desktop')
Remove-Item (Join-Path $desktop "$AppName.lnk") -ErrorAction SilentlyContinue

# Registry-Eintrag.
Remove-Item 'HKCU:\Software\Microsoft\Windows\CurrentVersion\Uninstall\ShutdownScheduler' -ErrorAction SilentlyContinue

# Programmordner. Die gerade laufende Uninstaller-EXE selbst kann nicht
# geloescht werden, solange sie ausgefuehrt wird - ein abgekoppelter
# Helper entfernt sie kurze Zeit nach dem Ende dieses Prozesses.
if (Test-Path $installDir) {
    Get-ChildItem -LiteralPath $installDir -Force -ErrorAction SilentlyContinue |
        Where-Object { $_.Name -ne $UninstallSelfName } |
        Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
    $self = Join-Path $installDir $UninstallSelfName
    if (Test-Path -LiteralPath $self) {
        $helper = Join-Path $env:TEMP 'ssw-uninstall-final.cmd'
        @(
            '@echo off',
            ':R',
            'del /f /q "' + $self + '" >nul 2>&1',
            'if exist "' + $self + '" (timeout /t 2 /nobreak >nul & goto R)',
            'rd /s /q "' + $installDir + '" >nul 2>&1',
            'del "%~f0" >nul 2>&1'
        ) | Set-Content -LiteralPath $helper -Encoding ascii
        Start-Process cmd.exe -WindowStyle Hidden -ArgumentList '/c', $helper
    }
}

[Windows.Forms.MessageBox]::Show(
    "$AppName has been removed.`nThe schedules were kept.",
    $AppName,
    [Windows.Forms.MessageBoxButtons]::OK,
    [Windows.Forms.MessageBoxIcon]::Information) | Out-Null
