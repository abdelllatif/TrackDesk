using System.IO;
using System.Net.Http;
using System.Net.Http.Json;
using System.Text.Json;

namespace agent.Services;

public class LoginResponse
{
    [System.Text.Json.Serialization.JsonPropertyName("agency")]
    public AgencyData? Agency { get; set; }
}

public class AgencyData
{
    [System.Text.Json.Serialization.JsonPropertyName("id")]
    public int Id { get; set; }
    
    [System.Text.Json.Serialization.JsonPropertyName("agent_id")]
    public string AgentId { get; set; } = "";
    
    [System.Text.Json.Serialization.JsonPropertyName("agent_name")]
    public string AgentName { get; set; } = "";
}

public static class AgencyAuthService
{
    /// <summary>POST JSON { "agent_name", "password" } to the agency login endpoint.</summary>
    public static async Task<(bool Ok, string? ErrorMessage, string? AgentId, string? AgentName)> TryLoginAsync(
        string loginUrl,
        string agentName,
        string password,
        CancellationToken cancellationToken = default)
    {
        if (string.IsNullOrWhiteSpace(loginUrl))
            return (false, "Login URL is not configured.", null, null);

        if (string.IsNullOrWhiteSpace(agentName) || string.IsNullOrWhiteSpace(password))
            return (false, "Agent name and password are required.", null, null);

        try
        {
            using var client = new HttpClient { Timeout = TimeSpan.FromSeconds(60) };
            client.DefaultRequestHeaders.Accept.Add(new System.Net.Http.Headers.MediaTypeWithQualityHeaderValue("application/json"));

            var body = new { agent_name = agentName.Trim(), password = password };
            var jsonBody = JsonSerializer.Serialize(body);

            string logPath = Path.Combine(AppDomain.CurrentDomain.BaseDirectory, "login_debug.log");
            File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Attempting login to: {loginUrl.Trim()}\n");
            File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Request body: {jsonBody}\n");

            System.Diagnostics.Debug.WriteLine($"Attempting login to: {loginUrl.Trim()}");
            System.Diagnostics.Debug.WriteLine($"Request body: {jsonBody}");

            var content = new StringContent(jsonBody, System.Text.Encoding.UTF8, "application/json");
            using HttpResponseMessage response =
                await client.PostAsync(loginUrl.Trim(), content, cancellationToken).ConfigureAwait(false);

            string raw = await response.Content.ReadAsStringAsync(cancellationToken).ConfigureAwait(false);

            File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Response status: {(int)response.StatusCode}\n");
            File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Response body: {raw}\n");

            System.Diagnostics.Debug.WriteLine($"Response status: {(int)response.StatusCode}");
            System.Diagnostics.Debug.WriteLine($"Response body: {raw}");

            if (!response.IsSuccessStatusCode)
            {
                string detail = !string.IsNullOrWhiteSpace(raw) && raw.Length < 400 ? raw.Trim() : "";
                string msg = string.IsNullOrEmpty(detail)
                    ? $"Login failed ({(int)response.StatusCode})."
                    : $"Login failed ({(int)response.StatusCode}): {detail}";
                return (false, msg, null, null);
            }

            // Parse response to verify login success and extract agent info
            try
            {
                var loginResponse = JsonSerializer.Deserialize<LoginResponse>(raw, new JsonSerializerOptions
                {
                    PropertyNameCaseInsensitive = true
                });

                System.Diagnostics.Debug.WriteLine($"Parsed response: Agency={loginResponse?.Agency != null}");
                File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Parsed agency: {(loginResponse?.Agency != null ? "Yes" : "No")}\n");

                if (loginResponse?.Agency != null && !string.IsNullOrWhiteSpace(loginResponse.Agency.AgentId))
                {
                    System.Diagnostics.Debug.WriteLine($"Login successful: AgentId={loginResponse.Agency.AgentId}");
                    File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Login successful: AgentId={loginResponse.Agency.AgentId}\n");
                    return (true, null, loginResponse.Agency.AgentId, loginResponse.Agency.AgentName);
                }

                // Try to parse as direct object (without agency wrapper)
                try
                {
                    var directAgency = JsonSerializer.Deserialize<AgencyData>(raw, new JsonSerializerOptions
                    {
                        PropertyNameCaseInsensitive = true
                    });

                    if (directAgency != null && !string.IsNullOrWhiteSpace(directAgency.AgentId))
                    {
                        System.Diagnostics.Debug.WriteLine("Parsed as direct Agency object");
                        File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Parsed as direct Agency object: {directAgency.AgentId}\n");
                        return (true, null, directAgency.AgentId, directAgency.AgentName);
                    }
                }
                catch (Exception ex)
                {
                    System.Diagnostics.Debug.WriteLine($"Failed to parse as direct Agency: {ex.Message}");
                    File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] Failed to parse as direct Agency: {ex.Message}\n");
                }

                return (false, $"Invalid response from server: missing agent information. Raw response: {raw}", null, null);
            }
            catch (JsonException ex)
            {
                System.Diagnostics.Debug.WriteLine($"JSON parsing error: {ex.Message}");
                File.AppendAllText(logPath, $"[{DateTime.Now:yyyy-MM-dd HH:mm:ss}] JSON parsing error: {ex.Message}\n");
                return (false, $"Invalid response format: {ex.Message}. Raw response: {raw}", null, null);
            }
        }
        catch (OperationCanceledException ex)
        {
            System.Diagnostics.Debug.WriteLine($"Operation cancelled: {ex.Message}");
            return (false, $"Login was cancelled: {ex.Message}", null, null);
        }
        catch (HttpRequestException ex)
        {
            System.Diagnostics.Debug.WriteLine($"HTTP request error: {ex.Message}");
            return (false, $"Cannot reach server: {ex.Message}", null, null);
        }
        catch (Exception ex)
        {
            System.Diagnostics.Debug.WriteLine($"Unexpected error: {ex.Message}");
            return (false, ex.Message, null, null);
        }
    }
}
