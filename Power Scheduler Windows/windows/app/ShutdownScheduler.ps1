# Made with Open Code (AI) for the world
# ============================================================================
# Windows Shutdown Scheduler - launcher
# ============================================================================
# Starts the Windows port of the Linux "Power Scheduler (system)":
# schedules reboots and shutdowns, quick actions, activity log and the
# "reboot duration" countdown. Asks for administrator rights itself
# (reboot/shutdown need them) and then opens the WinForms window.
# ============================================================================

$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $MyInvocation.MyCommand.Path
if (Test-Path (Join-Path $root 'windowsscheduler')) {
    $app = Join-Path $root 'windowsscheduler'
} else {
    # Installed layout: everything lives next to the EXE.
    $app = $root
}

Add-Type -AssemblyName System.Windows.Forms

# --- administrator rights -----------------------------------------------
$principal = New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if (-not $principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
    $relaunch = 'powershell.exe -NoProfile -ExecutionPolicy Bypass -File "' + $PSCommandPath + '"'
    if ($MyInvocation.MyCommand.Path -like '*.ps1') {
        Start-Process -FilePath 'powershell.exe' -ArgumentList $relaunch.Replace('powershell.exe ', '') -Verb RunAs
    } else {
        Start-Process -FilePath $PSCommandPath -Verb RunAs
    }
    exit
}

# --- console hidden -----------------------------------------------------
Add-Type -Namespace Win32 -Name Native -MemberDefinition @'
[DllImport("user32.dll")] public static extern bool ShowWindow(IntPtr hWnd, int nCmdShow);
'@
[void][Win32.Native]::ShowWindow([System.Diagnostics.Process]::GetCurrentProcess().MainWindowHandle, 0)

# --- run -----------------------------------------------------------------
. (Join-Path $app 'Core.ps1')
. (Join-Path $app 'Gui.ps1')
Run-MainWindow
