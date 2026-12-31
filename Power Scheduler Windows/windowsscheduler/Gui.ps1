# Made with Open Code (AI) for the world
# ============================================================================
# Windows Shutdown Scheduler - GUI (WinForms)
# ============================================================================
# The whole window of the Linux web app, rebuilt natively:
#   - schedule lists (reboot + shutdown) with add/edit/toggle/delete
#   - quick action buttons "Reboot now" / "Shut down now" with confirmation
#   - the BIG "running" modal after a confirmed action: shutdown stays open,
#     reboot shows the countdown from the "reboot duration" setting and
#     reloads the window when it reaches zero (like the web auto-reload).
#   - activity list + status lines
#   - settings: reboot duration, autostart with Windows
# ============================================================================

function Run-MainWindow {
    # Language tables: every European language + ru/hi/zh/ja/ko; English
    # is the fallback (family standard for non-web GUIs). "language" in
    # the config overrides the automatic detection.
    . (Join-Path $PSScriptRoot 'lang\strings.ps1')
    $config = Get-Config
    $Strings = Get-Strings $config.language
    $S = $Strings.Table
    function T([string]$Key) { return [string]$S[$Key] }
    function F([string]$Key, [object[]]$Values) { return ([string]$S[$Key]) -f @($Values) }

    $form = New-Object System.Windows.Forms.Form
    $form.Text = T 'title'
    $form.Size = New-Object System.Drawing.Size(900, 720)
    $form.StartPosition = 'CenterScreen'
    $form.Font = New-Object Drawing.Font('Segoe UI', 9)

    # ---- header: title + quick actions ----------------------------------
    $head = New-Object System.Windows.Forms.Panel
    $head.Dock = 'Top'
    $head.Height = 64
    $form.Controls.Add($head)

    $title = New-Object System.Windows.Forms.Label
    $title.Text = $script:AppName
    $title.Font = New-Object Drawing.Font('Segoe UI', 16, [Drawing.FontStyle]::Bold)
    $title.Location = New-Object System.Drawing.Point(16, 12)
    $title.Size = New-Object System.Drawing.Size(360, 34)
    $head.Controls.Add($title)

    $subtitle = New-Object System.Windows.Forms.Label
    $subtitle.Text = T 'subtitle'
    $subtitle.ForeColor = [Drawing.Color]::DimGray
    $subtitle.Location = New-Object System.Drawing.Point(17, 44)
    $subtitle.Size = New-Object System.Drawing.Size(520, 20)
    $head.Controls.Add($subtitle)

    $rebootBtn = New-Object System.Windows.Forms.Button
    $rebootBtn.Text = T 'rebootNow'
    $rebootBtn.Location = New-Object System.Drawing.Point(560, 12)
    $rebootBtn.Size = New-Object System.Drawing.Size(120, 40)
    $head.Controls.Add($rebootBtn)

    $shutdownBtn = New-Object System.Windows.Forms.Button
    $shutdownBtn.Text = T 'shutdownNow'
    $shutdownBtn.Location = New-Object System.Drawing.Point(692, 12)
    $shutdownBtn.Size = New-Object System.Drawing.Size(150, 40)
    $head.Controls.Add($shutdownBtn)

    # ---- tabs ------------------------------------------------------------
    $tabs = New-Object System.Windows.Forms.TabControl
    $tabs.Dock = 'Fill'
    $form.Controls.Add($tabs)
    # Controls.Add() returns void - chain .BringToFront() on the CONTROL.
    $form.Controls.Add($head)
    $head.BringToFront()

    # ================= TAB: schedules =====================================
    $tabSchedules = New-Object System.Windows.Forms.TabPage((T 'tabSchedules'))
    $tabs.TabPages.Add($tabSchedules)

    $listPanel = New-Object System.Windows.Forms.Panel
    $listPanel.Dock = 'Fill'
    $tabSchedules.Controls.Add($listPanel)

    $listReboot = New-Object System.Windows.Forms.ListBox
    $listReboot.HorizontalScrollbar = $true
    $listPanel.Controls.Add($listReboot)

    $listShutdown = New-Object System.Windows.Forms.ListBox
    $listShutdown.HorizontalScrollbar = $true
    $listPanel.Controls.Add($listShutdown)

    $labelReboot = New-Object System.Windows.Forms.Label
    $labelReboot.Text = T 'schedReboots'
    $labelReboot.Font = New-Object Drawing.Font('Segoe UI', 10, [Drawing.FontStyle]::Bold)
    $listPanel.Controls.Add($labelReboot)

    $labelShutdown = New-Object System.Windows.Forms.Label
    $labelShutdown.Text = T 'schedShutdowns'
    $labelShutdown.Font = New-Object Drawing.Font('Segoe UI', 10, [Drawing.FontStyle]::Bold)
    $listPanel.Controls.Add($labelShutdown)

    $addReboot = New-Object System.Windows.Forms.Button
    $addReboot.Text = T 'addReboot'
    $listPanel.Controls.Add($addReboot)

    $addShutdown = New-Object System.Windows.Forms.Button
    $addShutdown.Text = T 'addShutdown'
    $listPanel.Controls.Add($addShutdown)

    $listPanel.Add_Resize({
        $w = $listPanel.Width
        $half = [int](($w - 40) / 2)
        $labelReboot.SetBounds(16, 10, $half, 22)
        $listReboot.SetBounds(16, 36, $half, $listPanel.Height - 130)
        $addReboot.SetBounds(16, $listPanel.Height - 70, $half, 34)
        $labelShutdown.SetBounds($half + 30, 10, $half, 22)
        $listShutdown.SetBounds($half + 30, 36, $half, $listPanel.Height - 130)
        $addShutdown.SetBounds($half + 30, $listPanel.Height - 70, $half, 34)
    })

    # Context menu: enable/disable/delete/edit on the lists.
    $menu = New-Object System.Windows.Forms.ContextMenuStrip
    $menuToggle = $menu.Items.Add((T 'ctxToggle'))
    $menuDelete = $menu.Items.Add((T 'ctxDelete'))
    $listReboot.ContextMenuStrip = $menu
    $listShutdown.ContextMenuStrip = $menu

    function Refresh-Lists {
        $config = Get-Config
        $listReboot.Items.Clear()
        $listShutdown.Items.Clear()
        $script:_RebootItems = @($config.reboot)
        $script:_ShutdownItems = @($config.shutdown)
        $dayNames = @('') + ((T 'daysShort').Split(','))
        for ($i = 0; $i -lt $script:_RebootItems.Count; $i++) {
            $item = $script:_RebootItems[$i]
            $line = ''
            if ($item.type -eq 'once') { $line = "Once on $($item.date) at $($item.time)" }
            else {
                $days = ($item.days | ForEach-Object { $dayNames[[int]$_] }) -join ', '
                $line = "Every $days at $($item.time)"
            }
            $next = Get-NextRun $item
            if ($next) { $line += "   |  next: $($next.ToString('yyyy-MM-dd HH:mm'))" }
            if (-not $item.enabled) { $line += '   [disabled]' }
            $listReboot.Items.Add($line)
        }
        for ($i = 0; $i -lt $script:_ShutdownItems.Count; $i++) {
            $item = $script:_ShutdownItems[$i]
            $line = ''
            if ($item.type -eq 'once') { $line = "Once on $($item.date) at $($item.time)" }
            else {
                $days = ($item.days | ForEach-Object { $dayNames[[int]$_] }) -join ', '
                $line = "Every $days at $($item.time)"
            }
            $next = Get-NextRun $item
            if ($next) { $line += "   |  next: $($next.ToString('yyyy-MM-dd HH:mm'))" }
            if (-not $item.enabled) { $line += '   [disabled]' }
            $listShutdown.Items.Add($line)
        }
    }

    function Edit-Schedule([string]$Action) {
        # Dialog: once (date + time) or weekly (days + time).
        $dlg = New-Object System.Windows.Forms.Form
        $dlg.Text = (F 'addDialogTitle' @($Action))
        $dlg.Size = New-Object System.Drawing.Size(420, 300)
        $dlg.StartPosition = 'CenterParent'
        $dlg.FormBorderStyle = 'FixedDialog'
        $dlg.Font = $form.Font

        $radioOnce = New-Object System.Windows.Forms.RadioButton
        $radioOnce.Text = T 'onceType'
        $radioOnce.Checked = $true
        $radioOnce.Location = New-Object System.Drawing.Point(16, 14)
        $radioOnce.Size = New-Object System.Drawing.Size(120, 24)
        $dlg.Controls.Add($radioOnce)

        $radioWeekly = New-Object System.Windows.Forms.RadioButton
        $radioWeekly.Text = T 'weeklyType'
        $radioWeekly.Location = New-Object System.Drawing.Point(150, 14)
        $radioWeekly.Size = New-Object System.Drawing.Size(120, 24)
        $dlg.Controls.Add($radioWeekly)

        $datePicker = New-Object System.Windows.Forms.DateTimePicker
        $datePicker.Format = 'Short'
        $datePicker.Location = New-Object System.Drawing.Point(16, 48)
        $datePicker.Size = New-Object System.Drawing.Size(140, 26)
        $dlg.Controls.Add($datePicker)

        $timeLabel = New-Object System.Windows.Forms.Label
        $timeLabel.Text = T 'timeLabel'
        $timeLabel.Location = New-Object System.Drawing.Point(16, 84)
        $timeLabel.Size = New-Object System.Drawing.Size(120, 20)
        $dlg.Controls.Add($timeLabel)

        $timeBox = New-Object System.Windows.Forms.MaskedTextBox
        $timeBox.Mask = '00:00'
        $timeBox.Text = '20:00'
        $timeBox.Location = New-Object System.Drawing.Point(16, 106)
        $timeBox.Size = New-Object System.Drawing.Size(80, 26)
        $dlg.Controls.Add($timeBox)

        $daysLabel = New-Object System.Windows.Forms.Label
        $daysLabel.Text = T 'daysLabel'
        $daysLabel.Location = New-Object System.Drawing.Point(180, 48)
        $daysLabel.Size = New-Object System.Drawing.Size(120, 20)
        $daysLabel.Visible = $false
        $dlg.Controls.Add($daysLabel)

        $dayChecks = @{}
        $dayNames = @('') + ((T 'daysShort').Split(','))
        for ($d = 1; $d -le 7; $d++) {
            $check = New-Object System.Windows.Forms.CheckBox
            $check.Text = $dayNames[$d]
            $x = 180 + ((($d - 1) % 4) * 58)
            $y = 70 + (([int](($d - 1) / 4)) * 30)
            $check.Location = New-Object System.Drawing.Point($x, $y)
            $check.Size = New-Object System.Drawing.Size(56, 26)
            $check.Visible = $false
            $dlg.Controls.Add($check)
            $dayChecks[$d] = $check
        }

        $radioOnce.Add_CheckedChanged({
            $datePicker.Enabled = $radioOnce.Checked
            $daysLabel.Visible = -not $radioOnce.Checked
            foreach ($key in $dayChecks.Keys) { $dayChecks[$key].Visible = -not $radioOnce.Checked }
        })

        $ok = New-Object System.Windows.Forms.Button
        $ok.Text = T 'btnAdd'
        $ok.Location = New-Object System.Drawing.Point(180, 210)
        $ok.Size = New-Object System.Drawing.Size(100, 34)
        $dlg.Controls.Add($ok)

        $cancel = New-Object System.Windows.Forms.Button
        $cancel.Text = T 'btnCancel'
        $cancel.Location = New-Object System.Drawing.Point(292, 210)
        $cancel.Size = New-Object System.Drawing.Size(100, 34)
        $dlg.Controls.Add($cancel)

        $result = 'cancel'
        $ok.Add_Click({
            if ($timeBox.Text -notmatch '^\d{2}:\d{2}$') {
                [System.Windows.Forms.MessageBox]::Show(
                    (T 'errTime'), $dlg.Text) | Out-Null
                return
            }
            $hour = [int]$timeBox.Text.Substring(0, 2)
            $minute = [int]$timeBox.Text.Substring(3, 2)
            if ($hour -gt 23 -or $minute -gt 59) {
                [System.Windows.Forms.MessageBox]::Show(
                    (T 'errTime'), $dlg.Text) | Out-Null
                return
            }
            $result = 'ok'
            $dlg.Close()
        })
        $cancel.Add_Click({ $dlg.Close() })

        $dlg.AcceptButton = $ok
        $dlg.ShowDialog($form) | Out-Null
        if ($result -ne 'ok') { return $null }

        $config = Get-Config
        if ($radioOnce.Checked) {
            $date = $datePicker.Value.ToString('yyyy-MM-dd')
            $slot = [datetime]::ParseExact($date, 'yyyy-MM-dd', $null)
            $slot = $slot.AddHours($hour).AddMinutes($minute)
            if ($slot -le (Get-Date)) {
                [System.Windows.Forms.MessageBox]::Show(
                    (T 'errPast'), $dlg.Text) | Out-Null
                return $null
            }
            $item = New-Schedule 'once' $Action $date $timeBox.Text @()
        } else {
            $days = @()
            foreach ($key in $dayChecks.Keys) {
                if ($dayChecks[$key].Checked) { $days += [int]$key }
            }
            $days = @($days | Sort-Object)
            if ($days.Count -eq 0) {
                [System.Windows.Forms.MessageBox]::Show(
                    (T 'errDays'), $dlg.Text) | Out-Null
                return $null
            }
            $item = New-Schedule 'weekly' $Action '' $timeBox.Text $days
        }
        return $item
    }

    $addReboot.Add_Click({
        $item = Edit-Schedule 'reboot'
        if ($item) {
            $config = Get-Config
            $config.reboot = @($config.reboot) + $item
            Save-Config $config
            Add-Activity 'reboot' 'info' 'schedule added' 'gui'
            Refresh-Lists
        }
    })
    $addShutdown.Add_Click({
        $item = Edit-Schedule 'shutdown'
        if ($item) {
            $config = Get-Config
            $config.shutdown = @($config.shutdown) + $item
            Save-Config $config
            Add-Activity 'shutdown' 'info' 'schedule added' 'gui'
            Refresh-Lists
        }
    })

    $menuToggle.Add_Click({
        $lists = @{ reboot = $listReboot; shutdown = $listShutdown }
        $config = Get-Config
        foreach ($name in $lists.Keys) {
            $list = $lists[$name]
            if (-not $list.Focused) { continue }
            if ($list.SelectedIndex -lt 0) { continue }
            $index = $list.SelectedIndex
            $items = @($config.$name)
            $entry = $items[$index]
            $entry.enabled = -not $entry.enabled
            $items[$index] = $entry
            $config.$name = $items
            Save-Config $config
            Refresh-Lists
        }
    })
    $menuDelete.Add_Click({
        $lists = @{ reboot = $listReboot; shutdown = $listShutdown }
        $config = Get-Config
        foreach ($name in $lists.Keys) {
            $list = $lists[$name]
            if (-not $list.Focused) { continue }
            if ($list.SelectedIndex -lt 0) { continue }
            $index = $list.SelectedIndex
            $items = @($config.$name)
            $entry = $items[$index]
            $answer = [System.Windows.Forms.MessageBox]::Show(
                (F 'deleteAsk' @($entry.action)), (T 'deleteTitle'),
                [System.Windows.Forms.MessageBoxButtons]::YesNo,
                [System.Windows.Forms.MessageBoxIcon]::Question)
            if ($answer -ne [System.Windows.Forms.DialogResult]::Yes) { continue }
            $remaining = @()
            for ($i = 0; $i -lt $items.Count; $i++) { if ($i -ne $index) { $remaining += $items[$i] } }
            $config.$name = $remaining
            Save-Config $config
        }
        Refresh-Lists
    })

    # ================= TAB: activity =====================================
    $tabActivity = New-Object System.Windows.Forms.TabPage((T 'tabActivity'))
    $tabs.TabPages.Add($tabActivity)

    $activityBox = New-Object System.Windows.Forms.ListBox
    $activityBox.Dock = 'Fill'
    $activityBox.Font = New-Object Drawing.Font('Consolas', 9)
    $tabActivity.Controls.Add($activityBox)

    function Refresh-Activity {
        $activityBox.Items.Clear()
        $entries = Get-Activity
        for ($i = $entries.Count - 1; $i -ge 0; $i--) {
            $e = $entries[$i]
            $activityBox.Items.Add(('{0}  {1,-9} {2,-6} {3,-9} {4}' -f $e.time, $e.action, $e.status, $e.source, $e.detail))
        }
        if ($entries.Count -eq 0) { $activityBox.Items.Add((T 'activityEmpty')) }
    }

    # ================= TAB: settings ======================================
    $tabSettings = New-Object System.Windows.Forms.TabPage((T 'tabSettings'))
    $tabs.TabPages.Add($tabSettings)

    $settingsPanel = New-Object System.Windows.Forms.Panel
    $settingsPanel.Dock = 'Fill'
    $settingsPanel.Padding = New-Object System.Windows.Forms.Padding(16)
    $tabSettings.Controls.Add($settingsPanel)

    $durationLabel = New-Object System.Windows.Forms.Label
    $durationLabel.Text = T 'durationLabel'
    $durationLabel.Location = New-Object System.Drawing.Point(16, 16)
    $durationLabel.Size = New-Object System.Drawing.Size(400, 20)
    $settingsPanel.Controls.Add($durationLabel)

    $durationHint = New-Object System.Windows.Forms.Label
    $durationHint.Text = T 'durationHint'
    $durationHint.ForeColor = [Drawing.Color]::DimGray
    $durationHint.Location = New-Object System.Drawing.Point(16, 38)
    $durationHint.Size = New-Object System.Drawing.Size(560, 36)
    $settingsPanel.Controls.Add($durationHint)

    $minutesBox = New-Object System.Windows.Forms.NumericUpDown
    $minutesBox.Minimum = 0; $minutesBox.Maximum = 600
    $minutesBox.Location = New-Object System.Drawing.Point(16, 78)
    $minutesBox.Size = New-Object System.Drawing.Size(80, 26)
    $settingsPanel.Controls.Add($minutesBox)

    $secondsBox = New-Object System.Windows.Forms.NumericUpDown
    $secondsBox.Minimum = 0; $secondsBox.Maximum = 59
    $secondsBox.Location = New-Object System.Drawing.Point(110, 78)
    $secondsBox.Size = New-Object System.Drawing.Size(70, 26)
    $settingsPanel.Controls.Add($secondsBox)

    $autostartCheck = New-Object System.Windows.Forms.CheckBox
    $autostartCheck.Text = T 'autostartLabel'
    $autostartCheck.Location = New-Object System.Drawing.Point(16, 130)
    $autostartCheck.Size = New-Object System.Drawing.Size(420, 26)
    $settingsPanel.Controls.Add($autostartCheck)

    $settingsSave = New-Object System.Windows.Forms.Button
    $settingsSave.Text = T 'btnSave'
    $settingsSave.Location = New-Object System.Drawing.Point(16, 176)
    $settingsSave.Size = New-Object System.Drawing.Size(150, 34)
    $settingsPanel.Controls.Add($settingsSave)

    $settingsSave.Add_Click({
        $config = Get-Config
        $duration = ([int]$minutesBox.Value * 60) + [int]$secondsBox.Value
        if ($duration -lt 30) {
            [System.Windows.Forms.MessageBox]::Show(
                (T 'errDuration'), (T 'tabSettings')) | Out-Null
            return
        }
        $config.reboot_duration = $duration
        Save-Config $config
        $auto = Set-Autostart $autostartCheck.Checked
        [System.Windows.Forms.MessageBox]::Show($auto.message, 'Settings') | Out-Null
    })

    # ---- footer: status + branding ---------------------------------------
    $statusStrip = New-Object System.Windows.Forms.StatusStrip
    $statusLabel = New-Object System.Windows.Forms.ToolStripStatusLabel
    $statusLabel.Text = (T 'schedRunning') + '   |   ' + (F 'sysTime' @((Get-Date).ToString('HH:mm:ss')))
    [void]$statusStrip.Items.Add($statusLabel)
    $form.Controls.Add($statusStrip)

    $branding = New-Object System.Windows.Forms.ToolStripStatusLabel
    $branding.Text = $script:Branding
    $branding.Spring = $true
    $branding.Alignment = 'Right'
    [void]$statusStrip.Items.Add($branding)

    # ---- the BIG "running" modal ------------------------------------------
    # Shutdown: stays open until the machine goes down. Reboot: countdown
    # from the reboot duration, then the window reloads clean.
    $runForm = $null
    function Show-RunModal([string]$Action) {
        $script:runForm = New-Object System.Windows.Forms.Form
        $script:runForm.Text = $script:AppName
        $script:runForm.FormBorderStyle = 'None'
        $script:runForm.StartPosition = 'Manual'
        $script:runForm.BackColor = [Drawing.Color]::FromArgb(24, 26, 32)
        # 50% of the screen width and height, centered.
        $bounds = [System.Windows.Forms.Screen]::PrimaryScreen.Bounds
        $w = [int]($bounds.Width / 2); $h = [int]($bounds.Height / 2)
        $script:runForm.SetBounds([int](($bounds.Width - $w) / 2), [int](($bounds.Height - $h) / 2), $w, $h)
        $script:runForm.TopMost = $true

        $box = New-Object System.Windows.Forms.Label
        $box.Dock = 'Fill'
        $box.TextAlign = 'MiddleCenter'
        if ($Action -eq 'reboot') {
            $box.Text = (T 'runReboot')
        } else {
            $box.Text = (T 'runShutdown')
        }
        $box.Font = New-Object Drawing.Font('Segoe UI', 18, [Drawing.FontStyle]::Bold)
        $box.ForeColor = [Drawing.Color]::White
        $script:runForm.Controls.Add($box)

        $count = New-Object System.Windows.Forms.Label
        $count.Dock = 'Bottom'
        $count.Height = 40
        $count.TextAlign = 'MiddleCenter'
        $count.Font = New-Object Drawing.Font('Segoe UI', 9)
        # Only a minimal contrast against the dark background.
        $count.ForeColor = [Drawing.Color]::FromArgb(96, 102, 112)
        $script:runForm.Controls.Add($count)

        if ($Action -eq 'reboot') {
            $config = Get-Config
            $rest = [int]$config.reboot_duration
            if ($rest -lt 30) { $rest = 300 }
            $count.Text = (F 'runReload' @(([int]($rest / 60)).ToString() + ':' + ($rest % 60).ToString('d2')))
            $timer = New-Object System.Windows.Forms.Timer
            $timer.Interval = 1000
            $timer.Add_Tick({
                $script:rest -= 1
                if ($script:rest -le 0) {
                    $timer.Stop()
                    $script:runForm.Close()
                    # Clean restart of the window (the "reload").
                    Stop-SchedulerThread
                    $form.Close()
                    Start-Process -FilePath $PSCommandPath
                    return
                }
                $count.Text = (F 'runReload' @(([int]($script:rest / 60)).ToString() + ':' + ($script:rest % 60).ToString('d2')))
            })
            $timer.Start()
        } else {
            $count.Text = ''
        }
        $script:runForm.ShowDialog($form) | Out-Null
    }

    function Confirm-Action([string]$Action) {
        $title = if ($Action -eq 'reboot') { T 'rebootAskTitle' } else { T 'shutdownAskTitle' }
        $text = if ($Action -eq 'reboot') { T 'rebootAsk' } else { T 'shutdownAsk' }
        $answer = [System.Windows.Forms.MessageBox]::Show(
            $text, $title,
            [System.Windows.Forms.MessageBoxButtons]::YesNo,
            [System.Windows.Forms.MessageBoxIcon]::Warning)
        return ($answer -eq [System.Windows.Forms.DialogResult]::Yes)
    }

    $rebootBtn.Add_Click({
        if (-not (Confirm-Action 'reboot')) { return }
        $result = Invoke-PowerAction 'reboot' 'gui'
        Show-RunModal 'reboot'
    })
    $shutdownBtn.Add_Click({
        if (-not (Confirm-Action 'shutdown')) { return }
        $result = Invoke-PowerAction 'shutdown' 'gui'
        Show-RunModal 'shutdown'
    })

    # ---- init -------------------------------------------------------------
    $config = Get-Config
    $minutesBox.Value = [int][Math]::Floor($config.reboot_duration / 60)
    $secondsBox.Value = [int]($config.reboot_duration % 60)
    $autostartCheck.Checked = Get-AutostartState
    Refresh-Lists
    Refresh-Activity
    Start-SchedulerThread

    $form.Add_FormClosed({
        Stop-SchedulerThread
    })

    # Activity refresh every 20 s.
    $uiTimer = New-Object System.Windows.Forms.Timer
    $uiTimer.Interval = 20000
    $uiTimer.Add_Tick({
        Refresh-Lists
        Refresh-Activity
        $statusLabel.Text = (T 'schedRunning') + '   |   ' + (F 'sysTime' @((Get-Date).ToString('HH:mm:ss')))
    })
    $uiTimer.Start()

    [void]$form.ShowDialog()
}
