public class BrowserNavigatedEventArgs : EventArgs
{
    public BrowserHistory BrowserHistory { get; set; } = new();

    /// <summary>True when the same visit is being refreshed (duration tick) or finalized.</summary>
    public bool IsUpdate { get; set; }

    /// <summary>True when the session ended (tab closed or navigated away) and totals were updated.</summary>
    public bool SessionEnded { get; set; }
}
