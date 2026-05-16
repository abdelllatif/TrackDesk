using System.IO;
using System.Text.RegularExpressions;
public class FileActivityEventArgs : EventArgs
{
    public FileActivity FileActivity { get; set; } = new();
}