using System.ComponentModel;

public class BrowserHistory : INotifyPropertyChanged
{
    public event PropertyChangedEventHandler? PropertyChanged;

    public void RefreshDurationBinding() =>
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(DurationSeconds)));

    public void NotifyVisitBoundsChanged()
    {
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(VisitTime)));
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(EndTime)));
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(DurationSeconds)));
    }

    /// <summary>Updates URL/domain/title while the same session is active (fingerprint unchanged).</summary>
    public void UpdateLiveMetadata(string url, string domain, string pageTitle)
    {
        Url = url;
        Domain = domain;
        PageTitle = pageTitle;
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(Url)));
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(Domain)));
        PropertyChanged?.Invoke(this, new PropertyChangedEventArgs(nameof(PageTitle)));
    }

    public int ProcessId { get; set; }
    public long MainWindowHandle { get; set; }

    public string Browser { get; set; } = "";
    public string Domain { get; set; } = "";
    public string PageTitle { get; set; } = "";
    public DateTime VisitTime { get; set; } = DateTime.Now;
    public DateTime? EndTime { get; set; }

    public string Url { get; set; } = "";

    public double DurationSeconds
    {
        get
        {
            var end = EndTime ?? DateTime.Now;
            return (end - VisitTime).TotalSeconds;
        }
    }

    public override string ToString()
    {
        return $"[{VisitTime:HH:mm:ss}] {Browser} | {Domain} | {DurationSeconds:F1}s";
    }
}
