using System;
using System.Collections.Generic;
using System.Collections.ObjectModel;
using System.Diagnostics;
using System.Linq;
using System.Windows;
using System.Windows.Controls;
using System.Windows.Data;
using System.Windows.Threading;
using agent.Api;
using agent.Services;

namespace agent;

public partial class MainWindow : Window
{
    private ActivityTracker? tracker;
    private readonly Settings _settings;

    private readonly ObservableCollection<AppInfo> liveApps = new();
    private readonly ObservableCollection<BrowserHistory> liveBrowserTabs = new();
    private readonly ObservableCollection<AppInfo> appsTotals = new();
    private readonly ObservableCollection<AppForegroundSession> appForegroundSessions = new();
    private readonly ObservableCollection<BrowserHistory> browserHistoryFull = new();
    private readonly ObservableCollection<DomainTimeStat> browserDomainStats = new();
    private readonly ObservableCollection<FileActivity> fileActivities = new();

    public MainWindow()
    {
        InitializeComponent();

        LiveAppsDataGrid.ItemsSource = liveApps;
        LiveBrowserDataGrid.ItemsSource = liveBrowserTabs;
        AppsTotalsDataGrid.ItemsSource = appsTotals;
        AppForegroundSessionsDataGrid.ItemsSource = appForegroundSessions;
        BrowserHistoryDataGrid.ItemsSource = browserHistoryFull;
        BrowserDomainTotalsDataGrid.ItemsSource = browserDomainStats;
        FileActivityDataGrid.ItemsSource = fileActivities;

        SetupColumns();

        _settings = Settings.Load();
        WindowsStartupHelper.SetRunAtLogon(_settings.RunAtWindowsLogin);

        string agent = string.IsNullOrWhiteSpace(_settings.AgentName) ? "Agent" : _settings.AgentName;
        string agentId = _settings.AgentId ?? "";
        AgentNameTitle.Text = agent;
        Title = $"TrackDesk — {agent}";

        ActivitySnapshotStore.Instance.Configure(agentId, agent);

        tracker = new ActivityTracker();
        tracker.ActivityChanged += (_, e) =>
        {
            ActivitySnapshotStore.Instance.SetForeground(e.Message);
            Dispatcher.BeginInvoke(() => CurrentActivityTextBlock.Text = e.Message, DispatcherPriority.Send);
        };
        tracker.AppsUpdated += (_, e) => ActivitySnapshotStore.Instance.SyncFromAppsUpdated(e);
        tracker.AppsUpdated += Tracker_AppsUpdated;
        tracker.AppForegroundSessionCompleted += Tracker_AppForegroundSessionCompleted;
        tracker.BrowserNavigated += (_, e) => ActivitySnapshotStore.Instance.RecordBrowserNavigated(e);
        tracker.BrowserNavigated += Tracker_BrowserNavigated;
        tracker.FileActivityDetected += (_, e) => ActivitySnapshotStore.Instance.PushFile(e.FileActivity);
        tracker.FileActivityDetected += Tracker_FileActivityDetected;

        tracker.Start();

        System.Diagnostics.Debug.WriteLine($"API Enabled: {_settings.ApiEnabled}, Port: {_settings.ApiListenPort}");
        System.Diagnostics.Debug.WriteLine($"BaseDirectory: {AppDomain.CurrentDomain.BaseDirectory}");
        if (_settings.ApiEnabled)
            TrackDeskApiHost.Start(_settings.ApiListenPort, _settings.ApiExposeOnLan);
        else
            TrackDeskApiHost.Start(17820, false);

        // Start process watchdog to restart app if killed
        int currentProcessId = Process.GetCurrentProcess().Id;
        ProcessWatchdog.Start(currentProcessId);

        // Initialize sync service for offline data
        string apiBaseUrl = string.IsNullOrWhiteSpace(_settings.AgencyLoginUrl)
            ? "http://127.0.0.1:8000"
            : _settings.AgencyLoginUrl.Trim();
        TrackingSyncService.Initialize(apiBaseUrl, _settings.AgentId ?? "", _settings.AgentName ?? "Agent", _settings.MachineId, _settings.SessionId);

        // Hide window to run in background
        Hide();
        WindowState = WindowState.Minimized;
        ShowInTaskbar = false;

        Closing += (_, e) =>
        {
            e.Cancel = true; // Prevent window from closing under any circumstances
        };
    }

