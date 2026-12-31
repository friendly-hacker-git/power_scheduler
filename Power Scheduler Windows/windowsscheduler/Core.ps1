# Made with Open Code (AI) for the world
# ============================================================================
# Windows Shutdown Scheduler - core (config, schedules, actions, activity)
# ============================================================================
# Mirror of the Linux "Power Scheduler (system)":
#   - schedules.json with "once" and "weekly" entries per action
#     (reboot/shutdown), enabled flag, last_run marker
#   - a background scheduler thread checks the clock every 20 seconds
#   - quick actions reboot/shutdown with confirmation
#   - activity log with the last entries
#   - "reboot duration" countdown that reloads to a clean state
# Data lives in $env:ProgramData\ShutdownScheduler (config + activity).
# ============================================================================

$script:AppName = 'Shutdown Scheduler'
$script:AppVersion = '1.0.0'
$script:DataDir = Join-Path $env:ProgramData 'ShutdownScheduler'
$script:ConfigFile = Join-Path $script:DataDir 'schedules.json'
$script:ActivityFile = Join-Path $script:DataDir 'activity.json'
$script:StateFile = Join-Path $script:DataDir 'state.json'
$script:Branding = 'Made with Open Code (AI) for the world'

# ----------------------------------------------------------------------------
# Config / state helpers
# ----------------------------------------------------------------------------

function Initialize-DataDir {
    if (-not (Test-Path $script:DataDir)) {
        New-Item -ItemType Directory -Path $script:DataDir -Force | Out-Null
    }
}

function Get-Config {
    Initialize-DataDir
    $config = @{ reboot = @(); shutdown = @(); reboot_duration = 300; language = 'auto' }
    if (Test-Path $script:ConfigFile) {
        try {
            $raw = Get-Content $script:ConfigFile -Raw -Encoding UTF8 | ConvertFrom-Json
            if ($raw.reboot) { $config.reboot = @($raw.reboot) }
            if ($raw.shutdown) { $config.shutdown = @($raw.shutdown) }
            if ($raw.reboot_duration) { $config.reboot_duration = [int]$raw.reboot_duration }
            if ($raw.language) { $config.language = [string]$raw.language }
        } catch {
            # Broken config: keep defaults, the file is rewritten on save.
        }
    }
    return $config
}

function Save-Config($config) {
    Initialize-DataDir
    $config | ConvertTo-Json -Depth 6 | Set-Content $script:ConfigFile -Encoding UTF8
}

function Get-State {
    Initialize-DataDir
    $state = @{ }
    if (Test-Path $script:StateFile) {
        try {
            $state = Get-Content $script:StateFile -Raw -Encoding UTF8 | ConvertFrom-Json
        } catch { $state = @{ } }
    }
    return $state
}

function Save-State($state) {
    Initialize-DataDir
    $state | ConvertTo-Json -Depth 4 | Set-Content $script:StateFile -Encoding UTF8
}

# ----------------------------------------------------------------------------
# Activity log
# ----------------------------------------------------------------------------

function Add-Activity([string]$Action, [string]$Status, [string]$Detail, [string]$Source) {
    Initialize-DataDir
    $entries = @()
    if (Test-Path $script:ActivityFile) {
        try {
            $entries = @(Get-Content $script:ActivityFile -Raw -Encoding UTF8 | ConvertFrom-Json)
        } catch { $entries = @() }
    }
    $entry = [ordered]@{
        time   = (Get-Date).ToString('yyyy-MM-dd HH:mm:ss')
        action = $Action
        status = $Status
        detail = $Detail
        source = $Source
    }
    $entries = @($entries + [pscustomobject]$entry)
    if ($entries.Count -gt 50) { $entries = $entries[-50..-1] }
    $entries | ConvertTo-Json -Depth 4 | Set-Content $script:ActivityFile -Encoding UTF8
}

function Get-Activity {
    Initialize-DataDir
    if (-not (Test-Path $script:ActivityFile)) { return @() }
    try {
        return @(Get-Content $script:ActivityFile -Raw -Encoding UTF8 | ConvertFrom-Json)
    } catch { return @() }
}

# ----------------------------------------------------------------------------
# Schedules
# ----------------------------------------------------------------------------

function New-Schedule([string]$Type, [string]$Action, [string]$Date, [string]$Time, [int[]]$Days) {
    return [ordered]@{
        id       = [guid]::NewGuid().ToString('N').Substring(0, 8)
        type     = $Type          # 'once' | 'weekly'
        action   = $Action        # 'reboot' | 'shutdown'
        date     = $Date          # yyyy-MM-dd (once)
        time     = $Time          # HH:mm
        days     = @($Days)       # 1..7 (weekly; 1 = Monday)
        enabled  = $true
        last_run = ''
    }
}

