using System.Diagnostics;

namespace agent.Services;

/// <summary>Watchdog that monitors the main process and restarts it if killed.</summary>
public static class ProcessWatchdog
{
    private static System.Threading.Timer? _watchdogTimer;
    private static readonly object _lock = new();
    private static int _mainProcessId;
    private static string? _executablePath;

    public static void Start(int mainProcessId)
    {
        lock (_lock)
        {
            _mainProcessId = mainProcessId;
            _executablePath = Process.GetCurrentProcess().MainModule?.FileName;

            // Check every 5 seconds if the process is still running
            _watchdogTimer = new System.Threading.Timer(CheckProcess, null, 
                TimeSpan.FromSeconds(5), TimeSpan.FromSeconds(5));
        }
    }

    private static void CheckProcess(object? state)
    {
        lock (_lock)
        {
            try
            {
                // Check if main process is still running
                using Process? mainProcess = Process.GetProcessById(_mainProcessId);
                
                // If we get here, process is still running
                if (mainProcess.HasExited)
                {
                    RestartProcess();
                }
            }
            catch (ArgumentException)
            {
                // Process doesn't exist - restart it
                RestartProcess();
            }
            catch (Exception)
            {
                // Ignore other errors
            }
        }
    }

    private static void RestartProcess()
    {
        lock (_lock)
        {
            try
            {
                if (string.IsNullOrEmpty(_executablePath) || !System.IO.File.Exists(_executablePath))
                    return;

                // Start new instance
                ProcessStartInfo startInfo = new ProcessStartInfo
                {
                    FileName = _executablePath,
                    UseShellExecute = true,
                    WindowStyle = ProcessWindowStyle.Normal
                };

                Process.Start(startInfo);
            }
            catch
            {
                // Ignore restart failures
            }
        }
    }

    public static void Stop()
    {
        lock (_lock)
        {
            _watchdogTimer?.Dispose();
            _watchdogTimer = null;
        }
    }
}
