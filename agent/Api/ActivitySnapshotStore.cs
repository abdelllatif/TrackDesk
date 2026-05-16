using System.Collections.Generic;
using System.Linq;
using agent;
using agent.Api.Contracts;

namespace agent.Api;

/// <summary>Thread-safe mirror of tracker/UI state for HTTP API consumers.</summary>
public sealed class ActivitySnapshotStore
{
    public static ActivitySnapshotStore Instance { get; } = new();

    private readonly object _gate = new();
    private string _agentId = "";
    private string _agentName = "";
    private string _foregroundMessage = "";
    private DateTimeOffset _lastAppsSyncUtc;
    private List<LiveWindowDto> _liveWindows = new();
    private List<AppHistoryDto> _appsHistory = new();
    private List<BrowserSessionDto> _browserSessions = new();
    private readonly List<BrowserVisitDto> _browserVisitLog = new();
    private Dictionary<string, double> _domainTotalsThisRun = new(StringComparer.OrdinalIgnoreCase);
    private readonly List<FileActivityDto> _fileLog = new();
    private readonly List<AppForegroundSessionDto> _appForegroundSessions = new();

    private const int MaxBrowserVisits = 400;
    private const int MaxFileEvents = 250;

    public void Configure(string agentId, string agentName)
    {
        lock (_gate)
        {
            _agentId = agentId ?? "";
            _agentName = agentName ?? "Agent";
        }
    }

    public void SetForeground(string message)
    {
        lock (_gate) _foregroundMessage = message ?? "";
    }

    public void SyncFromAppsUpdated(AppsUpdatedEventArgs e)
    {
        lock (_gate)
        {
            _lastAppsSyncUtc = DateTimeOffset.UtcNow;
            _liveWindows = e.LiveWindows.Select(LiveWindowDto.From).ToList();
            _appsHistory = e.AppsHistory.Values
                .Select(AppHistoryDto.From)
                .OrderByDescending(a => a.ForegroundSeconds)
                .ToList();
            _browserSessions = e.ActiveBrowserSessions.Select(BrowserSessionDto.From).ToList();
            _domainTotalsThisRun = new Dictionary<string, double>(e.BrowserDomainTotals, StringComparer.OrdinalIgnoreCase);
        }
    }

    public void RecordBrowserNavigated(BrowserNavigatedEventArgs e)
    {
        if (e.IsUpdate && !e.SessionEnded)
            return;

        BrowserHistory h = e.BrowserHistory;
        lock (_gate)
        {
            if (!e.IsUpdate && !e.SessionEnded)
            {
                _browserVisitLog.Insert(0, BrowserVisitDto.From(h));
                while (_browserVisitLog.Count > MaxBrowserVisits)
                    _browserVisitLog.RemoveAt(_browserVisitLog.Count - 1);
            }
            else if (e.SessionEnded)
            {
                BrowserVisitDto? row = _browserVisitLog.FirstOrDefault(v =>
                    v.ProcessId == h.ProcessId &&
                    Math.Abs((v.VisitStartedUtc - new DateTimeOffset(h.VisitTime)).TotalSeconds) < 3);
                if (row != null)
                {
                    row.VisitEndedUtc = h.EndTime.HasValue ? new DateTimeOffset(h.EndTime.Value) : DateTimeOffset.UtcNow;
                    row.DurationSeconds = h.DurationSeconds;
                }
                else
                {
                    _browserVisitLog.Insert(0, BrowserVisitDto.From(h));
                    while (_browserVisitLog.Count > MaxBrowserVisits)
                        _browserVisitLog.RemoveAt(_browserVisitLog.Count - 1);
                }
            }
        }
    }

    public void RecordAppForegroundSession(AppForegroundSession session)
    {
        AppForegroundSessionDto dto = AppForegroundSessionDto.From(session);
        lock (_gate)
        {
            _appForegroundSessions.Insert(0, dto);
            while (_appForegroundSessions.Count > 500)
                _appForegroundSessions.RemoveAt(_appForegroundSessions.Count - 1);
        }
    }

    public void PushFile(FileActivity f)
    {
        lock (_gate)
        {
            _fileLog.Insert(0, FileActivityDto.From(f));
            while (_fileLog.Count > MaxFileEvents)
                _fileLog.RemoveAt(_fileLog.Count - 1);
        }
    }

    public HealthDto GetHealth(int apiPort)
    {
        lock (_gate)
        {
            return new HealthDto
            {
                Status = "ok",
                AgentId = _agentId,
                AgentName = _agentName,
                ServerUtc = DateTimeOffset.UtcNow,
                SnapshotLastUpdatedUtc = _lastAppsSyncUtc,
                ApiPort = apiPort
            };
        }
    }

