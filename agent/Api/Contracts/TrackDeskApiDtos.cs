using agent;

namespace agent.Api.Contracts;

/// <summary>Root payload matching all dashboard tabs (single poll for Ajax).</summary>
public sealed class FullSnapshotDto
{
    public string AgentId { get; set; } = "";
    public string AgentName { get; set; } = "";
    public string ForegroundMessage { get; set; } = "";
    public DateTimeOffset ServerUtc { get; set; }

    public LiveForegroundDto Foreground { get; set; } = new();
    public List<LiveWindowDto> LiveWindows { get; set; } = new();
    public List<AppHistoryDto> AppsHistory { get; set; } = new();
    public List<AppForegroundSessionDto> AppForegroundSessions { get; set; } = new();
    public List<BrowserSessionDto> ActiveBrowserSessions { get; set; } = new();
    public List<BrowserVisitDto> BrowserVisitLog { get; set; } = new();
    public List<BrowserDomainStatDto> BrowserDomainStats { get; set; } = new();
    public List<FileActivityDto> RecentFileActivity { get; set; } = new();
}

public sealed class LiveForegroundDto
{
    public string Message { get; set; } = "";
}

/// <summary>Live Tracking tab — one row per visible window.</summary>
public sealed class LiveWindowDto
{
    public long WindowHandle { get; set; }
    public int ProcessId { get; set; }
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public string WindowTitle { get; set; } = "";
    public DateTimeOffset WindowFirstSeenUtc { get; set; }
    public string CurrentTabOrUrlHint { get; set; } = "";
    public double SeenSeconds { get; set; }

    public static LiveWindowDto From(AppInfo a) => new()
    {
        WindowHandle = a.WindowHandle,
        ProcessId = a.ProcessId,
        ProcessName = a.ProcessName,
        DisplayName = a.DisplayName,
        WindowTitle = a.WindowTitle,
        WindowFirstSeenUtc = new DateTimeOffset(a.StartTime),
        CurrentTabOrUrlHint = a.CurrentTab,
        SeenSeconds = a.DurationSeconds
    };
}

/// <summary>Apps History tab — foreground time per application.</summary>
public sealed class AppHistoryDto
{
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public double ForegroundSeconds { get; set; }
    public double TotalSeconds { get; set; }

    public static AppHistoryDto From(AppInfo a) => new()
    {
        ProcessName = a.ProcessName,
        DisplayName = a.DisplayName,
        ForegroundSeconds = a.DisplayedForegroundSeconds,
        TotalSeconds = a.TotalDurationSeconds
    };
}

/// <summary>Foreground focus segments (application + window title + start/end).</summary>
public sealed class AppForegroundSessionDto
{
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public string WindowTitle { get; set; } = "";
    public DateTimeOffset StartedUtc { get; set; }
    public DateTimeOffset EndedUtc { get; set; }
    public double DurationSeconds { get; set; }

    public static AppForegroundSessionDto From(AppForegroundSession s) => new()
    {
        ProcessName = s.ProcessName,
        DisplayName = s.DisplayName,
        WindowTitle = s.WindowTitle,
        StartedUtc = new DateTimeOffset(s.StartUtc),
        EndedUtc = new DateTimeOffset(s.EndUtc),
        DurationSeconds = s.DurationSeconds
    };
}

/// <summary>Browser Tracking — live session row (one per browser OS process with a window).</summary>
public sealed class BrowserSessionDto
{
    public int ProcessId { get; set; }
    public long MainWindowHandle { get; set; }
    public string Browser { get; set; } = "";
    public string Domain { get; set; } = "";
    public string PageTitle { get; set; } = "";
    public string Url { get; set; } = "";
    public DateTimeOffset VisitStartedUtc { get; set; }
    public DateTimeOffset? VisitEndedUtc { get; set; }
    public double DurationSeconds { get; set; }

    public static BrowserSessionDto From(BrowserHistory h) => new()
    {
        ProcessId = h.ProcessId,
        MainWindowHandle = h.MainWindowHandle,
        Browser = h.Browser,
        Domain = h.Domain,
        PageTitle = h.PageTitle,
        Url = h.Url,
        VisitStartedUtc = new DateTimeOffset(h.VisitTime),
        VisitEndedUtc = h.EndTime.HasValue ? new DateTimeOffset(h.EndTime.Value) : null,
        DurationSeconds = h.DurationSeconds
    };
}

/// <summary>Browser visit log (completed + active rows mirrored from UI list).</summary>
public sealed class BrowserVisitDto
{
    public int ProcessId { get; set; }
    public string Browser { get; set; } = "";
    public string Domain { get; set; } = "";
    public string PageTitle { get; set; } = "";
    public string Url { get; set; } = "";
    public DateTimeOffset VisitStartedUtc { get; set; }
    public DateTimeOffset? VisitEndedUtc { get; set; }
    public double DurationSeconds { get; set; }

    public static BrowserVisitDto From(BrowserHistory h) => new()
    {
        ProcessId = h.ProcessId,
        Browser = h.Browser,
        Domain = h.Domain,
        PageTitle = h.PageTitle,
        Url = h.Url,
        VisitStartedUtc = new DateTimeOffset(h.VisitTime),
        VisitEndedUtc = h.EndTime.HasValue ? new DateTimeOffset(h.EndTime.Value) : null,
        DurationSeconds = h.DurationSeconds
    };
}
public sealed class BrowserDomainStatDto
{
    public string Domain { get; set; } = "";
    public double SecondsThisRun { get; set; }
    public int VisitsToday { get; set; }
    public double SecondsRecordedToday { get; set; }
}

/// <summary>File Tracking tab rows.</summary>
public sealed class FileActivityDto
{
    public DateTimeOffset TimeUtc { get; set; }
    public string Type { get; set; } = "";
    public string Folder { get; set; } = "";
    public string FileName { get; set; } = "";
    public string Extension { get; set; } = "";
    public string FilePath { get; set; } = "";
    public string Details { get; set; } = "";

    public static FileActivityDto From(FileActivity f) => new()
    {
        TimeUtc = new DateTimeOffset(f.Time),
        Type = f.Type,
        Folder = f.Folder,
        FileName = f.FileName,
        Extension = f.Extension,
        FilePath = f.FilePath,
        Details = f.Details
    };
}

public sealed class HealthDto
{
    public string Status { get; set; } = "ok";
    public string AgentId { get; set; } = "";
    public string AgentName { get; set; } = "";
    public DateTimeOffset ServerUtc { get; set; }
    public DateTimeOffset SnapshotLastUpdatedUtc { get; set; }
    public int ApiPort { get; set; }
}