    private void SetupColumns()
    {
        LiveAppsDataGrid.Columns.Clear();
        LiveAppsDataGrid.Columns.Add(new DataGridTextColumn { Header = "App", Binding = new Binding("DisplayName"), Width = new DataGridLength(160) });
        LiveAppsDataGrid.Columns.Add(new DataGridTextColumn { Header = "PID", Binding = new Binding("ProcessId"), Width = 70 });
        LiveAppsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Window title", Binding = new Binding("WindowTitle"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        LiveAppsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Browser / URL hint", Binding = new Binding("CurrentTab"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        LiveAppsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Seen (s)", Binding = new Binding("DurationSeconds") { StringFormat = "F0" }, Width = 90 });

        AppsTotalsDataGrid.Columns.Clear();
        AppsTotalsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Application", Binding = new Binding("DisplayName"), Width = new DataGridLength(200) });
        AppsTotalsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Foreground (s)", Binding = new Binding("DisplayedForegroundSeconds") { StringFormat = "F1" }, Width = 140 });

        AppForegroundSessionsDataGrid.Columns.Clear();
        AppForegroundSessionsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Application", Binding = new Binding("DisplayName"), Width = new DataGridLength(160) });
        AppForegroundSessionsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Window title", Binding = new Binding("WindowTitle"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        AppForegroundSessionsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Start", Binding = new Binding("StartUtc") { StringFormat = "yyyy-MM-dd HH:mm:ss" }, Width = 160 });
        AppForegroundSessionsDataGrid.Columns.Add(new DataGridTextColumn { Header = "End", Binding = new Binding("EndUtc") { StringFormat = "yyyy-MM-dd HH:mm:ss" }, Width = 160 });
        AppForegroundSessionsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Duration (s)", Binding = new Binding("DurationSeconds") { StringFormat = "F1" }, Width = 100 });

