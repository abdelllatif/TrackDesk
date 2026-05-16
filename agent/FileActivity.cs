public class FileActivity
{
    public DateTime Time { get; set; } = DateTime.Now;
    public string Type { get; set; } = "";
    public string FilePath { get; set; } = "";
    public string FileName { get; set; } = "";
    public string Extension { get; set; } = "";
    public string Folder { get; set; } = "";
    public string Details { get; set; } = "";

    public override string ToString()
    {
        return $"[{Time:HH:mm:ss}] {Type}: {FileName}";
    }
}
