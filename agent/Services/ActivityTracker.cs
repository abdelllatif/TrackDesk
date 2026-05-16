using System;
using System.Collections.Generic;
using System.Diagnostics;
using System.IO;
using System.Linq;
using System.Runtime.InteropServices;
using System.Text;
using System.Text.RegularExpressions;
using System.Threading.Tasks;
using System.Timers;
using System.Windows.Automation;
using agent;
using agent.Services;
using Timer = System.Timers.Timer;

public class ActivityTracker
{
    public event EventHandler<ActivityChangedEventArgs>? ActivityChanged;
    public event EventHandler<AppsUpdatedEventArgs>? AppsUpdated;
    public event EventHandler<BrowserNavigatedEventArgs>? BrowserNavigated;
    public event EventHandler<FileActivityEventArgs>? FileActivityDetected;
    public event EventHandler<AppForegroundSessionCompletedEventArgs>? AppForegroundSessionCompleted;

    private Timer? _trackTimer;
    private Timer? _snapshotTimer;
    private Timer? _heartbeatTimer;

    private string _agentId = "";
    private string _agentName = "";
    private string _lastForegroundProcess = "";
    private string _lastForegroundTitle = "";
    private DateTime _foregroundStart = DateTime.Now;

    private Dictionary<long, AppInfo> _liveApps = new();
    private Dictionary<string, AppInfo> _appsHistory = new(StringComparer.OrdinalIgnoreCase);

    private readonly string[] _browserProcesses =
    {
        "chrome", "msedge", "firefox", "brave", "opera", "vivaldi", "chromium"
    };

    /// <summary>Fingerprint of the committed session (URL + window title) per browser OS process.</summary>
    private readonly Dictionary<int, string> _sessionFingerprint = new();

    /// <summary>While UI Automation flickers, require this many identical reads before treating as navigation.</summary>
    private readonly Dictionary<int, string> _pendingFingerprint = new();
    private readonly Dictionary<int, int> _pendingStableTicks = new();
    private const int FingerprintStableTicksRequired = 0;
    private const double MinForegroundSessionLogSeconds = 0.5;

    /// <summary>Main window can briefly disappear (minimize, GPU); do not end the session immediately.</summary>
    private readonly Dictionary<int, int> _browserMainWindowGrace = new();
    private const int MainWindowMissingTicksMax = 16;

    private readonly Dictionary<int, BrowserHistory> _activeBrowserByPid = new();
    private readonly Dictionary<string, double> _browserDomainTotals = new(StringComparer.OrdinalIgnoreCase);
    private readonly List<BrowserHistory> _completedSessions = new();
    private const int MaxCompletedSessions = 400;

    /// <summary>Prevents counting dozens of "visits" when the tracker finalizes short noisy sessions for the same tab.</summary>
    private readonly object _browserVisitCountLock = new();
    private readonly Dictionary<(int Pid, string Domain), DateTime> _lastShortSessionVisitUtc = new();
    private const double MinSessionSecondsForVisit = 0.5;
    private const double ShortSessionThresholdSeconds = 3.0;
    private const double ShortSessionVisitCooldownSeconds = 10.0;

    /// <summary>When UI Automation drops the URL briefly, keep the last non-empty URL for a few seconds.</summary>
    private readonly Dictionary<int, (string Url, DateTime WhenUtc)> _stickyBrowserUrlByPid = new();

    private readonly List<FileSystemWatcher> _fileWatchers = new();
    private readonly HashSet<string> _recentFileEvents = new();
    private readonly object _fileMetaLock = new();
    private readonly Dictionary<string, DateTime> _suppressModifiedUntil = new(StringComparer.OrdinalIgnoreCase);
    private readonly Dictionary<string, DateTime> _lastKnownWriteUtc = new(StringComparer.OrdinalIgnoreCase);
    private readonly Dictionary<string, DateTime> _jumpListShortcutCooldown = new(StringComparer.OrdinalIgnoreCase);

    private static readonly Regex RxHostLike = new(
        @"(?:^|[^\w\-])(?<h>(?:[\w\-]+\.)+(?:[a-z]{2,24}|xn--[\w\-]+))(?:[^\w\-]|$)",
        RegexOptions.IgnoreCase | RegexOptions.Compiled);

    private static readonly Regex RxUrlInText = new(
        @"https?://[^\s<>""]+|chrome[-\w]*://[^\s<>""]+|edge://[^\s<>""]+|brave://[^\s<>""]+|about:[^\s<>""]+",
        RegexOptions.IgnoreCase | RegexOptions.Compiled);

    private static readonly Regex RxDocExtInTitle = new(
        @"\.(?<ext>[a-z0-9]{1,8})(?:\s|$|\)|\]|""|')",
        RegexOptions.IgnoreCase | RegexOptions.Compiled);

    private static readonly HashSet<string> ExcludedProcesses = new(StringComparer.OrdinalIgnoreCase)
    {
        "agent", "TrackDesk.Agent", "explorer", "dwm", "taskhostw", "svchost", "searchindexer",
        "backgroundtaskhost", "settingsynchost", "conhost", "csrss", "smss", "lsass", "services",
        "winlogon", "wininit", "fontdrvhost", "dllhost", "runtimebroker", "searchhost",
        "securityhealthsystray", "sihost", "ctfmon", "msedgewebview2", "textinputhost",
        "applicationframehost", "shellexperiencehost", "systemsettings", "lockapp"
    };

    private static readonly Dictionary<string, string> DisplayNames = new(StringComparer.OrdinalIgnoreCase)
    {
        { "chrome", "Google Chrome" },
        { "firefox", "Mozilla Firefox" },
        { "msedge", "Microsoft Edge" },
        { "brave", "Brave Browser" },
        { "opera", "Opera Browser" },
        { "vivaldi", "Vivaldi" },
        { "chromium", "Chromium" },
        { "code", "VS Code" },
        { "devenv", "Visual Studio" },
        { "notepad", "Notepad" },
        { "notepad++", "Notepad++" },
        { "winword", "Microsoft Word" },
        { "excel", "Microsoft Excel" },
        { "powerpnt", "Microsoft PowerPoint" },
        { "outlook", "Microsoft Outlook" },
        { "onenote", "Microsoft OneNote" },
        { "slack", "Slack" },
        { "teams", "Microsoft Teams" },
        { "discord", "Discord" },
        { "telegram", "Telegram" },
        { "whatsapp", "WhatsApp" },
        { "zoom", "Zoom" },
        { "putty", "PuTTY" },
        { "cmd", "Command Prompt" },
        { "powershell", "PowerShell" },
        { "windowsterminal", "Windows Terminal" },
        { "wt", "Windows Terminal" },
        { "acrobat", "Adobe Acrobat" },
        { "acrord32", "Adobe Acrobat Reader" },
        { "vlc", "VLC Media Player" },
        { "mspaint", "Paint" },
        { "7zfm", "7-Zip" },
        { "wmplayer", "Windows Media Player" },
        { "winrar", "WinRAR" },
        { "spotify", "Spotify" },
        { "rider", "JetBrains Rider" },
        { "idea64", "IntelliJ IDEA" },
        { "pycharm64", "PyCharm" },
        { "webstorm64", "WebStorm" },
        { "datagrip64", "DataGrip" },
        { "gimp-2.10", "GIMP" },
        { "figma", "Figma" },
        { "postman", "Postman" },
        { "dbeaver", "DBeaver" },
        { "filezilla", "FileZilla" },
        { "winscp", "WinSCP" },
        { "mstsc", "Remote Desktop" },
        { "calc", "Calculator" },
        { "snippingtool", "Snipping Tool" },
    };