    public FullSnapshotDto GetFullSnapshot()
    {
        lock (_gate)
        {
            Dictionary<string, BrowserDailyStatsStore.DomainDay> today = BrowserDailyStatsStore.GetToday();
            IEnumerable<string> domains = _domainTotalsThisRun.Keys
                .Union(today.Keys, StringComparer.OrdinalIgnoreCase);

            List<BrowserDomainStatDto> domainStats = domains
                .OrderByDescending(d =>
                    _domainTotalsThisRun.GetValueOrDefault(d, 0) +
                    (today.TryGetValue(d, out BrowserDailyStatsStore.DomainDay? z) ? z.Seconds : 0))
                .Select(d =>
                {
                    today.TryGetValue(d, out BrowserDailyStatsStore.DomainDay? day);
                    return new BrowserDomainStatDto
                    {
                        Domain = d,
                        SecondsThisRun = _domainTotalsThisRun.GetValueOrDefault(d, 0),
                        VisitsToday = day?.Visits ?? 0,
                        SecondsRecordedToday = day?.Seconds ?? 0
                    };
                })
                .ToList();

            return new FullSnapshotDto
            {
                AgentId = _agentId,
                AgentName = _agentName,
                ForegroundMessage = _foregroundMessage,
                ServerUtc = DateTimeOffset.UtcNow,
                Foreground = new LiveForegroundDto { Message = _foregroundMessage },
                LiveWindows = _liveWindows.ToList(),
                AppsHistory = _appsHistory.ToList(),
                AppForegroundSessions = _appForegroundSessions.ToList(),
                ActiveBrowserSessions = _browserSessions.ToList(),
                BrowserVisitLog = _browserVisitLog.ToList(),
                BrowserDomainStats = domainStats,
                RecentFileActivity = _fileLog.ToList()
            };
        }
    }

    public List<LiveWindowDto> GetLiveWindows()
    {
        lock (_gate) return _liveWindows.ToList();
    }

    public List<AppHistoryDto> GetAppsHistory()
    {
        lock (_gate) return _appsHistory.ToList();
    }

    public List<AppForegroundSessionDto> GetAppForegroundSessions()
    {
        lock (_gate) return _appForegroundSessions.ToList();
    }

    public List<BrowserSessionDto> GetActiveBrowserSessions()
    {
        lock (_gate) return _browserSessions.ToList();
    }

    public List<BrowserVisitDto> GetBrowserVisitLog()
    {
        lock (_gate) return _browserVisitLog.ToList();
    }

    public List<FileActivityDto> GetRecentFiles()
    {
        lock (_gate) return _fileLog.ToList();
    }

    public List<BrowserDomainStatDto> GetBrowserDomainStats()
    {
        lock (_gate)
        {
            Dictionary<string, BrowserDailyStatsStore.DomainDay> today = BrowserDailyStatsStore.GetToday();
            IEnumerable<string> domains = _domainTotalsThisRun.Keys.Union(today.Keys, StringComparer.OrdinalIgnoreCase);
            return domains
                .OrderByDescending(d =>
                    _domainTotalsThisRun.GetValueOrDefault(d, 0) +
                    (today.TryGetValue(d, out BrowserDailyStatsStore.DomainDay? z) ? z.Seconds : 0))
                .Select(d =>
                {
                    today.TryGetValue(d, out BrowserDailyStatsStore.DomainDay? day);
                    return new BrowserDomainStatDto
                    {
                        Domain = d,
                        SecondsThisRun = _domainTotalsThisRun.GetValueOrDefault(d, 0),
                        VisitsToday = day?.Visits ?? 0,
                        SecondsRecordedToday = day?.Seconds ?? 0
                    };
                })
                .ToList();
        }
    }

    public LiveForegroundDto GetForeground()
    {
        lock (_gate) return new LiveForegroundDto { Message = _foregroundMessage };
    }

    public object GetDailyStats()
    {
        lock (_gate)
        {
            Dictionary<string, BrowserDailyStatsStore.DomainDay> today = BrowserDailyStatsStore.GetToday();
            return new
            {
                AgentId = _agentId,
                AgentName = _agentName,
                Date = DateTime.UtcNow.ToString("yyyy-MM-dd"),
                Stats = today.Select(kv => new
                {
                    Domain = kv.Key,
                    Visits = kv.Value.Visits,
                    Seconds = kv.Value.Seconds
                }).ToList()
            };
        }
    }
}