function Test-ScheduleDue($item, [datetime]$Now) {
    if (-not $item.enabled) { return $false }
    $time = $item.time
    if (-not ($time -match '^\d{1,2}:\d{2}$')) { return $false }
    $parts = $time.Split(':')
    $hour = [int]$parts[0]; $minute = [int]$parts[1]

    if ($item.type -eq 'once') {
        $slot = [datetime]::ParseExact($item.date, 'yyyy-MM-dd', $null)
        $slot = $slot.AddHours($hour).AddMinutes($minute)
        # One-time schedules that are more than 10 minutes late are skipped
        # (same rule as the Linux version).
        if ($slot -le $Now -and ($Now - $slot).TotalMinutes -le 10) { return $true }
        return $false
    }

    # Weekly: day of week (PowerShell: 0 = Sunday) - our days use 1 = Monday.
    $todayNumber = (( [int]$Now.DayOfWeek + 6 ) % 7) + 1
    if ($item.days -notcontains $todayNumber) { return $false }
    $slot = $Now.Date.AddHours($hour).AddMinutes($minute)
    if ($slot -gt $Now) { return $false }
    # Do not run the same weekly schedule twice on the same day.
    if ($item.last_run -and $item.last_run.Substring(0, 10) -eq $Now.ToString('yyyy-MM-dd')) { return $false }
    return $true
}

function Get-NextRun($item) {
    if (-not $item.enabled) { return $null }
    $parts = $item.time.Split(':')
    $hour = [int]$parts[0]; $minute = [int]$parts[1]
    if ($item.type -eq 'once') {
        try {
            $slot = [datetime]::ParseExact($item.date, 'yyyy-MM-dd', $null)
            return $slot.AddHours($hour).AddMinutes($minute)
        } catch { return $null }
    }
    $now = Get-Date
    for ($offset = 0; $offset -lt 8; $offset++) {
        $day = $now.Date.AddDays($offset)
        $dayNumber = (( [int]$day.DayOfWeek + 6 ) % 7) + 1
        if ($item.days -notcontains $dayNumber) { continue }
        $slot = $day.AddHours($hour).AddMinutes($minute)
        if ($offset -eq 0 -and $item.last_run -and $item.last_run.Substring(0, 10) -eq $day.ToString('yyyy-MM-dd')) { continue }
        if ($slot -gt $now) { return $slot }
        if ($offset -gt 0) { return $slot }
    }
    return $null
}

# ----------------------------------------------------------------------------
# Power actions
# ----------------------------------------------------------------------------

