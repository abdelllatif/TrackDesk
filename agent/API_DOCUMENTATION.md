# TrackDesk Agent API Documentation

## Overview
The TrackDesk Agent provides a local REST API for real-time activity tracking data. All endpoints include `agentId` and `agentName` for multi-agent environments (e.g., 59 agents in a center).

**Base URL:** `http://localhost:17820/api/v1` (configurable port)

**Authentication:** None (local API only)

---

## API Endpoints

### 1. GET /api/v1/health
**Description:** Agent health check and snapshot freshness status.

**Response DTO:**
```csharp
public class HealthDto
{
    public string Status { get; set; } = "ok";
    public string AgentId { get; set; } = "";
    public string AgentName { get; set; } = "";
    public DateTimeOffset ServerUtc { get; set; }
    public DateTimeOffset SnapshotLastUpdatedUtc { get; set; }
    public int ApiPort { get; set; }
}
```

**Example Response:**
```json
{
  "status": "ok",
  "agentId": "agent-123",
  "agentName": "Agent 1",
  "serverUtc": "2026-05-15T10:30:00Z",
  "snapshotLastUpdatedUtc": "2026-05-15T10:29:55Z",
  "apiPort": 17820
}
```

---

### 2. GET /api/v1/snapshot
**Description:** Full JSON mirror of all tracking data for one-shot sync to SQL/database. Includes all historical data, live state, and agent information.

**Response DTO:**
```csharp
public class FullSnapshotDto
{
    public string AgentId { get; set; } = "";
    public string AgentName { get; set; } = "";
    public string ForegroundMessage { get; set; } = "";
    public DateTimeOffset ServerUtc { get; set; }
    public LiveForegroundDto Foreground { get; set; } = new();
    public List<LiveWindowDto> LiveWindows { get; set; } = new();
    public List<AppHistoryDto> AppsHistory { get; set; } = new();
    public List<AppForegroundSessionDto> AppForegroundSessions { get; set; } = new();
    public List<BrowserSessionDto> ActiveBrowserSessions { get; set; } = new();
    public List<BrowserVisitDto> BrowserVisitLog { get; set; } = new();
    public List<BrowserDomainStatDto> BrowserDomainStats { get; set; } = new();
    public List<FileActivityDto> RecentFileActivity { get; set; } = new();
}
```

**Example Response:**
```json
{
  "agentId": "agent-123",
  "agentName": "Agent 1",
  "foregroundMessage": "Google Chrome  |  TrackDesk Dashboard",
  "serverUtc": "2026-05-15T10:30:00Z",
  "foreground": { "message": "Google Chrome  |  TrackDesk Dashboard" },
  "liveWindows": [...],
  "appsHistory": [...],
  "appForegroundSessions": [...],
  "activeBrowserSessions": [...],
  "browserVisitLog": [...],
  "browserDomainStats": [...],
  "recentFileActivity": [...]
}
```

---

### 3. GET /api/v1/live/foreground
**Description:** Current foreground application line.

**Response DTO:**
```csharp
public class LiveForegroundDto
{
    public string Message { get; set; } = "";
}
```

**Example Response:**
```json
{
  "message": "Google Chrome  |  TrackDesk Dashboard"
}
```

---

### 4. GET /api/v1/live/windows
**Description:** Live windows (visible top-level windows). One row per visible window.

**Response DTO:**
```csharp
public class LiveWindowDto
{
    public long WindowHandle { get; set; }
    public int ProcessId { get; set; }
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public string WindowTitle { get; set; } = "";
    public DateTimeOffset WindowFirstSeenUtc { get; set; }
    public string CurrentTabOrUrlHint { get; set; } = "";
    public double SeenSeconds { get; set; }
}
```

**Example Response:**
```json
[
  {
    "windowHandle": 12345678,
    "processId": 4567,
    "processName": "chrome",
    "displayName": "Google Chrome",
    "windowTitle": "TrackDesk Dashboard",
    "windowFirstSeenUtc": "2026-05-15T10:00:00Z",
    "currentTabOrUrlHint": "trackdesk.com",
    "seenSeconds": 1800.5
  }
]
```

---

