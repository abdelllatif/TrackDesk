public class ActivityChangedEventArgs : EventArgs
{
    public string Message { get; set; } = "";
    public bool IsHistory { get; set; } = true;
}
