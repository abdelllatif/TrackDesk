using System.Windows;

namespace agent;

public partial class App : Application
{
    protected override void OnStartup(StartupEventArgs e)
    {
        base.OnStartup(e);

        ShutdownMode = ShutdownMode.OnExplicitShutdown;

        // Always require login - no way to skip it
        var setupWindow = new AgentSetupWindow();
        bool? result = setupWindow.ShowDialog();

        if (setupWindow.IsConfirmed)
        {
            var mainWindow = new MainWindow();
            Current.MainWindow = mainWindow;
            // Keep OnExplicitShutdown to prevent app from closing when window closes
            mainWindow.Show();
        }
        else
        {
            // If login fails or is cancelled, shutdown the app
            Shutdown();
        }
    }
}