### 5. GET /api/v1/live/browser-sessions
**Description:** Active browser sessions (one per browser OS process with a window).

**Response DTO:**
```csharp
public class BrowserSessionDto
{
    public int ProcessId { get; set; }
    public long MainWindowHandle { get; set; }
    public string Browser { get; set; } = "";
    public string Domain { get; set; } = "";
    public string PageTitle { get; set; } = "";
    public string Url { get; set; } = "";
    public DateTimeOffset VisitStartedUtc { get; set; }
    public DateTimeOffset? VisitEndedUtc { get; set; }
    public double DurationSeconds { get; set; }
}
```

**Example Response:**
```json
[
  {
    "processId": 4567,
    "mainWindowHandle": 12345678,
    "browser": "Google Chrome",
    "domain": "trackdesk.com",
    "pageTitle": "TrackDesk Dashboard",
    "url": "https://trackdesk.com/dashboard",
    "visitStartedUtc": "2026-05-15T10:00:00Z",
    "visitEndedUtc": null,
    "durationSeconds": 1800.5
  }
]
```

---

### 6. GET /api/v1/history/apps
**Description:** Foreground seconds totals per application (historical data).

**Response DTO:**
```csharp
public class AppHistoryDto
{
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public double ForegroundSeconds { get; set; }
    public double TotalSeconds { get; set; }
}
```

**Example Response:**
```json
[
  {
    "processName": "chrome",
    "displayName": "Google Chrome",
    "foregroundSeconds": 3600.0,
    "totalSeconds": 7200.0
  }
]
```

---

### 7. GET /api/v1/history/app-foreground-sessions
**Description:** Foreground focus segments with window title, start time, and end time.

**Response DTO:**
```csharp
public class AppForegroundSessionDto
{
    public string ProcessName { get; set; } = "";
    public string DisplayName { get; set; } = "";
    public string WindowTitle { get; set; } = "";
    public DateTimeOffset StartedUtc { get; set; }
    public DateTimeOffset EndedUtc { get; set; }
    public double DurationSeconds { get; set; }
}
```

**Example Response:**
```json
[
  {
    "processName": "chrome",
    "displayName": "Google Chrome",
    "windowTitle": "TrackDesk Dashboard",
    "startedUtc": "2026-05-15T10:00:00Z",
    "endedUtc": "2026-05-15T10:30:00Z",
    "durationSeconds": 1800.0
  }
]
```

---

### 8. GET /api/v1/history/browser-visits
**Description:** Browser visit log (completed + active sessions).

**Response DTO:**
```csharp
public class BrowserVisitDto
{
    public int ProcessId { get; set; }
    public string Browser { get; set; } = "";
    public string Domain { get; set; } = "";
    public string PageTitle { get; set; } = "";
    public string Url { get; set; } = "";
    public DateTimeOffset VisitStartedUtc { get; set; }
    public DateTimeOffset? VisitEndedUtc { get; set; }
    public double DurationSeconds { get; set; }
}
```

**Example Response:**
```json
[
  {
    "processId": 4567,
    "browser": "Google Chrome",
    "domain": "trackdesk.com",
    "pageTitle": "TrackDesk Dashboard",
    "url": "https://trackdesk.com/dashboard",
    "visitStartedUtc": "2026-05-15T10:00:00Z",
    "visitEndedUtc": "2026-05-15T10:30:00Z",
    "durationSeconds": 1800.0
  }
]
```

---

### 9. GET /api/v1/history/files
**Description:** Recent file activity (created, modified, deleted, renamed files).

**Response DTO:**
```csharp
public class FileActivityDto
{
    public DateTimeOffset TimeUtc { get; set; }
    public string Type { get; set; } = "";
    public string Folder { get; set; } = "";
    public string FileName { get; set; } = "";
    public string Extension { get; set; } = "";
    public string FilePath { get; set; } = "";
    public string Details { get; set; } = "";
}
```

**Example Response:**
```json
[
  {
    "timeUtc": "2026-05-15T10:15:00Z",
    "type": "Modified",
    "folder": "Documents",
    "fileName": "report.pdf",
    "extension": ".pdf",
    "filePath": "C:\\Users\\Agent\\Documents\\report.pdf",
    "details": ""
  }
]
```

