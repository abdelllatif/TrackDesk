namespace agent;

public sealed class AppForegroundSessionCompletedEventArgs : EventArgs
{
    public AppForegroundSession Session { get; set; } = new();
}
