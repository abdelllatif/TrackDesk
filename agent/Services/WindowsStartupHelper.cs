using System.Diagnostics;
using System.IO;
using Microsoft.Win32;

namespace agent.Services;

/// <summary>Registers the current executable in HKCU Run so Windows starts the agent at user logon.</summary>
public static class WindowsStartupHelper
{
    private const string RegistryValueName = "TrackDesk.Agent";

    private static string ResolveExecutablePath()
    {
        try
        {
            string? main = Process.GetCurrentProcess().MainModule?.FileName;
            if (!string.IsNullOrEmpty(main) && File.Exists(main))
                return main;
        }
        catch
        {
            // ignore
        }

        string dir = AppDomain.CurrentDomain.BaseDirectory;
        string guess = Path.Combine(dir, "TrackDesk.Agent.exe");
        if (File.Exists(guess))
            return guess;

        return Environment.ProcessPath ?? guess;
    }

    public static void SetRunAtLogon(bool enable)
    {
        try
        {
            using RegistryKey? run = Registry.CurrentUser.OpenSubKey(
                @"Software\Microsoft\Windows\CurrentVersion\Run", writable: true);
            if (run == null)
                return;

            if (!enable)
            {
                run.DeleteValue(RegistryValueName, throwOnMissingValue: false);
                return;
            }

            string exe = ResolveExecutablePath();
            if (string.IsNullOrEmpty(exe) || !File.Exists(exe))
                return;

            string quoted = exe.Contains(' ', StringComparison.Ordinal) ? $"\"{exe}\"" : exe;
            run.SetValue(RegistryValueName, quoted);
        }
        catch
        {
            // ignore — no admin required for HKCU; failures are non-fatal
        }
    }
}