    public void Start()
    {
        var settings = Settings.Load();
        _agentId = settings.AgentId ?? "";
        _agentName = settings.AgentName ?? "Agent";
        
        int interval = settings.TrackingIntervalMs > 0 ? settings.TrackingIntervalMs : 280;

        _trackTimer = new Timer(interval);
        _trackTimer.Elapsed += OnTrack;
        _trackTimer.AutoReset = true;
        _trackTimer.Start();

        Debug.WriteLine($"[Tracker] Started with interval: {interval}ms, AgentId: {_agentId}, AgentName: {_agentName}");

        // Start periodic snapshot timer (every 5 minutes)
        _snapshotTimer = new Timer(TimeSpan.FromMinutes(5).TotalMilliseconds);
        _snapshotTimer.Elapsed += OnSnapshotTimer;
        _snapshotTimer.AutoReset = true;
        _snapshotTimer.Start();

        StartFileWatchers();

        // Start heartbeat timer (every 10 seconds)
        _heartbeatTimer = new Timer(TimeSpan.FromSeconds(10).TotalMilliseconds);
        _heartbeatTimer.Elapsed += (s, e) => SendHeartbeat();
        _heartbeatTimer.AutoReset = true;
        _heartbeatTimer.Start();

        // Initial heartbeat
        SendHeartbeat();
    }

    private void SendHeartbeat()
    {
        try
        {
            Debug.WriteLine($"[Tracker] Sending heartbeat for {_agentName} ({_agentId})");
            // We use the sync service to send a heartbeat event
            // The Laravel backend updates last_seen_at for any request from the agent
            TrackingSyncService.TriggerSync();
        }
        catch (Exception ex)
        {
            Debug.WriteLine($"[Heartbeat Error] {ex.Message}");
        }
    }

    private void OnTrack(object? sender, ElapsedEventArgs e)
    {
        try
        {
            bool foregroundChanged = TrackForegroundApp();
            TrackAllOpenApps();
            TrackBrowserActivity();
            PublishLiveUiState();

            // If activity changed, trigger an immediate sync
            if (foregroundChanged)
            {
                TrackingSyncService.TriggerSync();
            }
        }
        catch (Exception ex)
        {
            Debug.WriteLine($"[Tracker Error] {ex.Message}");
            Debug.WriteLine($"[Tracker Error] Stack: {ex.StackTrace}");
        }
    }

    private void OnSnapshotTimer(object? sender, ElapsedEventArgs e)
    {
        try
        {
            // Save periodic snapshots to local storage
            LocalTrackingStorage.SaveLiveAppsSnapshot(_liveApps.Values.ToList(), _agentId, _agentName);
            LocalTrackingStorage.SaveBrowserDomainStats(_browserDomainTotals, _agentId, _agentName);
            
            var dailyStats = BrowserDailyStatsStore.GetToday();
            LocalTrackingStorage.SaveDailyStats(dailyStats, _agentId, _agentName);
        }
        catch (Exception ex)
        {
            Debug.WriteLine($"[Snapshot Error] {ex.Message}");
        }
    }

    private void PublishLiveUiState()
    {
        try
        {
            foreach (BrowserHistory b in _activeBrowserByPid.Values)
                b.RefreshDurationBinding();

            double fgExtra = string.IsNullOrEmpty(_lastForegroundProcess)
                ? 0
                : (DateTime.Now - _foregroundStart).TotalSeconds;

            foreach (AppInfo live in _liveApps.Values)
                live.ApplyLiveTick(0);

            foreach (AppInfo hist in _appsHistory.Values)
            {
                double extra = string.Equals(hist.ProcessName, _lastForegroundProcess, StringComparison.OrdinalIgnoreCase)
                    ? fgExtra
                    : 0;
                hist.ApplyLiveTick(extra);
            }

            AppsUpdated?.Invoke(this, new AppsUpdatedEventArgs
            {
                LiveWindows = _liveApps.Values.OrderByDescending(a => a.DurationSeconds).ToList(),
                AppsHistory = new Dictionary<string, AppInfo>(_appsHistory, StringComparer.OrdinalIgnoreCase),
                ActiveBrowserSessions = _activeBrowserByPid.Values
                    .OrderByDescending(x => x.DurationSeconds).ToList(),
                BrowserDomainTotals = new Dictionary<string, double>(_browserDomainTotals, StringComparer.OrdinalIgnoreCase)
            });
        }
        catch
        {
            // ignore
        }
    }

    private bool TrackForegroundApp()
    {
        IntPtr hwnd = GetForegroundWindow();
        if (hwnd == IntPtr.Zero) return false;

        GetWindowThreadProcessId(hwnd, out uint pid);
        Process? proc = null;
        try { proc = Process.GetProcessById((int)pid); } catch { return false; }

        string procName = proc.ProcessName;
        if (ExcludedProcesses.Contains(procName)) return false;

        StringBuilder sb = new StringBuilder(1024);
        GetWindowText(hwnd, sb, sb.Capacity);
        string title = sb.ToString().Trim();

        string displayName = GetDisplayName(procName);

        if (procName != _lastForegroundProcess || title != _lastForegroundTitle)
        {
            CloseCurrentForegroundSegment();

            EmitDocumentFromTitle((int)pid, procName, title);

            _lastForegroundProcess = procName;
            _lastForegroundTitle = title;
            _foregroundStart = DateTime.Now;

            string msg = $"{displayName}  |  {title}";
            Debug.WriteLine($"[Tracker] Foreground changed: {msg}");
            ActivityChanged?.Invoke(this, new ActivityChangedEventArgs { Message = msg });
            return true;
        }

        return false;
    }

    /// <summary>Commits the current foreground segment into history and optional session log.</summary>
    private void CloseCurrentForegroundSegment()
    {
        if (string.IsNullOrEmpty(_lastForegroundProcess) || ExcludedProcesses.Contains(_lastForegroundProcess))
            return;

        DateTime end = DateTime.Now;
        double elapsed = (end - _foregroundStart).TotalSeconds;

        // Use more precision for duration
        if (elapsed >= 0.01) // Log even very short segments if they are detectable
        {
            var session = new AppForegroundSession
            {
                ProcessName = _lastForegroundProcess,
                DisplayName = GetDisplayName(_lastForegroundProcess),
                WindowTitle = _lastForegroundTitle,
                StartUtc = _foregroundStart.ToUniversalTime(),
                EndUtc = end.ToUniversalTime()
            };
            
            Debug.WriteLine($"[Tracker] Closing segment: {_lastForegroundProcess} ({elapsed:F2}s)");

            // Save locally before emitting event
            LocalTrackingStorage.SaveAppForegroundSession(session, _agentId, _agentName);
            
            AppForegroundSessionCompleted?.Invoke(this, new AppForegroundSessionCompletedEventArgs
            {
                Session = session
            });
        }

        if (_appsHistory.TryGetValue(_lastForegroundProcess, out AppInfo? prev))
            prev.ActiveDurationSeconds += elapsed;
        else
        {
            _appsHistory[_lastForegroundProcess] = new AppInfo
            {
                ProcessName = _lastForegroundProcess,
                DisplayName = GetDisplayName(_lastForegroundProcess),
                ActiveDurationSeconds = elapsed,
                StartTime = _foregroundStart
            };
        }
    }

