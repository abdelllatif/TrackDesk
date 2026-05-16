using System;
using System.Collections.Generic;
using System.IO;
using System.Linq;
using System.Text.Json;
using System.Threading;
using System.Threading.Tasks;
using agent;
using agent.Api.Contracts;

namespace agent.Services;

/// <summary>Persists all tracking events to local JSON files before API sync. Ensures no data loss on crashes/network issues.</summary>
public static class LocalTrackingStorage
{
    private static readonly string StorageDirectory = Path.Combine(
        Environment.GetFolderPath(Environment.SpecialFolder.LocalApplicationData),
        "TrackDesk",
        "TrackingData");

    private static readonly object _lock = new();
    private static readonly JsonSerializerOptions JsonOptions = new()
    {
        PropertyNamingPolicy = JsonNamingPolicy.CamelCase,
        WriteIndented = true
    };

    static LocalTrackingStorage()
    {
        Directory.CreateDirectory(StorageDirectory);
    }

    /// <summary>Save an app foreground session to local storage.</summary>
    public static void SaveAppForegroundSession(AppForegroundSession session, string agentId, string agentName)
    {
        try
        {
            var dto = new
            {
                Type = "AppForegroundSession",
                AgentId = agentId,
                AgentName = agentName,
                Data = new
                {
                    session.ProcessName,
                    session.DisplayName,
                    session.WindowTitle,
                    StartUtc = session.StartUtc,
                    EndUtc = session.EndUtc,
                    DurationSeconds = session.DurationSeconds
                },
                TimestampUtc = DateTime.UtcNow
            };

            string fileName = $"app_session_{Guid.NewGuid()}.json";
            WriteToFile(fileName, dto);
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] AppForegroundSession: {ex.Message}");
        }
    }

    /// <summary>Save a browser navigation event to local storage.</summary>
    public static void SaveBrowserNavigation(BrowserHistory history, string agentId, string agentName, bool sessionEnded)
    {
        try
        {
            var dto = new
            {
                Type = "BrowserNavigation",
                AgentId = agentId,
                AgentName = agentName,
                Data = new
                {
                    history.ProcessId,
                    history.MainWindowHandle,
                    history.Browser,
                    history.Domain,
                    history.PageTitle,
                    history.Url,
                    VisitTime = history.VisitTime,
                    EndTime = history.EndTime,
                    DurationSeconds = history.DurationSeconds,
                    SessionEnded = sessionEnded
                },
                TimestampUtc = DateTime.UtcNow
            };

            string fileName = $"browser_nav_{Guid.NewGuid()}.json";
            WriteToFile(fileName, dto);
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] BrowserNavigation: {ex.Message}");
        }
    }

    /// <summary>Save a file activity event to local storage.</summary>
    public static void SaveFileActivity(FileActivity activity, string agentId, string agentName)
    {
        try
        {
            var dto = new
            {
                Type = "FileActivity",
                AgentId = agentId,
                AgentName = agentName,
                Data = new
                {
                    activity.Time,
                    activity.Type,
                    activity.Folder,
                    activity.FileName,
                    activity.Extension,
                    activity.FilePath,
                    activity.Details
                },
                TimestampUtc = DateTime.UtcNow
            };

            string fileName = $"file_activity_{Guid.NewGuid()}.json";
            WriteToFile(fileName, dto);
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] FileActivity: {ex.Message}");
        }
    }

    /// <summary>Save a live apps snapshot to local storage.</summary>
    public static void SaveLiveAppsSnapshot(List<AppInfo> liveApps, string agentId, string agentName)
    {
        try
        {
            var dto = new
            {
                Type = "LiveAppsSnapshot",
                AgentId = agentId,
                AgentName = agentName,
                Data = liveApps.Select(a => new
                {
                    a.WindowHandle,
                    a.ProcessId,
                    a.ProcessName,
                    a.DisplayName,
                    a.WindowTitle,
                    a.StartTime,
                    a.DurationSeconds,
                    a.CurrentTab
                }),
                TimestampUtc = DateTime.UtcNow
            };

            string fileName = $"live_apps_{Guid.NewGuid()}.json";
            WriteToFile(fileName, dto);
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] LiveAppsSnapshot: {ex.Message}");
        }
    }

    /// <summary>Save browser domain stats to local storage.</summary>
    public static void SaveBrowserDomainStats(Dictionary<string, double> domainTotals, string agentId, string agentName)
    {
        try
        {
            var dto = new
            {
                Type = "BrowserDomainStats",
                AgentId = agentId,
                AgentName = agentName,
                Data = domainTotals.Select(kv => new
                {
                    Domain = kv.Key,
                    Seconds = kv.Value
                }),
                TimestampUtc = DateTime.UtcNow
            };

            string fileName = $"domain_stats_{Guid.NewGuid()}.json";
            WriteToFile(fileName, dto);
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] BrowserDomainStats: {ex.Message}");
        }
    }

    /// <summary>Save daily stats to local storage.</summary>
    public static void SaveDailyStats(Dictionary<string, BrowserDailyStatsStore.DomainDay> dailyStats, string agentId, string agentName)
    {
        try
        {
            var dto = new
            {
                Type = "DailyStats",
                AgentId = agentId,
                AgentName = agentName,
                Data = dailyStats.Select(kv => new
                {
                    Domain = kv.Key,
                    kv.Value.Visits,
                    kv.Value.Seconds
                }),
                TimestampUtc = DateTime.UtcNow
            };

            string fileName = $"daily_stats_{Guid.NewGuid()}.json";
            WriteToFile(fileName, dto);
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] DailyStats: {ex.Message}");
        }
    }

    private static void WriteToFile(string fileName, object data)
    {
        lock (_lock)
        {
            string filePath = Path.Combine(StorageDirectory, fileName);
            string json = JsonSerializer.Serialize(data, JsonOptions);
            File.WriteAllText(filePath, json);
        }
    }

    /// <summary>Get all unsent tracking events from local storage.</summary>
    public static List<StoredTrackingEvent> GetAllUnsentEvents()
    {
        lock (_lock)
        {
            var events = new List<StoredTrackingEvent>();
            
            if (!Directory.Exists(StorageDirectory))
                return events;

            foreach (string file in Directory.GetFiles(StorageDirectory, "*.json"))
            {
                try
                {
                    string json = File.ReadAllText(file);
                    var data = JsonSerializer.Deserialize<JsonElement>(json);
                    
                    events.Add(new StoredTrackingEvent
                    {
                        FilePath = file,
                        Type = data.GetProperty("Type").GetString() ?? "",
                        AgentId = data.GetProperty("AgentId").GetString() ?? "",
                        AgentName = data.GetProperty("AgentName").GetString() ?? "",
                        DataElement = data.GetProperty("Data"),
                        TimestampUtc = data.GetProperty("TimestampUtc").GetDateTime()
                    });
                }
                catch (Exception ex)
                {
                    System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] Reading {file}: {ex.Message}");
                }
            }

            return events.OrderBy(e => e.TimestampUtc).ToList();
        }
    }

    /// <summary>Delete a stored event file after successful sync.</summary>
    public static void DeleteEvent(string filePath)
    {
        lock (_lock)
        {
            try
            {
                if (File.Exists(filePath))
                    File.Delete(filePath);
            }
            catch (Exception ex)
            {
                System.Diagnostics.Debug.WriteLine($"[LocalStorage Error] Deleting {filePath}: {ex.Message}");
            }
        }
    }

    /// <summary>Get storage statistics.</summary>
    public static StorageStats GetStats()
    {
        lock (_lock)
        {
            if (!Directory.Exists(StorageDirectory))
                return new StorageStats { FileCount = 0, TotalSizeBytes = 0 };

            string[] files = Directory.GetFiles(StorageDirectory, "*.json");
            long totalSize = files.Sum(f => new FileInfo(f).Length);

            return new StorageStats
            {
                FileCount = files.Length,
                TotalSizeBytes = totalSize,
                StoragePath = StorageDirectory
            };
        }
    }
}

public class StoredTrackingEvent
{
    public string FilePath { get; set; } = "";
    public string Type { get; set; } = "";
    public string AgentId { get; set; } = "";
    public string AgentName { get; set; } = "";
    public JsonElement DataElement { get; set; }
    public DateTime TimestampUtc { get; set; }
}

public class StorageStats
{
    public int FileCount { get; set; }
    public long TotalSizeBytes { get; set; }
    public string? StoragePath { get; set; }
}
