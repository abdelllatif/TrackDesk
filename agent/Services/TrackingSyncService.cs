using System;
using System.Collections.Generic;
using System.Linq;
using System.Net.Http;
using System.Text;
using System.Text.Json;
using System.Threading;
using System.Threading.Tasks;
using agent.Services;

namespace agent.Services;

/// <summary>Synchronizes locally stored tracking events to the remote API when connection is available.</summary>
public static class TrackingSyncService
{
    private static readonly HttpClient _httpClient = new();
    private static Timer? _syncTimer;
    private static readonly object _lock = new();
    private static bool _isSyncing = false;
    private static string? _apiBaseUrl;
    private static string? _agentId;
    private static string? _agentName;
    private static string? _machineId;
    private static string? _sessionId;

    private static readonly JsonSerializerOptions JsonOptions = new()
    {
        PropertyNamingPolicy = JsonNamingPolicy.CamelCase,
        WriteIndented = false
    };

    public static void Initialize(string apiBaseUrl, string agentId, string agentName, string machineId, string sessionId)
    {
        lock (_lock)
        {
            _apiBaseUrl = apiBaseUrl?.TrimEnd('/');
            _agentId = agentId;
            _agentName = agentName;
            _machineId = machineId;
            _sessionId = sessionId;
        }

        // Sync every 30 seconds
        _syncTimer = new Timer(SyncUnsentEvents, null, TimeSpan.FromSeconds(30), TimeSpan.FromSeconds(30));
    }

    private static async void SyncUnsentEvents(object? state)
    {
        lock (_lock)
        {
            if (_isSyncing)
                return;
            _isSyncing = true;
        }

        try
        {
            var unsentEvents = LocalTrackingStorage.GetAllUnsentEvents();
            if (unsentEvents.Count == 0)
                return;

            System.Diagnostics.Debug.WriteLine($"[SyncService] Found {unsentEvents.Count} unsent events to sync");

            foreach (var evt in unsentEvents)
            {
                bool success = await SendEventToApi(evt);
                if (success)
                {
                    LocalTrackingStorage.DeleteEvent(evt.FilePath);
                    System.Diagnostics.Debug.WriteLine($"[SyncService] Successfully synced and deleted: {evt.FilePath}");
                }
                else
                {
                    System.Diagnostics.Debug.WriteLine($"[SyncService] Failed to sync: {evt.FilePath}");
                    // Stop syncing on first failure to avoid hammering the API
                    break;
                }
            }
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[SyncService Error] {ex.Message}");
        }
        finally
        {
            lock (_lock)
            {
                _isSyncing = false;
            }
        }
    }

    private static async Task<bool> SendEventToApi(StoredTrackingEvent evt)
    {
        try
        {
            if (string.IsNullOrEmpty(_apiBaseUrl))
                return false;

            string endpoint = evt.Type switch
            {
                "AppForegroundSession" => "/api/tracking/app-foreground-session",
                "BrowserNavigation" => "/api/tracking/browser-navigation",
                "FileActivity" => "/api/tracking/file-activity",
                "LiveAppsSnapshot" => "/api/tracking/live-apps-snapshot",
                "BrowserDomainStats" => "/api/tracking/browser-domain-stats",
                "DailyStats" => "/api/tracking/daily-stats",
                _ => "/api/tracking/generic-event"
            };

            string url = _apiBaseUrl + endpoint;

            var payload = new
            {
                agentId = _agentId, // Use the service-level IDs to ensure consistency
                agentName = _agentName,
                machineId = _machineId,
                sessionId = _sessionId,
                eventType = evt.Type,
                data = evt.DataElement,
                timestampUtc = evt.TimestampUtc
            };

            string json = JsonSerializer.Serialize(payload, JsonOptions);
            var content = new StringContent(json, Encoding.UTF8, "application/json");

            HttpResponseMessage response = await _httpClient.PostAsync(url, content);
            return response.IsSuccessStatusCode;
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"[SyncService] Send error: {ex.Message}");
            return false;
        }
    }

    /// <summary>Trigger an immediate sync attempt.</summary>
    public static void TriggerSync()
    {
        Task.Run(() => SyncUnsentEvents(null));
    }

    /// <summary>Stop the sync service.</summary>
    public static void Stop()
    {
        _syncTimer?.Dispose();
        _syncTimer = null;
    }

    /// <summary>Get sync statistics.</summary>
    public static SyncStats GetStats()
    {
        var storageStats = LocalTrackingStorage.GetStats();
        return new SyncStats
        {
            UnsentEventCount = storageStats.FileCount,
            TotalStorageBytes = storageStats.TotalSizeBytes,
            IsSyncing = _isSyncing,
            ApiBaseUrl = _apiBaseUrl
        };
    }
}

public class SyncStats
{
    public int UnsentEventCount { get; set; }
    public long TotalStorageBytes { get; set; }
    public bool IsSyncing { get; set; }
    public string? ApiBaseUrl { get; set; }
}
