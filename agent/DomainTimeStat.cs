public class DomainTimeStat
{
    public string Domain { get; set; } = "";

    /// <summary>Foreground time on this domain during completed sessions in the current app run.</summary>
    public double TotalSecondsThisRun { get; set; }

    /// <summary>Persisted visit count for the domain today (new session landed on domain).</summary>
    public int VisitsToday { get; set; }

    /// <summary>Persisted seconds today (updated when a visit session ends).</summary>
    public double SecondsRecordedToday { get; set; }
}
