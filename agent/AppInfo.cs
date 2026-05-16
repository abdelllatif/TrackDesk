using System.ComponentModel;

public class AppInfo : INotifyPropertyChanged
{
    public event PropertyChangedEventHandler? PropertyChanged;

    public long WindowHandle { get; set; }
    public int ProcessId { get; set; }
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public string WindowTitle { get; set; } = "";
    public DateTime StartTime { get; set; } = DateTime.Now;
    public DateTime? EndTime { get; set; }
    public string CurrentTab { get; set; } = "";

    /// <summary>Committed foreground seconds (updated when focus leaves this process).</summary>
    public double ActiveDurationSeconds { get; set; }

    /// <summary>Current foreground segment for this process (set each tracker tick).</summary>
    public double ProvisionalForegroundSeconds { get; private set; }

    /// <summary>What the UI should show: committed + in-progress foreground for the active app.</summary>
    public double DisplayedForegroundSeconds => ActiveDurationSeconds + ProvisionalForegroundSeconds;

    /// <summary>How long this window has been seen in the live list (session).</summary>
    public double DurationSeconds => Math.Max(0, (DateTime.Now - StartTime).TotalSeconds);

    /// <summary>
    /// Live windows: committed + provisional + time since <see cref="StartTime"/> (window visible).
    /// History rows (no window handle): foreground-only total, avoids double-counting segment vs <see cref="StartTime"/>.
    /// </summary>
    public double TotalDurationSeconds
    {
        get
        {
            if (WindowHandle != 0)
            {
                TimeSpan sessionDuration = (EndTime ?? DateTime.Now) - StartTime;
                return ActiveDurationSeconds + ProvisionalForegroundSeconds + sessionDuration.TotalSeconds;
            }

            return ActiveDurationSeconds + ProvisionalForegroundSeconds;
        }
    }

    /// <summary>Call from the tracker each tick so bindings stay live without full grid refresh.</summary>
    public void ApplyLiveTick(double provisionalForegroundForThisProcess)
    {
        ProvisionalForegroundSeconds = provisionalForegroundForThisProcess;
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(ProvisionalForegroundSeconds)));
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(DisplayedForegroundSeconds)));
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(DurationSeconds)));
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(TotalDurationSeconds)));
    }

    public override string ToString()
    {
        string formattedStart = StartTime.ToString("HH:mm:ss");
        double duration = TotalDurationSeconds;

        string tab = string.IsNullOrEmpty(CurrentTab) ? "" : $" | Tab: {CurrentTab}";
        return $"{DisplayName} | Total: {duration:F1}s{tab}";
    }
}
