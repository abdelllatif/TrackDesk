using System.Collections.Generic;
using System.IO;
using System.Linq;
using System.Text.Json;

/// <summary>Persists per-domain visit counts and time for each calendar day.</summary>
public static class BrowserDailyStatsStore
{
    private static readonly object Gate = new();
    private static readonly JsonSerializerOptions JsonOpts = new() { WriteIndented = true };

    private static string FilePath =>
        Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "browser-daily-stats.json");

    private static string TodayKey => DateTime.Today.ToString("yyyy-MM-dd");

    private static Dictionary<string, Dictionary<string, DomainDay>> LoadAll()
    {
        try
        {
            if (!File.Exists(FilePath)) return new Dictionary<string, Dictionary<string, DomainDay>>();
            string json = File.ReadAllText(FilePath);
            var root = JsonSerializer.Deserialize<StatsRoot>(json);
            return root?.Days ?? new Dictionary<string, Dictionary<string, DomainDay>>();
        }
        catch
        {
            return new Dictionary<string, Dictionary<string, DomainDay>>();
        }
    }

    private static void SaveAll(Dictionary<string, Dictionary<string, DomainDay>> days)
    {
        // Trim very old days (keep last 120)
        var ordered = days.OrderByDescending(kv => kv.Key).Take(120).ToDictionary(kv => kv.Key, kv => kv.Value);
        var root = new StatsRoot { Days = ordered };
        string json = JsonSerializer.Serialize(root, JsonOpts);
        string tmp = FilePath + ".tmp";
        File.WriteAllText(tmp, json);
        if (File.Exists(FilePath))
            File.Delete(FilePath);
        File.Move(tmp, FilePath);
    }

    public static void RecordVisit(string domain)
    {
        if (string.IsNullOrWhiteSpace(domain)) return;
        domain = domain.Trim();
        lock (Gate)
        {
            Dictionary<string, Dictionary<string, DomainDay>> days = LoadAll();
            if (!days.TryGetValue(TodayKey, out Dictionary<string, DomainDay>? byDom))
            {
                byDom = new Dictionary<string, DomainDay>(StringComparer.OrdinalIgnoreCase);
                days[TodayKey] = byDom;
            }

            if (!byDom.TryGetValue(domain, out DomainDay? row))
            {
                row = new DomainDay();
                byDom[domain] = row;
            }

            row.Visits++;
            SaveAll(days);
        }
    }

    public static void RecordSeconds(string domain, double seconds)
    {
        if (string.IsNullOrWhiteSpace(domain) || seconds <= 0) return;
        domain = domain.Trim();
        lock (Gate)
        {
            Dictionary<string, Dictionary<string, DomainDay>> days = LoadAll();
            if (!days.TryGetValue(TodayKey, out Dictionary<string, DomainDay>? byDom))
            {
                byDom = new Dictionary<string, DomainDay>(StringComparer.OrdinalIgnoreCase);
                days[TodayKey] = byDom;
            }

            if (!byDom.TryGetValue(domain, out DomainDay? row))
            {
                row = new DomainDay();
                byDom[domain] = row;
            }

            row.Seconds += seconds;
            SaveAll(days);
        }
    }

    /// <summary>Domains with any stats today (visits or seconds).</summary>
    public static Dictionary<string, DomainDay> GetToday()
    {
        lock (Gate)
        {
            Dictionary<string, Dictionary<string, DomainDay>> days = LoadAll();
            if (days.TryGetValue(TodayKey, out Dictionary<string, DomainDay>? byDom))
                return new Dictionary<string, DomainDay>(byDom, StringComparer.OrdinalIgnoreCase);
            return new Dictionary<string, DomainDay>(StringComparer.OrdinalIgnoreCase);
        }
    }

    private class StatsRoot
    {
        public Dictionary<string, Dictionary<string, DomainDay>> Days { get; set; } = new();
    }

    public class DomainDay
    {
        public int Visits { get; set; }
        public double Seconds { get; set; }
    }
}
