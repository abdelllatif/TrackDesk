using System.Text.Json;
using Microsoft.AspNetCore.Builder;
using Microsoft.AspNetCore.Http;

namespace agent.Api;

/// <summary>Local Kestrel JSON API for Ajax / server push bridges.</summary>
public static class TrackDeskApiHost
{
    private static WebApplication? _app;
    private static int _listenPort;

    private static readonly JsonSerializerOptions Json = new()
    {
        PropertyNamingPolicy = JsonNamingPolicy.CamelCase,
        WriteIndented = false
    };

    public static void Start(int port, bool exposeOnLan)
    {
        if (_app != null) return;
        _listenPort = port;
        _ = Task.Run(() => RunHost(port, exposeOnLan));
    }

    private static void RunHost(int port, bool exposeOnLan)
    {
        try
        {
            WebApplicationBuilder builder = WebApplication.CreateBuilder();
            string url = exposeOnLan ? $"http://0.0.0.0:{port}" : $"http://127.0.0.1:{port}";
            builder.WebHost.UseUrls(url);

            builder.Services.AddCors();

            WebApplication app = builder.Build();
            app.UseCors(p => p.AllowAnyHeader().AllowAnyMethod().AllowAnyOrigin());

            app.MapGet("/api/v1", () => Results.Json(new
            {
                name = "TrackDesk Agent API",
                version = 1,
                endpoints = new[]
                {
                    new { method = "GET", path = "/api/v1/health", description = "Agent health + snapshot freshness (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/snapshot", description = "Full JSON mirror for one-shot sync to SQL (includes agentId, agentName, all data)" },
                    new { method = "GET", path = "/api/v1/live/foreground", description = "Current foreground line (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/live/windows", description = "Live windows (visible top-level) (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/live/browser-sessions", description = "Active browser sessions (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/history/apps", description = "Foreground seconds totals per process (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/history/app-foreground-sessions", description = "Foreground segments with window title + start/end (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/history/browser-visits", description = "Browser visit log (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/history/files", description = "Recent file activity (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/stats/browser-domains", description = "Per-domain time stats (includes agentId, agentName)" },
                    new { method = "GET", path = "/api/v1/stats/daily", description = "Daily statistics per domain (includes agentId, agentName, date)" }
                }
            }, Json));

            app.MapGet("/api/v1/health", () => Results.Json(ActivitySnapshotStore.Instance.GetHealth(_listenPort), Json));
            app.MapGet("/api/v1/snapshot", () => Results.Json(ActivitySnapshotStore.Instance.GetFullSnapshot(), Json));
            app.MapGet("/api/v1/live/foreground", () => Results.Json(ActivitySnapshotStore.Instance.GetForeground(), Json));
            app.MapGet("/api/v1/live/windows", () => Results.Json(ActivitySnapshotStore.Instance.GetLiveWindows(), Json));
            app.MapGet("/api/v1/history/apps", () => Results.Json(ActivitySnapshotStore.Instance.GetAppsHistory(), Json));
            app.MapGet("/api/v1/history/app-foreground-sessions", () => Results.Json(ActivitySnapshotStore.Instance.GetAppForegroundSessions(), Json));
            app.MapGet("/api/v1/live/browser-sessions", () => Results.Json(ActivitySnapshotStore.Instance.GetActiveBrowserSessions(), Json));
            app.MapGet("/api/v1/history/browser-visits", () => Results.Json(ActivitySnapshotStore.Instance.GetBrowserVisitLog(), Json));
            app.MapGet("/api/v1/stats/browser-domains", () => Results.Json(ActivitySnapshotStore.Instance.GetBrowserDomainStats(), Json));
            app.MapGet("/api/v1/history/files", () => Results.Json(ActivitySnapshotStore.Instance.GetRecentFiles(), Json));
            app.MapGet("/api/v1/stats/daily", () => Results.Json(ActivitySnapshotStore.Instance.GetDailyStats(), Json));

            _app = app;
            app.Run();
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"API Host Error: {ex.Message}");
            System.IO.File.AppendAllText("api_error.log", $"{DateTime.Now}: {ex.Message}\n{ex.StackTrace}\n");
        }
    }

    public static async Task StopAsync()
    {
        WebApplication? app = _app;
        if (app == null) return;

        await app.StopAsync();
        await app.DisposeAsync();
        _app = null;
    }
}