---

### 10. GET /api/v1/stats/browser-domains
**Description:** Per-domain time statistics (this run + today's recorded data).

**Response DTO:**
```csharp
public class BrowserDomainStatDto
{
    public string Domain { get; set; } = "";
    public double SecondsThisRun { get; set; }
    public int VisitsToday { get; set; }
    public double SecondsRecordedToday { get; set; }
}
```

**Example Response:**
```json
[
  {
    "domain": "trackdesk.com",
    "secondsThisRun": 3600.0,
    "visitsToday": 15,
    "secondsRecordedToday": 7200.0
  }
]
```

---

### 11. GET /api/v1/stats/daily
**Description:** Daily statistics per domain with date information.

**Response DTO:**
```csharp
{
  "agentId": "string",
  "agentName": "string",
  "date": "yyyy-MM-dd",
  "stats": [
    {
      "domain": "string",
      "visits": 0,
      "seconds": 0.0,
      "date": "yyyy-MM-dd"
    }
  ]
}
```

**Example Response:**
```json
{
  "agentId": "agent-123",
  "agentName": "Agent 1",
  "date": "2026-05-15",
  "stats": [
    {
      "domain": "trackdesk.com",
      "visits": 15,
      "seconds": 7200.0,
      "date": "2026-05-15"
    }
  ]
}
```

---

## Data Flow for Multi-Agent Environment

### Agent Identification
- Each agent has a unique `agentId` (UUID)
- Each agent has a human-readable `agentName` (e.g., "Agent 1", "Agent 2")
- All API responses include both `agentId` and `agentName`
- This allows the backend to organize data by agent (59 agents in your center)

### Recommended Backend Integration
1. **Polling:** Poll `/api/v1/snapshot` every 30-60 seconds from each agent
2. **Agent Discovery:** Maintain a registry of agent IPs/ports
3. **Data Organization:** Store data with `agentId` and `agentName` as foreign keys
4. **Daily Aggregation:** Use `/api/v1/stats/daily` for daily reports per agent

### Example Backend Schema
```sql
CREATE TABLE agents (
    agent_id VARCHAR(255) PRIMARY KEY,
    agent_name VARCHAR(255) NOT NULL,
    last_seen_utc TIMESTAMP,
    ip_address VARCHAR(45),
    api_port INT
);

CREATE TABLE app_sessions (
    id BIGINT PRIMARY KEY,
    agent_id VARCHAR(255) REFERENCES agents(agent_id),
    process_name VARCHAR(255),
    display_name VARCHAR(255),
    window_title TEXT,
    started_utc TIMESTAMP,
    ended_utc TIMESTAMP,
    duration_seconds DOUBLE
);

CREATE TABLE browser_visits (
    id BIGINT PRIMARY KEY,
    agent_id VARCHAR(255) REFERENCES agents(agent_id),
    browser VARCHAR(255),
    domain VARCHAR(255),
    page_title TEXT,
    url TEXT,
    visit_started_utc TIMESTAMP,
    visit_ended_utc TIMESTAMP,
    duration_seconds DOUBLE
);
```

---

## Offline Data Storage & Synchronization

### Local Storage Location
```
%LocalAppData%\TrackDesk\TrackingData\
```

### Stored Event Types
- `AppForegroundSession` - App focus sessions
- `BrowserNavigation` - Browser URL changes
- `FileActivity` - File create/modify/delete/rename
- `LiveAppsSnapshot` - Live windows state
- `BrowserDomainStats` - Domain time statistics
- `DailyStats` - Daily aggregated statistics

### Synchronization
- Events are saved locally immediately when detected
- Background sync service attempts to send data every 30 seconds
- Successfully synced events are deleted from local storage
- Data persists across crashes, shutdowns, and network outages

---

## Notes
- All timestamps are in UTC
- All extensions are lowercase (e.g., ".pdf", not ".PDF")
- .lnk files are ignored to prevent extension detection issues
- File activity excludes temporary files and system directories
- Browser tracking supports: Chrome, Edge, Firefox, Brave, Opera, Vivaldi, Chromium
