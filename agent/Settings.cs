using System.IO;
using System.Text.Json;
using System.Text.Json.Serialization;

public class Settings
{
    [JsonPropertyName("agentName")]
    public string AgentName { get; set; } = "Unknown";

    [JsonPropertyName("agentId")]
    public string AgentId { get; set; } = "";

    [JsonPropertyName("machineId")]
    public string MachineId { get; set; } = Environment.MachineName;

    [JsonPropertyName("sessionId")]
    public string SessionId { get; set; } = Guid.NewGuid().ToString();

    [JsonPropertyName("trackingIntervalMs")]
    public int TrackingIntervalMs { get; set; } = 400;

    [JsonPropertyName("apiEnabled")]
    public bool ApiEnabled { get; set; } = true;

    [JsonPropertyName("apiListenPort")]
    public int ApiListenPort { get; set; } = 17820;

    [JsonPropertyName("apiExposeOnLan")]
    public bool ApiExposeOnLan { get; set; } = false;

    /// <summary>Agency backend login URL (POST JSON agent_name + password).</summary>
    [JsonPropertyName("agencyLoginUrl")]
    public string AgencyLoginUrl { get; set; } = "http://127.0.0.1:8000/agency/login";

    /// <summary>When true, registers this app in HKCU …\Run at successful login.</summary>
    [JsonPropertyName("runAtWindowsLogin")]
    public bool RunAtWindowsLogin { get; set; } = true;

    private static readonly string ConfigPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "config.json");

    private static readonly JsonSerializerOptions JsonRead = new()
    {
        PropertyNameCaseInsensitive = true,
        ReadCommentHandling = JsonCommentHandling.Skip,
        AllowTrailingCommas = true
    };

    private static readonly JsonSerializerOptions JsonWrite = new()
    {
        WriteIndented = true
    };

    public static Settings Load()
    {
        try
        {
            if (File.Exists(ConfigPath))
            {
                string json = File.ReadAllText(ConfigPath);
                var settings = JsonSerializer.Deserialize<Settings>(json, JsonRead);
                return settings ?? new Settings();
            }
        }
        catch
        {
            // If file doesn't exist or is invalid, return defaults
        }

        return new Settings();
    }

    public void Save()
    {
        try
        {
            string json = JsonSerializer.Serialize(this, JsonWrite);
            File.WriteAllText(ConfigPath, json);
        }
        catch
        {
            // ignore
        }
    }
}