    private static bool IsTrackedDocumentProcess(string procName)
    {
        return procName.Equals("WINWORD", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("EXCEL", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("POWERPNT", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("OUTLOOK", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("AcroRd32", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("acrobat", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("foxitreader", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("sumatrapdf", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("notepad", StringComparison.OrdinalIgnoreCase)
               || procName.Equals("mspaint", StringComparison.OrdinalIgnoreCase);
    }

    private void EmitDocumentFromTitle(int pid, string procName, string title)
    {
        if (!IsTrackedDocumentProcess(procName)) return;
        if (string.IsNullOrWhiteSpace(title) || title.Length < 2) return;

        string key = $"doc:{pid}:{title}";
        lock (_recentFileEvents)
        {
            if (_recentFileEvents.Contains(key)) return;
            _recentFileEvents.Add(key);
        }

        _ = Task.Delay(2500).ContinueWith(_ =>
        {
            lock (_recentFileEvents) _recentFileEvents.Remove(key);
        });

        string friendly = StripOfficeTitle(title, procName);
        string fileName = Path.GetFileName(friendly);
        string extension = Path.GetExtension(friendly);
        if (string.IsNullOrEmpty(extension))
            extension = InferDocumentExtensionFromTitle(title, friendly, procName);

        var fileActivity = new FileActivity
        {
            Time = DateTime.Now,
            Type = "Opened (document)",
            FilePath = friendly,
            FileName = fileName,
            Extension = extension,
            Folder = "Foreground app",
            Details = title
        };

        // Save locally before emitting event
        LocalTrackingStorage.SaveFileActivity(fileActivity, _agentId, _agentName);

        FileActivityDetected?.Invoke(this, new FileActivityEventArgs
        {
            FileActivity = fileActivity
        });
    }

    private static string InferDocumentExtensionFromTitle(string windowTitle, string friendlyName, string procName)
    {
        string ext = Path.GetExtension(friendlyName);
        if (!string.IsNullOrEmpty(ext) && ext.Length is > 1 and < 10)
            return ext;

        string work = windowTitle.Trim();
        int dash = work.IndexOf(" - ", StringComparison.Ordinal);
        if (dash > 0)
            work = work[..dash].Trim();

        ext = Path.GetExtension(work);
        if (!string.IsNullOrEmpty(ext) && ext.Length is > 1 and < 10)
            return ext;

        var m = RxDocExtInTitle.Match(work);
        if (m.Success)
            return "." + m.Groups["ext"].Value.ToLowerInvariant();

        if (procName.Equals("WINWORD", StringComparison.OrdinalIgnoreCase)) return ".docx";
        if (procName.Equals("EXCEL", StringComparison.OrdinalIgnoreCase)) return ".xlsx";
        if (procName.Equals("POWERPNT", StringComparison.OrdinalIgnoreCase)) return ".pptx";
        if (procName.Equals("OUTLOOK", StringComparison.OrdinalIgnoreCase)) return ".msg";
        if (procName.Equals("notepad", StringComparison.OrdinalIgnoreCase)) return ".txt";

        return "";
    }

    private static string StripOfficeTitle(string title, string procName)
    {
        string t = title;
        string[][] suffixes =
        {
            new[] { " - Microsoft Word", " – Microsoft Word", " - Word", " – Word" },
            new[] { " - Microsoft Excel", " – Microsoft Excel", " - Excel", " – Excel" },
            new[] { " - Microsoft PowerPoint", " – Microsoft PowerPoint", " - PowerPoint", " – PowerPoint" },
            new[] { " - Microsoft Outlook", " – Microsoft Outlook", " - Outlook", " – Outlook" },
            new[] { " - Adobe Acrobat Reader", " – Adobe Acrobat Reader", " - Adobe Acrobat Reader DC", " – Adobe Acrobat Reader DC", " - Acrobat Reader", " – Acrobat Reader" },
            new[] { " - Adobe Acrobat", " – Adobe Acrobat", " - Adobe Acrobat DC", " – Adobe Acrobat DC" },
            new[] { " - Foxit Reader", " – Foxit Reader" },
            new[] { " - SumatraPDF", " – SumatraPDF" },
            new[] { " - Notepad", " – Notepad" },
            new[] { " - Paint", " – Paint" },
        };
        foreach (var group in suffixes)
        {
            foreach (var s in group)
            {
                if (t.EndsWith(s, StringComparison.OrdinalIgnoreCase))
                    return t[..^s.Length].Trim();
            }
        }

        return t;
    }

    private void TrackAllOpenApps()
    {
        var current = new Dictionary<long, AppInfo>();

        EnumWindows((hwnd, _) =>
        {
            if (!IsWindowVisible(hwnd)) return true;

            StringBuilder titleSb = new StringBuilder(1024);
            GetWindowText(hwnd, titleSb, titleSb.Capacity);
            string title = titleSb.ToString().Trim();
            if (string.IsNullOrEmpty(title) || title.Length < 2) return true;

            GetWindowThreadProcessId(hwnd, out uint pid);
            Process? proc = null;
            try { proc = Process.GetProcessById((int)pid); } catch { return true; }

            string procName = proc.ProcessName;
            if (ExcludedProcesses.Contains(procName)) return true;

            long h = hwnd.ToInt64();
            if (!current.ContainsKey(h))
            {
                current[h] = new AppInfo
                {
                    WindowHandle = h,
                    ProcessId = (int)pid,
                    ProcessName = procName,
                    DisplayName = GetDisplayName(procName),
                    WindowTitle = title,
                    StartTime = _liveApps.TryGetValue(h, out var existing) ? existing.StartTime : DateTime.Now,
                    CurrentTab = _liveApps.TryGetValue(h, out var ex2) ? ex2.CurrentTab : ""
                };
            }

            return true;
        }, IntPtr.Zero);

        _liveApps = current;
    }

    private void TrackBrowserActivity()
    {
        var currentPids = new HashSet<int>();

        foreach (string browserName in _browserProcesses)
        {
            Process[] procs;
            try { procs = Process.GetProcessesByName(browserName); }
            catch { continue; }

            foreach (Process proc in procs)
            {
                try
                {
                    int pid = proc.Id;

                    if (proc.MainWindowHandle == IntPtr.Zero)
                    {
                        if (_activeBrowserByPid.ContainsKey(pid))
                        {
                            int misses = _browserMainWindowGrace.TryGetValue(pid, out int m) ? m + 1 : 1;
                            _browserMainWindowGrace[pid] = misses;
                            if (misses <= MainWindowMissingTicksMax)
                                currentPids.Add(pid);
                        }

                        continue;
                    }

                    _browserMainWindowGrace.Remove(pid);
                    currentPids.Add(pid);

                    var sb = new StringBuilder(1024);
                    GetWindowText(proc.MainWindowHandle, sb, sb.Capacity);
                    string winTitle = sb.ToString().Trim();
                    if (winTitle.Length < 2) continue;

                    string urlRaw = GetBrowserUrl(proc);
                    string url = StickyBrowserUrl(pid, urlRaw);
                    string strippedTitle = StripBrowserSuffix(winTitle, browserName);
                    string pageTitle = CoherentPageTitle(strippedTitle, url);
                    string rawFp = $"{StableUrlForFingerprint(url)}\u001f{pageTitle}";
                    string domain = ExtractDomain(
                        string.IsNullOrEmpty(url) ? winTitle : url,
                        pageTitle);

                    if (!_activeBrowserByPid.ContainsKey(pid))
                    {
                        CommitBrowserSession(pid, browserName, rawFp, domain, pageTitle, url, proc);
                        continue;
                    }

                    if (!_sessionFingerprint.TryGetValue(pid, out string? committedFp))
                    {
                        if (_activeBrowserByPid.TryGetValue(pid, out BrowserHistory? orphan))
                            FinalizeBrowserSession(orphan);

                        CommitBrowserSession(pid, browserName, rawFp, domain, pageTitle, url, proc);
                        continue;
                    }

                    if (rawFp == committedFp)
                    {
                        _pendingFingerprint.Remove(pid);
                        _pendingStableTicks.Remove(pid);
                        string ptDisp = TruncateForDisplay(pageTitle);
                        if (_activeBrowserByPid.TryGetValue(pid, out BrowserHistory? bh) &&
                            (bh.Url != url || bh.Domain != domain || bh.PageTitle != ptDisp))
                            bh.UpdateLiveMetadata(url, domain, ptDisp);
                        UpdateLiveBrowserTabHint(proc, domain, url);
                        continue;
                    }

                    UpdateLiveBrowserTabHint(proc, domain, url);

                    if (!_pendingFingerprint.TryGetValue(pid, out string? pend) || pend != rawFp)
                    {
                        _pendingFingerprint[pid] = rawFp;
                        _pendingStableTicks[pid] = 1;
                    }
                    else
                    {
                        int ticks = _pendingStableTicks[pid] + 1;
                        _pendingStableTicks[pid] = ticks;
                        if (ticks >= FingerprintStableTicksRequired)
                        {
                            if (_activeBrowserByPid.TryGetValue(pid, out BrowserHistory? prev))
                                FinalizeBrowserSession(prev);

                            CommitBrowserSession(pid, browserName, rawFp, domain, pageTitle, url, proc);
                            _pendingFingerprint.Remove(pid);
                            _pendingStableTicks.Remove(pid);
                        }
                    }
                }
                catch
                {
                    // ignore single process
                }
            }
        }

        foreach (int pid in _activeBrowserByPid.Keys.ToArray())
        {
            if (!currentPids.Contains(pid))
            {
                FinalizeBrowserSession(_activeBrowserByPid[pid]);
                _activeBrowserByPid.Remove(pid);
                _sessionFingerprint.Remove(pid);
                _pendingFingerprint.Remove(pid);
                _pendingStableTicks.Remove(pid);
                _browserMainWindowGrace.Remove(pid);
                _stickyBrowserUrlByPid.Remove(pid);
            }
        }
    }

    private void CommitBrowserSession(int pid, string browserName, string fingerprint, string domain,
        string pageTitle, string url, Process proc)
    {
        _sessionFingerprint[pid] = fingerprint;

        var entry = new BrowserHistory
        {
            ProcessId = pid,
            MainWindowHandle = proc.MainWindowHandle.ToInt64(),
            Browser = GetDisplayName(browserName),
            Domain = string.IsNullOrWhiteSpace(domain) ? string.Empty : domain,
            Url = url,
            PageTitle = TruncateForDisplay(pageTitle),
            VisitTime = DateTime.Now
        };
        _activeBrowserByPid[pid] = entry;

        // Save locally before emitting event
        LocalTrackingStorage.SaveBrowserNavigation(entry, _agentId, _agentName, false);

        BrowserNavigated?.Invoke(this, new BrowserNavigatedEventArgs
        {
            BrowserHistory = entry,
            IsUpdate = false,
            SessionEnded = false
        });

        UpdateLiveBrowserTabHint(proc, domain, url);
    }

    private void UpdateLiveBrowserTabHint(Process proc, string domain, string url)
    {
        long hwndKey = proc.MainWindowHandle.ToInt64();
        if (!_liveApps.TryGetValue(hwndKey, out AppInfo? live)) return;
        if (string.IsNullOrEmpty(domain))
        {
            live.CurrentTab = string.IsNullOrEmpty(url)
                ? "(no domain)"
                : TruncateMiddle(url, 56);
        }
        else
        {
            live.CurrentTab = string.IsNullOrEmpty(url)
                ? domain
                : $"{domain}  ({TruncateMiddle(url, 56)})";
        }
    }

    private void FinalizeBrowserSession(BrowserHistory h)
    {
        if (h.EndTime.HasValue) return;

        h.EndTime = DateTime.Now;
        h.RefreshDurationBinding();
        h.NotifyVisitBoundsChanged();

        string d = string.IsNullOrWhiteSpace(h.Domain) ? string.Empty : h.Domain.Trim();
        if (!string.IsNullOrEmpty(d))
        {
            _browserDomainTotals.TryGetValue(d, out double acc);
            _browserDomainTotals[d] = acc + Math.Max(0, h.DurationSeconds);
            TryRecordVisitForCompletedBrowserSession(h, d);
            BrowserDailyStatsStore.RecordSeconds(d, Math.Max(0, h.DurationSeconds));
        }

        // Save locally before emitting event
        LocalTrackingStorage.SaveBrowserNavigation(h, _agentId, _agentName, true);

        _completedSessions.Insert(0, h);
        while (_completedSessions.Count > MaxCompletedSessions)
            _completedSessions.RemoveAt(_completedSessions.Count - 1);

        BrowserNavigated?.Invoke(this, new BrowserNavigatedEventArgs
        {
            BrowserHistory = h,
            IsUpdate = true,
            SessionEnded = true
        });
    }

    /// <summary>
    /// Counts **one visit per meaningful completed session** (when a tab session ends), not on every URL/title jitter.
    /// Short sessions (&lt; 8s) share a cooldown per (process, domain) to absorb automation noise.
    /// </summary>
    private void TryRecordVisitForCompletedBrowserSession(BrowserHistory h, string domain)
    {
        double dur = Math.Max(0, h.DurationSeconds);
        if (dur < MinSessionSecondsForVisit)
            return;

        string d = string.IsNullOrWhiteSpace(domain) ? string.Empty : domain.Trim();
        if (string.IsNullOrEmpty(d))
            return;
        var key = (h.ProcessId, d);

        if (dur < ShortSessionThresholdSeconds)
        {
            lock (_browserVisitCountLock)
            {
                if (_lastShortSessionVisitUtc.TryGetValue(key, out DateTime last) &&
                    (DateTime.UtcNow - last).TotalSeconds < ShortSessionVisitCooldownSeconds)
                    return;

                _lastShortSessionVisitUtc[key] = DateTime.UtcNow;
                if (_lastShortSessionVisitUtc.Count > 500)
                    PruneShortSessionVisitMap();
            }
        }

        BrowserDailyStatsStore.RecordVisit(d);
    }

    private void PruneShortSessionVisitMap()
    {
        DateTime cutoff = DateTime.UtcNow.AddHours(-6);
        foreach (var kv in _lastShortSessionVisitUtc.ToList())
        {
            if (kv.Value < cutoff)
                _lastShortSessionVisitUtc.Remove(kv.Key);
        }
    }

    private string GetBrowserUrl(Process proc)
    {
        string fromUia = ReadBrowserUrlFromAutomation(proc);
        if (!string.IsNullOrEmpty(fromUia)) return fromUia;

        StringBuilder sb = new StringBuilder(1024);
        GetWindowText(proc.MainWindowHandle, sb, sb.Capacity);
        string title = sb.ToString();
        var m = RxUrlInText.Match(title);
        return m.Success ? m.Value : "";
    }

    private static string ReadBrowserUrlFromAutomation(Process proc)
    {
        try
        {
            AutomationElement root = AutomationElement.FromHandle(proc.MainWindowHandle);
            if (root == null) return "";

            string[] automationIds =
            {
                "addressEditBox", "addressBar", "urlbar-inputbox", "view_id_url_bar",
                "OmniboxInput", "273"
            };
            foreach (var id in automationIds)
            {
                AutomationElement? el = root.FindFirst(TreeScope.Descendants,
                    new PropertyCondition(AutomationElement.AutomationIdProperty, id));
                if (el != null && TryReadValuePattern(el, out var v) && IsPlausibleUrlOrHost(v))
                    return v.Trim();
            }

            AutomationElementCollection? edits = root.FindAll(TreeScope.Descendants,
                new PropertyCondition(AutomationElement.ControlTypeProperty, ControlType.Edit));
            if (edits != null)
            {
                string best = "";
                double bestScore = 0;
                foreach (AutomationElement edit in edits)
                {
                    if (!TryReadValuePattern(edit, out var val)) continue;
                    val = val.Trim();
                    double score = ScoreAsUrlValue(val);
                    if (score > bestScore)
                    {
                        bestScore = score;
                        best = val;
                    }
                }

                if (bestScore >= 2)
                    return best;
            }

            AutomationElementCollection? docs = root.FindAll(TreeScope.Descendants,
                new PropertyCondition(AutomationElement.ControlTypeProperty, ControlType.Document));
            if (docs != null)
            {
                foreach (AutomationElement docEl in docs)
                {
                    try
                    {
                        string? name = docEl.Current.Name;
                        if (string.IsNullOrEmpty(name)) continue;
                        var m = RxUrlInText.Match(name);
                        if (m.Success) return m.Value;
                    }
                    catch
                    {
                        // ignore
                    }
                }
            }
        }
        catch
        {
            // ignore
        }

        return "";
    }

    private static bool TryReadValuePattern(AutomationElement el, out string value)
    {
        value = "";
        try
        {
            if (el.TryGetCurrentPattern(ValuePattern.Pattern, out object? o) && o is ValuePattern vp)
            {
                value = vp.Current.Value?.Trim() ?? "";
                return value.Length > 0;
            }
        }
        catch
        {
            // ignore
        }

        return false;
    }

    private static double ScoreAsUrlValue(string val)
    {
        if (val.StartsWith("http://", StringComparison.OrdinalIgnoreCase) ||
            val.StartsWith("https://", StringComparison.OrdinalIgnoreCase)) return 100;
        if (val.Contains("://", StringComparison.Ordinal) &&
            (val.StartsWith("chrome", StringComparison.OrdinalIgnoreCase) ||
             val.StartsWith("edge", StringComparison.OrdinalIgnoreCase) ||
             val.StartsWith("brave", StringComparison.OrdinalIgnoreCase))) return 90;
        if (val.Length is >= 4 and < 2048 &&
            val.Contains('.', StringComparison.Ordinal) &&
            !val.Contains('\n'))
        {
            if (Uri.TryCreate("https://" + val, UriKind.Absolute, out Uri? u) &&
                u.Host.Length > 3 && !u.Host.Contains(' ', StringComparison.Ordinal))
                return 70;
        }

        return 0;
    }

    private static bool IsPlausibleUrlOrHost(string v) => ScoreAsUrlValue(v) >= 50;

    private static bool IsValidDomainHost(string host)
    {
        if (string.IsNullOrWhiteSpace(host)) return false;
        host = host.Trim();
        if (host.Equals("localhost", StringComparison.OrdinalIgnoreCase)) return true;
        if (host.Contains('.') && !host.Contains(' ') && !host.StartsWith("-") && !host.EndsWith("-"))
            return true;
        return false;
    }

    private string ExtractDomain(string urlOrTitle, string pageTitle)
    {
        string work = urlOrTitle.Trim();
        var mUrl = RxUrlInText.Match(work);
        if (mUrl.Success) work = mUrl.Value;

        try
        {
            if (work.StartsWith("http", StringComparison.OrdinalIgnoreCase) &&
                Uri.TryCreate(work, UriKind.Absolute, out Uri? uri) &&
                IsValidDomainHost(uri.Host))
                return NormalizeHost(uri.Host);

            if (Uri.TryCreate("https://" + work, UriKind.Absolute, out Uri? uri2) &&
                IsValidDomainHost(uri2.Host))
                return NormalizeHost(uri2.Host);

            Match hm = RxHostLike.Match(work);
            if (hm.Success && IsValidDomainHost(hm.Groups["h"].Value))
                return NormalizeHost(hm.Groups["h"].Value);

            if (!string.IsNullOrEmpty(pageTitle))
            {
                hm = RxHostLike.Match(pageTitle);
                if (hm.Success && IsValidDomainHost(hm.Groups["h"].Value))
                    return NormalizeHost(hm.Groups["h"].Value);
            }

            if (TryParseAbsoluteUriForBrowser(work, out Uri? altUri))
            {
                if (!string.IsNullOrEmpty(altUri.Scheme) &&
                    !IsHttpFamily(altUri.Scheme) &&
                    !string.IsNullOrEmpty(altUri.PathAndQuery))
                {
                    string fallback = altUri.Scheme + "://" + altUri.PathAndQuery.TrimStart('/');
                    return TruncateForDisplay(fallback, 56);
                }
            }

            if (!string.IsNullOrWhiteSpace(pageTitle))
            {
                string t = pageTitle.Trim();
                return t.Length > 56 ? t[..56] + "…" : t;
            }
        }
        catch
        {
            // fall through
        }

        return "(no domain)";
    }

    private static string NormalizeHost(string host)
    {
        if (host.StartsWith("www.", StringComparison.OrdinalIgnoreCase) && host.Length > 4)
            return host[4..];
        return host;
    }

    private string StripBrowserSuffix(string title, string browserName)
    {
        var suffixes = new Dictionary<string, string[]>(StringComparer.OrdinalIgnoreCase)
        {
            { "chrome", new[] { " - Google Chrome", " – Google Chrome" } },
            { "msedge", new[] { " - Microsoft Edge", " – Microsoft Edge" } },
            { "brave", new[] { " - Brave", " – Brave" } },
            { "firefox", new[] { " — Mozilla Firefox", " - Mozilla Firefox" } },
            { "opera", new[] { " - Opera", " – Opera" } },
            { "vivaldi", new[] { " - Vivaldi", " – Vivaldi" } },
            { "chromium", new[] { " - Chromium", " – Chromium" } },
        };

        if (suffixes.TryGetValue(browserName, out string[]? suf))
        {
            foreach (string s in suf)
            {
                if (title.EndsWith(s, StringComparison.OrdinalIgnoreCase))
                    return title[..^s.Length].Trim();
            }
        }

        return title;
    }

    private string StickyBrowserUrl(int pid, string freshRead)
    {
        if (!string.IsNullOrWhiteSpace(freshRead))
        {
            string u = freshRead.Trim();
            _stickyBrowserUrlByPid[pid] = (u, DateTime.UtcNow);
            return u;
        }

        if (_stickyBrowserUrlByPid.TryGetValue(pid, out var t) &&
            (DateTime.UtcNow - t.WhenUtc).TotalSeconds < 8.0)
            return t.Url;

        return "";
    }

    private static string TruncateForDisplay(string s, int maxLen = 140)
    {
        if (string.IsNullOrWhiteSpace(s)) return s ?? "";
        string t = s.Trim();
        return t.Length > maxLen ? t[..maxLen] + "…" : t;
    }

    /// <summary>
    /// When the window caption lags behind the omnibox URL, derive a readable title from the URL
    /// so domain and title stay aligned.
    /// </summary>
    private static string CoherentPageTitle(string windowStrippedTitle, string url)
    {
        string w = windowStrippedTitle.Trim();
        if (string.IsNullOrWhiteSpace(url))
            return w;

        string u = url.Trim();
        if (!TryParseAbsoluteUriForBrowser(u, out Uri? uri))
            return string.IsNullOrEmpty(w) ? u : w;

        if (!IsHttpFamily(uri.Scheme) && !IsInternalBrowserScheme(uri.Scheme))
            return string.IsNullOrEmpty(w) ? u : w;

        string host = NormalizeHost(uri.Host);
        bool useSynthetic = IsGenericBrowserTitle(w)
            || (!string.IsNullOrEmpty(host) && w.Length > 0
                && !TitleContainsHostLoosely(w, host)
                && !TitleContainsPathSegment(w, uri));

        if (!useSynthetic)
            return string.IsNullOrEmpty(w) ? BuildPageLabelFromUri(uri) : w;

        string synthetic = BuildPageLabelFromUri(uri);
        return string.IsNullOrEmpty(synthetic) ? w : synthetic;
    }

    private static bool IsHttpFamily(string scheme) =>
        scheme.StartsWith("http", StringComparison.OrdinalIgnoreCase);

    private static bool IsInternalBrowserScheme(string scheme) =>
        scheme.StartsWith("chrome", StringComparison.OrdinalIgnoreCase)
        || scheme.StartsWith("edge", StringComparison.OrdinalIgnoreCase)
        || scheme.StartsWith("brave", StringComparison.OrdinalIgnoreCase)
        || scheme.Equals("about", StringComparison.OrdinalIgnoreCase);

    private static bool TryParseAbsoluteUriForBrowser(string url, out Uri uri)
    {
        uri = null!;
        if (Uri.TryCreate(url, UriKind.Absolute, out Uri? abs))
        {
            uri = abs;
            return true;
        }

        if (!url.Contains(':', StringComparison.Ordinal) &&
            Uri.TryCreate("https://" + url, UriKind.Absolute, out Uri? withHttps))
        {
            uri = withHttps;
            return true;
        }

        return false;
    }

    private static bool TitleContainsHostLoosely(string title, string hostNorm)
    {
        if (string.IsNullOrEmpty(title) || string.IsNullOrEmpty(hostNorm)) return false;
        if (title.Contains(hostNorm, StringComparison.OrdinalIgnoreCase)) return true;
        int dot = hostNorm.IndexOf('.');
        if (dot > 0)
        {
            string first = hostNorm[..dot];
            if (first.Length >= 3 && title.Contains(first, StringComparison.OrdinalIgnoreCase))
                return true;
        }

        return false;
    }

    private static bool TitleContainsPathSegment(string title, Uri uri)
    {
        string path = uri.AbsolutePath.Trim('/');
        if (string.IsNullOrEmpty(path)) return false;
        foreach (string p in path.Split('/', StringSplitOptions.RemoveEmptyEntries))
        {
            if (p.Length < 4) continue;
            if (title.Contains(p, StringComparison.OrdinalIgnoreCase)) return true;
        }

        return false;
    }

    private static bool IsGenericBrowserTitle(string t)
    {
        if (string.IsNullOrWhiteSpace(t)) return true;
        string x = t.Trim();
        if (x.Length < 2) return true;
        string[] g =
        {
            "new tab", "nouvel onglet", "new private window", "speed dial", "about:blank",
            "extensions", "chrome web store", "chargement…", "loading",
        };
        foreach (string s in g)
        {
            if (x.Equals(s, StringComparison.OrdinalIgnoreCase)) return true;
        }

        return false;
    }

    private static string BuildPageLabelFromUri(Uri uri)
    {
        try
        {
            if (IsHttpFamily(uri.Scheme))
            {
                string host = NormalizeHost(uri.Host);
                string path = uri.AbsolutePath.Trim('/');
                if (string.IsNullOrEmpty(path))
                {
                    string q = uri.Query.TrimStart('?');
                    if (q.Length > 0)
                    {
                        string qq = q.Length > 60 ? q[..60] + "…" : q;
                        return $"{host} ({qq})";
                    }

                    return host;
                }

                string seg = path.Split('/', StringSplitOptions.RemoveEmptyEntries).LastOrDefault() ?? "";
                if (seg.Length == 0) return host;
                if (seg.Length > 90) seg = seg[..90] + "…";
                return $"{host} — {seg}";
            }

            if (IsInternalBrowserScheme(uri.Scheme) ||
                uri.Scheme.Equals("about", StringComparison.OrdinalIgnoreCase))
            {
                return string.IsNullOrEmpty(uri.Host)
                    ? uri.Scheme + uri.PathAndQuery
                    : uri.Host + uri.PathAndQuery;
            }
        }
        catch
        {
            // fall through
        }

        return uri.ToString();
    }

    private static string TruncateMiddle(string s, int maxLen)
    {
        if (s.Length <= maxLen) return s;
        int half = (maxLen - 3) / 2;
        return s[..half] + "…" + s[^half..];
    }

    /// <summary>Normalize URL so UI Automation flicker (query string, trailing slash) does not reset sessions.</summary>
    private static string StableUrlForFingerprint(string url)
    {
        if (string.IsNullOrWhiteSpace(url)) return "";

        string t = url.Trim();
        try
        {
            if (!Uri.TryCreate(t, UriKind.Absolute, out Uri? u))
            {
                if (!t.Contains(':', StringComparison.Ordinal) &&
                    Uri.TryCreate("https://" + t, UriKind.Absolute, out Uri? u2))
                    u = u2;
            }

            if (u == null || string.IsNullOrEmpty(u.Host)) return t.ToLowerInvariant();

            string path = u.AbsolutePath;
            if (path.Length > 160) path = path[..160];

            return $"{u.Scheme}://{u.Host}{path}".ToLowerInvariant();
        }
        catch
        {
            return t.ToLowerInvariant();
        }
    }

    private static bool IsWindowsJumpListRecentFolder(string? directoryPath)
    {
        if (string.IsNullOrEmpty(directoryPath)) return false;
        try
        {
            string root = Path.GetFullPath(Environment.GetFolderPath(Environment.SpecialFolder.Recent));
            string dir = Path.GetFullPath(directoryPath);
            return dir.StartsWith(root, StringComparison.OrdinalIgnoreCase);
        }
        catch
        {
            return false;
        }
    }

    private void StartFileWatchers()
    {
        string recent = Environment.GetFolderPath(Environment.SpecialFolder.Recent);
        var folders = new[]
        {
            Environment.GetFolderPath(Environment.SpecialFolder.Desktop),
            Environment.GetFolderPath(Environment.SpecialFolder.MyDocuments),
            Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Downloads",
            Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Pictures",
            Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Videos",
            Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Music",
            recent
        };

        string? oneDriveFromEnv = Environment.GetEnvironmentVariable("OneDrive");
        string oneDriveDefault = Path.Combine(Environment.GetFolderPath(Environment.SpecialFolder.UserProfile), "OneDrive");
        var foldersList = new List<string>(folders);
        if (!string.IsNullOrWhiteSpace(oneDriveFromEnv))
            foldersList.Add(oneDriveFromEnv);
        if (!foldersList.Contains(oneDriveDefault, StringComparer.OrdinalIgnoreCase))
            foldersList.Add(oneDriveDefault);

        foreach (string? folder in foldersList)
        {
            if (string.IsNullOrEmpty(folder) || !Directory.Exists(folder)) continue;
            try
            {
                bool isRecent = folder.Equals(recent, StringComparison.OrdinalIgnoreCase);
                var watcher = new FileSystemWatcher(folder)
                {
                    IncludeSubdirectories = !isRecent,
                    NotifyFilter = NotifyFilters.FileName | NotifyFilters.LastWrite | NotifyFilters.DirectoryName | NotifyFilters.CreationTime | NotifyFilters.Size,
                    EnableRaisingEvents = true
                };
                watcher.Created += (_, e) => OnWatcherCreated(e.FullPath, isRecent);
                watcher.Deleted += (_, e) => OnWatcherDeleted(e.FullPath);
                watcher.Changed += (_, e) => OnWatcherChanged(e.FullPath);
                watcher.Renamed += (_, e) => OnWatcherRenamed(e.OldFullPath, e.FullPath);
                _fileWatchers.Add(watcher);
            }
            catch (Exception ex)
            {
                Debug.WriteLine($"[FileWatcher Error] {folder}: {ex.Message}");
            }
        }
    }

    private void OnWatcherCreated(string fullPath, bool fromRecentFolder)
    {
        string path = NormalizeWatcherPath(fullPath);
        if (ShouldIgnorePath(path)) return;
        if (Directory.Exists(path) && !File.Exists(path)) return;
        if (!File.Exists(path)) return;

        string fileName = Path.GetFileName(path);
        string folderPath = Path.GetDirectoryName(path) ?? "";
        if (ShouldIgnoreDownloadsShortcutChurn(path, folderPath))
            return;

        string ext = Path.GetExtension(fileName).ToLowerInvariant();

        if (fromRecentFolder && ext.Equals(".lnk", StringComparison.OrdinalIgnoreCase))
        {
            string key = fileName.ToLowerInvariant();
            lock (_fileMetaLock)
            {
                if (_jumpListShortcutCooldown.TryGetValue(key, out DateTime last) &&
                    (DateTime.UtcNow - last).TotalSeconds < 10)
                    return;

                _jumpListShortcutCooldown[key] = DateTime.UtcNow;
            }
        }

        lock (_fileMetaLock)
        {
            try { _lastKnownWriteUtc[path] = File.GetLastWriteTimeUtc(path); }
            catch { /* ignore */ }

            _suppressModifiedUntil[path] = DateTime.UtcNow.AddSeconds(5);
        }

        string label = "Created";
        if (IsDownloadFolder(folderPath)) label = "Downloaded";
        else if (fromRecentFolder && ext.Equals(".lnk", StringComparison.OrdinalIgnoreCase))
            label = "Opened (from Windows Recent)";

        var fileActivity = new FileActivity
        {
            Time = DateTime.Now,
            Type = label,
            FilePath = path,
            FileName = fileName,
            Extension = ext,
            Folder = GetFolderAlias(folderPath)
        };

        // Save locally before emitting event
        LocalTrackingStorage.SaveFileActivity(fileActivity, _agentId, _agentName);

        TryEmitFile(
            $"created:{path}",
            fileActivity);
    }

    private void OnWatcherChanged(string fullPath)
    {
        string path = NormalizeWatcherPath(fullPath);
        if (ShouldIgnorePath(path)) return;
        if (!File.Exists(path)) return;

        string folderPath = Path.GetDirectoryName(path) ?? "";
        if (IsWindowsJumpListRecentFolder(folderPath))
            return;

        lock (_fileMetaLock)
        {
            if (_suppressModifiedUntil.TryGetValue(path, out DateTime until) && DateTime.UtcNow < until)
                return;
        }

        DateTime wt;
        try { wt = File.GetLastWriteTimeUtc(path); }
        catch { return; }

        lock (_fileMetaLock)
        {
            if (!_lastKnownWriteUtc.TryGetValue(path, out DateTime prevWt))
            {
                _lastKnownWriteUtc[path] = wt;
                return;
            }

            double dt = (wt - prevWt).TotalSeconds;
            if (dt < 1.25 && dt >= -0.01)
                return;

            _lastKnownWriteUtc[path] = wt;
        }

        string fileName = Path.GetFileName(path);
        var fileActivity = new FileActivity
        {
            Time = DateTime.Now,
            Type = "Modified",
            FilePath = path,
            FileName = fileName,
            Extension = Path.GetExtension(fileName).ToLowerInvariant(),
            Folder = GetFolderAlias(folderPath)
        };

        // Save locally before emitting event
        LocalTrackingStorage.SaveFileActivity(fileActivity, _agentId, _agentName);

        TryEmitFile(
            $"modified:{path}",
            fileActivity);
    }

    private void OnWatcherDeleted(string fullPath)
    {
        string path = NormalizeWatcherPath(fullPath);
        if (ShouldIgnorePath(path)) return;

        string folderPath = Path.GetDirectoryName(path) ?? "";

        if (IsWindowsJumpListRecentFolder(folderPath))
            return;

        lock (_fileMetaLock)
        {
            _lastKnownWriteUtc.Remove(path);
            _suppressModifiedUntil.Remove(path);
        }

        string fileName = Path.GetFileName(path);
        var fileActivity = new FileActivity
        {
            Time = DateTime.Now,
            Type = "Deleted",
            FilePath = path,
            FileName = fileName,
            Extension = Path.GetExtension(fileName).ToLowerInvariant(),
            Folder = GetFolderAlias(folderPath)
        };

        // Save locally before emitting event
        LocalTrackingStorage.SaveFileActivity(fileActivity, _agentId, _agentName);

        TryEmitFile(
            $"deleted:{path}",
            fileActivity);
    }

    private void OnWatcherRenamed(string oldFullPath, string newFullPath)
    {
        string oldP = NormalizeWatcherPath(oldFullPath);
        string newP = NormalizeWatcherPath(newFullPath);
        if (ShouldIgnorePath(oldP) && ShouldIgnorePath(newP)) return;

        if (IsWindowsJumpListRecentFolder(Path.GetDirectoryName(oldP) ?? "") ||
            IsWindowsJumpListRecentFolder(Path.GetDirectoryName(newP) ?? ""))
            return;

        lock (_fileMetaLock)
        {
            if (_lastKnownWriteUtc.TryGetValue(oldP, out DateTime wt))
            {
                _lastKnownWriteUtc.Remove(oldP);
                _lastKnownWriteUtc[newP] = wt;
            }

            if (_suppressModifiedUntil.TryGetValue(oldP, out DateTime u))
            {
                _suppressModifiedUntil.Remove(oldP);
                _suppressModifiedUntil[newP] = u;
            }
        }

        var fileActivity = new FileActivity
        {
            Time = DateTime.Now,
            Type = "Renamed",
            FilePath = $"{oldP} → {newP}",
            FileName = Path.GetFileName(newP),
            Extension = Path.GetExtension(newP).ToLowerInvariant(),
            Folder = GetFolderAlias(Path.GetDirectoryName(newP) ?? ""),
            Details = oldP
        };

        // Save locally before emitting event
        LocalTrackingStorage.SaveFileActivity(fileActivity, _agentId, _agentName);

        TryEmitFile(
            $"renamed:{oldP}->{newP}",
            fileActivity);
    }

    private static string NormalizeWatcherPath(string fullPath)
    {
        try { return Path.GetFullPath(fullPath); }
        catch { return fullPath; }
    }

    private static bool ShouldIgnorePath(string fullPath)
    {
        if (string.IsNullOrWhiteSpace(fullPath)) return true;
        string lower = fullPath.ToLowerInvariant();
        if (lower.Contains("\\node_modules\\")) return true;
        if (lower.Contains("\\.git\\")) return true;
        if (lower.Contains("\\appdata\\local\\temp\\")) return true;
        if (lower.Contains("\\.gradle\\caches\\")) return true;
        if (lower.Contains("\\jetbrains\\") && lower.Contains("\\caches\\")) return true;
        if (lower.Contains("$recycle.bin")) return true;
        if (lower.Contains("\\system volume information")) return true;

        string name = Path.GetFileName(fullPath);
        string ext = Path.GetExtension(name).ToLowerInvariant();
        if (ext is ".tmp" or ".temp" or ".part" or ".crdownload" or ".download" or ".partial") return true;
        if (name.Equals("thumbs.db", StringComparison.OrdinalIgnoreCase)) return true;
        if (name.Equals("desktop.ini", StringComparison.OrdinalIgnoreCase)) return true;
        if (name.StartsWith("~$", StringComparison.Ordinal)) return true;
        if (ext.Equals(".lnk", StringComparison.OrdinalIgnoreCase) &&
            (name.Equals("téléchargements.lnk", StringComparison.OrdinalIgnoreCase) ||
             name.Equals("telechargements.lnk", StringComparison.OrdinalIgnoreCase) ||
             name.Equals("téléchargement.lnk", StringComparison.OrdinalIgnoreCase) ||
             name.Equals("telechargement.lnk", StringComparison.OrdinalIgnoreCase)))
            return true;
        return false;
    }

    private void TryEmitFile(string dedupKey, FileActivity activity)
    {
        lock (_recentFileEvents)
        {
            if (_recentFileEvents.Contains(dedupKey)) return;
            _recentFileEvents.Add(dedupKey);
        }

        _ = Task.Delay(1200).ContinueWith(_ =>
        {
            lock (_recentFileEvents) _recentFileEvents.Remove(dedupKey);
        });

        FileActivityDetected?.Invoke(this, new FileActivityEventArgs { FileActivity = activity });
    }

    private static bool IsDownloadFolder(string folder)
    {
        string downloads = Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Downloads";
        return folder.StartsWith(downloads, StringComparison.OrdinalIgnoreCase);
    }

    /// <summary>Edge/Explorer often rewrite generic shortcuts (e.g. téléchargement.lnk) in Downloads — not user file opens.</summary>
    private static bool ShouldIgnoreDownloadsShortcutChurn(string fullPath, string folderPath)
    {
        if (!IsDownloadFolder(folderPath)) return false;
        string name = Path.GetFileName(fullPath);
        if (!name.EndsWith(".lnk", StringComparison.OrdinalIgnoreCase))
            return false;

        // Ignore only the auto-generated download shortcut churn file.
        return name.Equals("téléchargement.lnk", StringComparison.OrdinalIgnoreCase)
               || name.Equals("telechargement.lnk", StringComparison.OrdinalIgnoreCase)
               || name.Equals("téléchargements.lnk", StringComparison.OrdinalIgnoreCase)
               || name.Equals("telechargements.lnk", StringComparison.OrdinalIgnoreCase);
    }

    private static string GetFolderAlias(string folder)
    {
        var aliases = new Dictionary<string, string>(StringComparer.OrdinalIgnoreCase)
        {
            { Environment.GetFolderPath(Environment.SpecialFolder.Desktop), "Desktop" },
            { Environment.GetFolderPath(Environment.SpecialFolder.MyDocuments), "Documents" },
            { Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Downloads", "Downloads" },
            { Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Pictures", "Pictures" },
            { Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Videos", "Videos" },
            { Environment.GetFolderPath(Environment.SpecialFolder.UserProfile) + @"\Music", "Music" },
            { Environment.GetFolderPath(Environment.SpecialFolder.Recent), "Recent" },
        };
        foreach (KeyValuePair<string, string> kv in aliases)
        {
            if (folder.StartsWith(kv.Key, StringComparison.OrdinalIgnoreCase))
                return kv.Value;
        }

        return folder;
    }

    private string GetDisplayName(string processName)
    {
        if (DisplayNames.TryGetValue(processName, out string? name)) return name;
        if (string.IsNullOrEmpty(processName)) return "Unknown";
        return char.ToUpper(processName[0]) + processName[1..].ToLower();
    }

    public void Stop()
    {
        _trackTimer?.Stop();
        _trackTimer?.Dispose();
        _trackTimer = null;

        CloseCurrentForegroundSegment();

        foreach (FileSystemWatcher w in _fileWatchers)
        {
            w.EnableRaisingEvents = false;
            w.Dispose();
        }

        _fileWatchers.Clear();
    }

    [DllImport("user32.dll", CharSet = CharSet.Unicode)] private static extern IntPtr GetForegroundWindow();
    [DllImport("user32.dll", CharSet = CharSet.Unicode, SetLastError = true)] private static extern int GetWindowText(IntPtr hWnd, StringBuilder text, int count);
    [DllImport("user32.dll")] private static extern uint GetWindowThreadProcessId(IntPtr hWnd, out uint lpdwProcessId);
    [DllImport("user32.dll")] private static extern bool IsWindowVisible(IntPtr hWnd);
    [DllImport("user32.dll")] private static extern bool EnumWindows(EnumWindowsProc lpEnumFunc, IntPtr lParam);

    private delegate bool EnumWindowsProc(IntPtr hWnd, IntPtr lParam);
}
