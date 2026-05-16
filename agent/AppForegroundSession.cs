namespace agent;

/// <summary>One foreground focus segment (until focus moves to another window title or process).</summary>
public sealed class AppForegroundSession
{
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public string WindowTitle { get; set; } = "";
    public DateTime StartUtc { get; set; }
    public DateTime EndUtc { get; set; }

    public double DurationSeconds => Math.Max(0, (EndUtc - StartUtc).TotalSeconds);
}
