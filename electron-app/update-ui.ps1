# نافذة التحديث: بتفضل ظاهرة طول التثبيت، وبتتأكد إن النسخة اتغيرت فعلاً وتفتح البرنامج، ولو فشل بتقول السبب (السجل: updates\update.log).
# -Installer فاضي = المثبّت هو اللي شغّلها (تحديث من نسخة قديمة) فبتستناه يخلص وبس.
param([string]$Installer = '', [string]$App = '', [int]$WaitPid = 0, [string]$Version = '')
$ErrorActionPreference = 'SilentlyContinue'
Add-Type -AssemblyName System.Windows.Forms, System.Drawing
[System.Windows.Forms.Application]::EnableVisualStyles()
$log = if ($Installer) { Join-Path (Split-Path $Installer) 'update.log' } else { Join-Path $env:TEMP 'nextstore-update.log' }
function Log($t) { "$(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')  $t" | Out-File $log -Append -Encoding utf8 }
function Ver { if ($App -and (Test-Path $App)) { $v = [System.Diagnostics.FileVersionInfo]::GetVersionInfo($App).ProductVersion; ($v -split '\.')[0..2] -join '.' } }
$parent = if ($Installer) { $null } else { Get-Process -Id (Get-CimInstance Win32_Process -Filter "ProcessId=$PID").ParentProcessId }
if (-not $Installer -and -not $parent) { exit }

$f = New-Object System.Windows.Forms.Form -Property @{ Text = 'NextStore'; ClientSize = '460,190'; StartPosition = 'CenterScreen'; FormBorderStyle = 'FixedDialog'; ControlBox = $false; TopMost = $true; BackColor = 'White'; RightToLeft = 'Yes'; RightToLeftLayout = $true; ShowInTaskbar = $true }
$h = New-Object System.Windows.Forms.Label -Property @{ Text = "جاري تحديث NextStore $Version"; Dock = 'Top'; Height = 56; TextAlign = 'MiddleCenter'; ForeColor = 'White'; BackColor = [System.Drawing.ColorTranslator]::FromHtml('#17283d'); Font = New-Object System.Drawing.Font('Tahoma', 14, [System.Drawing.FontStyle]::Bold) }
$l = New-Object System.Windows.Forms.Label -Property @{ Left = 20; Top = 70; Width = 420; Height = 44; TextAlign = 'MiddleCenter'; Font = New-Object System.Drawing.Font('Tahoma', 11) }
$b = New-Object System.Windows.Forms.ProgressBar -Property @{ Left = 20; Top = 118; Width = 420; Height = 20; Style = 'Marquee'; MarqueeAnimationSpeed = 25 }
$n = New-Object System.Windows.Forms.Label -Property @{ Left = 20; Top = 148; Width = 420; Height = 30; TextAlign = 'MiddleCenter'; ForeColor = 'Gray'; Font = New-Object System.Drawing.Font('Tahoma', 9) }
$f.Controls.AddRange(@($l, $b, $n, $h))
$s = @{ step = 'start'; t0 = Get-Date; proc = $null; code = $null }
function Finish($ok, $msg) {
    $timer.Stop(); Log $msg
    if ($ok) { $f.Close(); return }
    $f.TopMost = $false
    [void][System.Windows.Forms.MessageBox]::Show("$msg`n`nالبرنامج هيفتح بالنسخة الموجودة، وداتا المحل زي ما هي.", 'NextStore', 'OK', 'Warning', 'Button1', 'RtlReading, RightAlign')
    if ($App -and (Test-Path $App)) { Start-Process $App }
    $f.Close()
}
$timer = New-Object System.Windows.Forms.Timer -Property @{ Interval = 500 }
$timer.Add_Tick({
    $sec = [int]((Get-Date) - $s.t0).TotalSeconds
    $n.Text = "الوقت: {0}:{1:00}  -  ما تقفلش الجهاز" -f [math]::Floor($sec / 60), ($sec % 60)
    if (-not $Installer) { # المثبّت شغال لوحده (تحديث من نسخة قديمة)
        $l.Text = 'بيثبّت النسخة الجديدة، والبرنامج هيفتح لوحده...'
        if (-not $parent.HasExited) { return }
        if (-not $s.end) { $s.end = $sec; $l.Text = 'اتحدّث، بيفتح البرنامج...' }
        if ($sec - $s.end -lt 4) { return }
        $timer.Stop(); Log "installer exit, version $(Ver)"
        if ($App -and (Test-Path $App) -and -not (Get-Process | Where-Object { $_.Path -eq $App })) { Start-Process $App } # فتح المسطّب للبرنامج مش مضمون
        $f.Close()
        return
    }
    switch ($s.step) {
        'start' {
            $l.Text = 'بيقفل النسخة القديمة...'
            $p = if ($WaitPid) { Get-Process -Id $WaitPid }
            if ($p -and $sec -lt 25) { return }
            if ($p) { Log "app still open after $sec s, stopping"; Stop-Process -Id $WaitPid -Force }
            $s.old = Ver; Log "install $Installer (now $($s.old), want $Version)"
            $a = @{ FilePath = $Installer; ArgumentList = '/S', '--updated'; PassThru = $true }
            try { $s.proc = Start-Process @a -ErrorAction Stop; [void]$s.proc.Handle } catch { Finish $false "التحديث ما اشتغلش: $($_.Exception.Message)"; return }
            $s.step = 'run'
        }
        'run' {
            $l.Text = 'بيثبّت النسخة الجديدة، استنى لحد ما البرنامج يفتح لوحده...'
            if (-not $s.proc.HasExited) { if ($sec -gt 900) { Finish $false 'التثبيت أخد وقت أطول من اللازم.' }; return }
            $v = Ver; Log "installer exit $($s.proc.ExitCode), version $v"
            if ($v -and $v -eq $Version) { $l.Text = 'اتحدّث بنجاح، بيفتح البرنامج...'; Start-Process $App; Finish $true "ok $v" }
            else { Finish $false "التحديث ما كملش (كود $($s.proc.ExitCode))، والنسخة لسه $v." }
        }
    }
})
$f.Add_Shown({ if ($Installer) { Set-Content (Join-Path (Split-Path $Installer) 'ui.ready') '1' }; $f.Activate(); $timer.Start() }) # ui.ready = البرنامج يقفل نفسه
$f.Show(); $f.Hide(); $f.Show() # أول إظهار بيتلغي لأن العملية نفسها مخفية
[System.Windows.Forms.Application]::Run($f)