function Invoke-PowerAction([string]$Action, [string]$Source) {
    # "shutdown /r /t 0" = reboot, "shutdown /s /t 0" = shutdown.
    $argument = if ($Action -eq 'reboot') { '/r /t 0 /d p:4:1 /c "Shutdown Scheduler"' }
                                     else { '/s /t 0 /d p:4:1 /c "Shutdown Scheduler"' }
    try {
        $process = Start-Process -FilePath "$env:SystemRoot\System32\shutdown.exe" `
            -ArgumentList $argument -PassThru -ErrorAction Stop
        Add-Activity $Action 'ok' 'command sent' $Source
        return @{ ok = $true; message = "Command sent ($Action)."; }
    } catch {
        Add-Activity $Action 'error' $_.Exception.Message $Source
        return @{ ok = $false; message = "Could not send the ${Action} command: $($_.Exception.Message)" }
    }
}

# ----------------------------------------------------------------------------
# Background scheduler thread
# ----------------------------------------------------------------------------

$script:SchedulerStop = $false
$script:SchedulerRunspace = $null

function Start-SchedulerThread {
    # The thread shares the config file; it re-reads it on every pass so
    # changes from the GUI apply within seconds (like the Linux daemon).
    $script:SchedulerStop = $false
    $configPath = $script:ConfigFile
    $dataDir = $script:DataDir

    $ps = [powershell]::Create()
    $ps.AddScript({
        param($configPath, $dataDir)
        $activityFile = Join-Path $dataDir 'activity.json'
        $stateFile = Join-Path $dataDir 'state.json'
        while ($true) {
            Start-Sleep -Seconds 20
            try {
                if (-not (Test-Path $configPath)) { continue }
                $config = Get-Content $configPath -Raw -Encoding UTF8 | ConvertFrom-Json
                $now = Get-Date
                foreach ($listName in @('reboot', 'shutdown')) {
                    $list = @()
                    if ($config.$listName) { $list = @($config.$listName) }
                    for ($i = 0; $i -lt $list.Count; $i++) {
                        $item = $list[$i]
                        if (-not $item.enabled) { continue }
                        $timeOk = $item.time -match '^\d{1,2}:\d{2}$'
                        if (-not $timeOk) { continue }
                        $parts = $item.time.Split(':')
                        $hour = [int]$parts[0]; $minute = [int]$parts[1]
                        $due = $false
                        if ($item.type -eq 'once') {
                            try {
                                $slot = [datetime]::ParseExact($item.date, 'yyyy-MM-dd', $null)
                                $slot = $slot.AddHours($hour).AddMinutes($minute)
                                if ($slot -le $now -and ($now - $slot).TotalMinutes -le 10) { $due = $true }
                            } catch { $due = $false }
                        } else {
                            $todayNumber = (( [int]$now.DayOfWeek + 6 ) % 7) + 1
                            if ($item.days -contains $todayNumber) {
                                $slot = $now.Date.AddHours($hour).AddMinutes($minute)
                                $lastRun = ''
                                if ($item.last_run) { $lastRun = [string]$item.last_run }
                                if ($slot -le $now -and $lastRun.Substring(0, [Math]::Min(10, $lastRun.Length)) -ne $now.ToString('yyyy-MM-dd')) {
                                    $due = $true
                                }
                            }
                        }
                        if (-not $due) { continue }
                        # Mark last_run BEFORE the action (the machine may go down).
                        $item.last_run = $now.ToString('yyyy-MM-dd HH:mm:ss')
                        $list[$i] = $item
                        # Log + run.
                        $argument = if ($item.action -eq 'reboot') { '/r /t 0' } else { '/s /t 0' }
                        try {
                            Start-Process -FilePath "$env:SystemRoot\System32\shutdown.exe" -ArgumentList $argument
                            $status = 'ok'
                        } catch { $status = 'error' }
                        $entries = @()
                        if (Test-Path $activityFile) {
                            try { $entries = @(Get-Content $activityFile -Raw -Encoding UTF8 | ConvertFrom-Json) } catch { $entries = @() }
                        }
                        $entries = @($entries + [pscustomobject]([ordered]@{
                            time = $now.ToString('yyyy-MM-dd HH:mm:ss')
                            action = $item.action; status = $status
                            detail = 'scheduled'; source = 'scheduler' }))
                        if ($entries.Count -gt 50) { $entries = $entries[-50..-1] }
                        $entries | ConvertTo-Json -Depth 4 | Set-Content $activityFile -Encoding UTF8
                    }
                }
                # Persist the last_run markers.
                $config | ConvertTo-Json -Depth 6 | Set-Content $configPath -Encoding UTF8
            } catch {
                # A failed pass never stops the thread (same as Linux).
            }
        }
    }) | Out-Null
    $ps.AddParameter('configPath', $configPath)
    $ps.AddParameter('dataDir', $dataDir)
    $script:SchedulerRunspace = [runspacefactory]::CreateRunspace()
    $script:SchedulerRunspace.ApartmentState = 'MTA'
    $script:SchedulerRunspace.ThreadOptions = 'ReuseThread'
    $script:SchedulerRunspace.Open()
    $ps.Runspace = $script:SchedulerRunspace
    $ps.BeginInvoke() | Out-Null
}

function Stop-SchedulerThread {
    $script:SchedulerStop = $true
    if ($script:SchedulerRunspace) {
        try { $script:SchedulerRunspace.Close() } catch { }
        $script:SchedulerRunspace = $null
    }
}

# ----------------------------------------------------------------------------
# Autostart (boot start, like the Linux systemd unit)
# ----------------------------------------------------------------------------

function Get-AutostartState {
    $task = Get-ScheduledTask -TaskName 'Shutdown Scheduler' -ErrorAction SilentlyContinue
    return ($null -ne $task)
}

function Set-Autostart([bool]$Enable) {
    $existing = Get-ScheduledTask -TaskName 'Shutdown Scheduler' -ErrorAction SilentlyContinue
    if ($Enable) {
        if ($existing) { return @{ ok = $true; message = 'Autostart is already active.' } }
        # Point the task at the INSTALLED launcher - never at $PSCommandPath:
        # inside the app SFX that path sits in a temp dir that is deleted
        # right after the extraction, which would break the boot task.
        $installDir = Join-Path $env:LOCALAPPDATA 'Programs\ShutdownScheduler'
        $launcher = Join-Path $installDir 'Shutdown_Scheduler.exe'
        if (Test-Path -LiteralPath $launcher) {
            $action = New-ScheduledTaskAction -Execute $launcher
        } else {
            # Script install (root install.ps1 without EXE): use the
            # installed launcher script instead.
            $script = Join-Path $installDir 'ShutdownScheduler.ps1'
            if (-not (Test-Path -LiteralPath $script)) {
                return @{ ok = $false; message = 'Autostart needs an installed program (run the installer first).' }
            }
            $action = New-ScheduledTaskAction -Execute 'powershell.exe' `
                -Argument "-NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File `"$script`""
        }
        # Start at logon with highest rights so no UAC prompt appears.
        $trigger = New-ScheduledTaskTrigger -AtLogOn
        $principal = New-ScheduledTaskPrincipal -UserId $env:USERNAME `
            -LogonType Interactive -RunLevel Highest
        $settings = New-ScheduledTaskSettingsSet -AllowStartIfOnBatteries `
            -DontStopIfGoingOnBatteries -StartWhenAvailable
        Register-ScheduledTask -TaskName 'Shutdown Scheduler' -Action $action `
            -Trigger $trigger -Principal $principal -Settings $settings | Out-Null
        return @{ ok = $true; message = 'Autostart activated (starts with Windows, highest rights, no UAC prompt).' }
    }
    if ($existing) {
        Unregister-ScheduledTask -TaskName 'Shutdown Scheduler' -Confirm:$false
        return @{ ok = $true; message = 'Autostart removed.' }
    }
    return @{ ok = $true; message = 'Autostart was not active.' }
}