        LiveBrowserDataGrid.Columns.Clear();
        LiveBrowserDataGrid.Columns.Add(new DataGridTextColumn { Header = "Browser", Binding = new Binding("Browser"), Width = 130 });
        LiveBrowserDataGrid.Columns.Add(new DataGridTextColumn { Header = "PID", Binding = new Binding("ProcessId"), Width = 60 });
        LiveBrowserDataGrid.Columns.Add(new DataGridTextColumn { Header = "Domain / label", Binding = new Binding("Domain"), Width = new DataGridLength(180) });
        LiveBrowserDataGrid.Columns.Add(new DataGridTextColumn { Header = "Page title", Binding = new Binding("PageTitle"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        LiveBrowserDataGrid.Columns.Add(new DataGridTextColumn { Header = "URL", Binding = new Binding("Url"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        LiveBrowserDataGrid.Columns.Add(new DataGridTextColumn { Header = "Seconds", Binding = new Binding("DurationSeconds") { StringFormat = "F1" }, Width = 80 });

        BrowserHistoryDataGrid.Columns.Clear();
        BrowserHistoryDataGrid.Columns.Add(new DataGridTextColumn { Header = "Browser", Binding = new Binding("Browser"), Width = 120 });
        BrowserHistoryDataGrid.Columns.Add(new DataGridTextColumn { Header = "Domain / label", Binding = new Binding("Domain"), Width = 160 });
        BrowserHistoryDataGrid.Columns.Add(new DataGridTextColumn { Header = "Title", Binding = new Binding("PageTitle"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        BrowserHistoryDataGrid.Columns.Add(new DataGridTextColumn { Header = "URL", Binding = new Binding("Url"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        BrowserHistoryDataGrid.Columns.Add(new DataGridTextColumn { Header = "Start", Binding = new Binding("VisitTime") { StringFormat = "yyyy-MM-dd HH:mm:ss" }, Width = 160 });
        BrowserHistoryDataGrid.Columns.Add(new DataGridTextColumn { Header = "End", Binding = new Binding("EndTime") { StringFormat = "yyyy-MM-dd HH:mm:ss", TargetNullValue = "— (active)" }, Width = 160 });
        BrowserHistoryDataGrid.Columns.Add(new DataGridTextColumn { Header = "Duration (s)", Binding = new Binding("DurationSeconds") { StringFormat = "F1" }, Width = 100 });

        BrowserDomainTotalsDataGrid.Columns.Clear();
        BrowserDomainTotalsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Domain / label", Binding = new Binding("Domain"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        BrowserDomainTotalsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Visits today", Binding = new Binding("VisitsToday"), Width = 100 });
        BrowserDomainTotalsDataGrid.Columns.Add(new DataGridTextColumn { Header = "Time today (saved, s)", Binding = new Binding("SecondsRecordedToday") { StringFormat = "F1" }, Width = 150 });
        BrowserDomainTotalsDataGrid.Columns.Add(new DataGridTextColumn { Header = "This run (s)", Binding = new Binding("TotalSecondsThisRun") { StringFormat = "F1" }, Width = 110 });

        FileActivityDataGrid.Columns.Clear();
        FileActivityDataGrid.Columns.Add(new DataGridTextColumn { Header = "Time", Binding = new Binding("Time") { StringFormat = "HH:mm:ss" }, Width = 90 });
        FileActivityDataGrid.Columns.Add(new DataGridTextColumn { Header = "Type", Binding = new Binding("Type"), Width = 180 });
        FileActivityDataGrid.Columns.Add(new DataGridTextColumn { Header = "Folder", Binding = new Binding("Folder"), Width = 100 });
        FileActivityDataGrid.Columns.Add(new DataGridTextColumn { Header = "File", Binding = new Binding("FileName"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
        FileActivityDataGrid.Columns.Add(new DataGridTextColumn { Header = "Ext", Binding = new Binding("Extension"), Width = 72 });
        FileActivityDataGrid.Columns.Add(new DataGridTextColumn { Header = "Path / details", Binding = new Binding("FilePath"), Width = new DataGridLength(1, DataGridLengthUnitType.Star) });
    }

    private void Tracker_AppsUpdated(object? sender, AppsUpdatedEventArgs e)
    {
        _ = Dispatcher.BeginInvoke(() => ApplyAppsUpdatedSnapshot(e), DispatcherPriority.Send);
    }

    private void ApplyAppsUpdatedSnapshot(AppsUpdatedEventArgs e)
    {
        liveApps.Clear();
        foreach (AppInfo app in e.LiveWindows)
            liveApps.Add(app);

        appsTotals.Clear();
        foreach (AppInfo row in e.AppsHistory.Values.OrderByDescending(a => a.DisplayedForegroundSeconds))
            appsTotals.Add(row);

        SyncLiveBrowserTabs(e.ActiveBrowserSessions);

        browserDomainStats.Clear();
        Dictionary<string, BrowserDailyStatsStore.DomainDay> today = BrowserDailyStatsStore.GetToday();
        IEnumerable<string> allDomains = e.BrowserDomainTotals.Keys
            .Union(today.Keys, StringComparer.OrdinalIgnoreCase);
        foreach (string domain in allDomains.OrderByDescending(d =>
                     e.BrowserDomainTotals.GetValueOrDefault(d, 0) +
                     (today.TryGetValue(d, out BrowserDailyStatsStore.DomainDay? z) ? z.Seconds : 0)))
        {
            today.TryGetValue(domain, out BrowserDailyStatsStore.DomainDay? day);
            browserDomainStats.Add(new DomainTimeStat
            {
                Domain = domain,
                TotalSecondsThisRun = e.BrowserDomainTotals.GetValueOrDefault(domain, 0),
                VisitsToday = day?.Visits ?? 0,
                SecondsRecordedToday = day?.Seconds ?? 0
            });
        }

        LiveAppsDataGrid.Items.Refresh();
        LiveBrowserDataGrid.Items.Refresh();
        AppsTotalsDataGrid.Items.Refresh();
        BrowserDomainTotalsDataGrid.Items.Refresh();
    }

    /// <summary>Keep the same BrowserHistory instances when possible so duration bindings refresh without list flicker.</summary>
    private void SyncLiveBrowserTabs(List<BrowserHistory> incoming)
    {
        if (incoming.Count == liveBrowserTabs.Count)
        {
            bool sameRefs = true;
            foreach (BrowserHistory n in incoming)
            {
                if (!liveBrowserTabs.Any(x => ReferenceEquals(x, n)))
                {
                    sameRefs = false;
                    break;
                }
            }

            if (sameRefs)
            {
                liveBrowserTabs.Clear();
                foreach (BrowserHistory n in incoming)
                    liveBrowserTabs.Add(n);

                LiveBrowserDataGrid.Items.Refresh();
                return;
            }
        }

        liveBrowserTabs.Clear();
        foreach (BrowserHistory b in incoming)
            liveBrowserTabs.Add(b);
    }

    private void Tracker_AppForegroundSessionCompleted(object? sender, AppForegroundSessionCompletedEventArgs e)
    {
        ActivitySnapshotStore.Instance.RecordAppForegroundSession(e.Session);
        _ = Dispatcher.BeginInvoke(() =>
        {
            appForegroundSessions.Insert(0, e.Session);
            if (appForegroundSessions.Count > 500)
                appForegroundSessions.RemoveAt(appForegroundSessions.Count - 1);
        }, DispatcherPriority.Send);
    }

    private void Tracker_BrowserNavigated(object? sender, BrowserNavigatedEventArgs e)
    {
        _ = Dispatcher.BeginInvoke(() =>
        {
            if (e.SessionEnded)
            {
                BrowserHistoryDataGrid.Items.Refresh();
                return;
            }

            if (!e.IsUpdate)
            {
                browserHistoryFull.Insert(0, e.BrowserHistory);
                if (browserHistoryFull.Count > 400)
                    browserHistoryFull.RemoveAt(browserHistoryFull.Count - 1);
            }
        }, DispatcherPriority.Send);
    }

    private void Tracker_FileActivityDetected(object? sender, FileActivityEventArgs e)
    {
        _ = Dispatcher.BeginInvoke(() =>
        {
            fileActivities.Insert(0, e.FileActivity);
            if (fileActivities.Count > 250)
                fileActivities.RemoveAt(fileActivities.Count - 1);
        }, DispatcherPriority.Background);
    }
}
