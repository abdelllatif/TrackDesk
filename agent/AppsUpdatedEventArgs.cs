using System.Collections.Generic;

public class AppsUpdatedEventArgs : EventArgs
{
    /// <summary>Every visible top-level window (multiple rows per app when several windows are open).</summary>
    public List<AppInfo> LiveWindows { get; set; } = new();

    public Dictionary<string, AppInfo> AppsHistory { get; set; } = new();

    /// <summary>One row per browser process that has a main window — current URL/title when available.</summary>
    public List<BrowserHistory> ActiveBrowserSessions { get; set; } = new();

    /// <summary>Accumulated foreground time per domain across completed browser sessions this run.</summary>
    public Dictionary<string, double> BrowserDomainTotals { get; set; } = new();
}
