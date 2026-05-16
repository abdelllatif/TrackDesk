using System.ComponentModel;
using System.Windows;
using System.Windows.Input;
using System.Windows.Threading;
using agent.Services;

namespace agent;

public partial class AgentSetupWindow : Window
{
    public string? AgentName { get; private set; }
    public bool IsConfirmed { get; private set; }

    private readonly Settings _settings;
    private bool _loginSucceeded;

    public AgentSetupWindow()
    {
        InitializeComponent();
        _settings = Settings.Load();

        RunAtStartupCheckBox.IsChecked = _settings.RunAtWindowsLogin;
        Loaded += (_, _) =>
        {
            Topmost = true;
            Activate();
            AgentNameTextBox.Focus();
        };
    }

    private void Window_MouseLeftButtonDown(object sender, MouseButtonEventArgs e)
    {
        if (e.ChangedButton == MouseButton.Left)
            try { DragMove(); } catch { /* ignore */ }
    }

    private void Window_Deactivated(object? sender, EventArgs e)
    {
        if (_loginSucceeded)
            return;

        Dispatcher.BeginInvoke(new Action(() =>
        {
            if (_loginSucceeded)
                return;
            Topmost = true;
            Activate();
            FocusManager.SetFocusedElement(this, AgentNameTextBox);
        }), DispatcherPriority.ApplicationIdle);
    }

    private void Window_Closing(object sender, CancelEventArgs e)
    {
        // Prevent closing under any circumstances unless login succeeded
        if (!_loginSucceeded)
        {
            e.Cancel = true;
            Dispatcher.BeginInvoke(new Action(() =>
            {
                Topmost = true;
                Activate();
                FocusManager.SetFocusedElement(this, AgentNameTextBox);
            }), DispatcherPriority.ApplicationIdle);
        }
    }


    private void DialogResultSafeClose(bool confirmed)
    {
        IsConfirmed = confirmed;
        try
        {
            DialogResult = confirmed;
        }
        catch
        {
            // non-modal edge case
        }

        Close();
    }

    private async void LoginButton_Click(object sender, RoutedEventArgs e)
    {
        string name = AgentNameTextBox.Text.Trim();
        if (string.IsNullOrWhiteSpace(name))
        {
            ShowError("Entrez le nom de l'agent.");
            return;
        }

        string password = PasswordBox.Password ?? "";
        if (string.IsNullOrWhiteSpace(password))
        {
            ShowError("Entrez le mot de passe.");
            return;
        }

        ErrorTextBlock.Visibility = Visibility.Collapsed;
        SetBusy(true);

        string url = string.IsNullOrWhiteSpace(_settings.AgencyLoginUrl)
            ? "http://127.0.0.1:8000/agency/login"
            : _settings.AgencyLoginUrl.Trim();

        (bool ok, string? err, string? agentId, string? agentName) = await AgencyAuthService.TryLoginAsync(url, name, password);

        SetBusy(false);

        if (!ok)
        {
            ShowError(err ?? "Échec de la connexion.");
            return;
        }

        // Store agent credentials from API response
        _settings.AgentId = agentId ?? "";
        _settings.AgentName = agentName ?? name;
        // Always enable startup - app must run at login
        _settings.RunAtWindowsLogin = true;
        _settings.Save();

        WindowsStartupHelper.SetRunAtLogon(true);

        _loginSucceeded = true;
        Topmost = false;
        IsConfirmed = true;
        try { DialogResult = true; } catch { /* ignore */ }
        Close();
    }

    private void ShowError(string message)
    {
        ErrorTextBlock.Text = message;
        ErrorTextBlock.Visibility = Visibility.Visible;
    }

    private void SetBusy(bool busy)
    {
        LoginButton.IsEnabled = !busy;
        AgentNameTextBox.IsEnabled = !busy;
        PasswordBox.IsEnabled = !busy;
        RunAtStartupCheckBox.IsEnabled = !busy;
        BusyTextBlock.Visibility = busy ? Visibility.Visible : Visibility.Collapsed;
    }
}
