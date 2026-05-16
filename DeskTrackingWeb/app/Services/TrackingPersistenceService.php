<?php

namespace App\Services;

use App\Models\Agency;
use App\Models\ApplicationTracking;
use App\Models\BrowserTracking;
use App\Models\DailyUsageTracking;
use App\Models\FileTracking;
use App\Models\WindowTracking;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TrackingPersistenceService
{
    public function persistSnapshot(array $payload): array
    {
        $payload = $this->normalizePayload($payload);

        $agentId = $payload['agent_id'] ?? null;
        $agentName = $payload['agent_name'] ?? 'Unknown Agent';

        if (! $agentId) {
            throw new \InvalidArgumentException('Missing required agent_id');
        }

        $agency = $this->ensureAgency($agentId, $agentName, $payload['ip_address'] ?? null);
        $snapshotTime = $this->parseDate($payload['server_utc'] ?? $payload['serverUtc'] ?? null) ?? now();
        $trackingDate = $snapshotTime->toDateString();
        $now = now();

        // Update agency status
        $agency->last_seen_at = $now;
        if (isset($payload['ip_address'])) {
            $agency->ip_address = $payload['ip_address'];
        }
        $agency->save();

        $activeAppKeys = $this->persistLiveWindows($agentId, $payload, $trackingDate, $now);
        $activeBrowserKeys = $this->persistLiveBrowserSessions($agentId, $payload, $trackingDate, $now);
        $this->persistLiveForeground($agentId, $payload, $trackingDate, $now);
        $this->persistAppHistory($agentId, $payload, $trackingDate, $now);
        $this->persistAppForegroundSessions($agentId, $payload, $trackingDate);
        $this->persistBrowserVisitLog($agentId, $payload, $trackingDate, $now);
        $this->persistFileActivity($agentId, $payload, $trackingDate);
        $this->persistDailyStats($agentId, $payload, $trackingDate);

        $this->finalizeInactiveWindows($agentId, $activeAppKeys, $trackingDate, $now);
        $this->finalizeInactiveBrowsers($agentId, $activeBrowserKeys, $trackingDate, $now);
        $this->finalizeInactiveApplications($agentId, $activeAppKeys, $trackingDate, $now);

        return [
            'agent_id' => $agency->agent_id,
            'agent_name' => $agency->agent_name,
            'tracking_date' => $trackingDate,
            'saved_at' => $now->toIso8601String(),
        ];
    }

    protected function normalizePayload(array $payload): array
    {
        $normalized = [];

        foreach ($payload as $key => $value) {
            $snakeKey = Str::snake($key);

            if (is_array($value)) {
                $normalized[$snakeKey] = $this->normalizePayload($value);
            } else {
                $normalized[$snakeKey] = $value;
            }
        }

        return $normalized;
    }

    protected function ensureAgency(string $agentId, string $agentName, ?string $ipAddress = null): Agency
    {
        $agency = Agency::firstOrCreate(
            ['agent_id' => $agentId],
            [
                'agent_name' => $agentName, 
                'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(32)),
                'ip_address' => $ipAddress
            ]
        );

        if ($agency->agent_name !== $agentName) {
            $agency->agent_name = $agentName;
            $agency->save();
        }

        return $agency;
    }

    protected function parseDate($value): ?Carbon
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Exception $e) {
            return null;
        }
    }

    protected function persistLiveForeground(string $agentId, array $payload, string $trackingDate, Carbon $now): void
    {
        // Foreground state is captured through the live window and browser session data.
        // No dedicated persistence row exists in the current schema.
    }

    protected function persistLiveWindows(string $agentId, array $payload, string $trackingDate, Carbon $now): array
    {
        $activeKeys = [];

        $windows = $payload['live_windows'] ?? [];
        if (! is_array($windows)) {
            return $activeKeys;
        }

        foreach ($windows as $win) {
            $title = Arr::get($win, 'windowtitle', 'Unknown');
            $application = Arr::get($win, 'processname', 'Unknown');
            $url = Arr::get($win, 'currenttaborurlhint');
            $duration = (int) (Arr::get($win, 'seenseconds', 0));
            $activatedAt = $this->parseDate(Arr::get($win, 'windowfirstseenutc')) ?? $now;

            $window = WindowTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'window_title' => $title,
                    'application_name' => $application,
                    'tracking_date' => $trackingDate,
                ],
                [
                    'url' => $url,
                    'is_active' => true,
                    'status' => 'active',
                    'activated_at' => $activatedAt,
                    'last_seen_at' => $now,
                    'duration_seconds' => $duration,
                    'deactivated_at' => null,
                ]
            );

            $activeKeys[] = $this->windowKey($window);

            // Also update ApplicationTracking to mark this app as active
            ApplicationTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'application_name' => $application,
                    'tracking_date' => $trackingDate,
                ],
                [
                    'is_active' => true,
                    'status' => 'active',
                    'opened_at' => $activatedAt,
                    'last_seen_at' => $now,
                    'duration_seconds' => $duration,
                ]
            );
        }

        return $activeKeys;
    }

    protected function persistLiveBrowserSessions(string $agentId, array $payload, string $trackingDate, Carbon $now): array
    {
        $activeKeys = [];

        $sessions = $payload['active_browser_sessions'] ?? [];
        if (! is_array($sessions)) {
            return $activeKeys;
        }

        foreach ($sessions as $session) {
            $url = Arr::get($session, 'url', 'Unknown');
            $domain = Arr::get($session, 'domain', 'Unknown');
            $browser = Arr::get($session, 'browser', 'Unknown');
            $pageTitle = Arr::get($session, 'pagetitle');
            $duration = (int) (Arr::get($session, 'durationseconds', 0));
            $visitedAt = $this->parseDate(Arr::get($session, 'visitstartedutc')) ?? $now;

            $browserTracking = BrowserTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'url' => $url,
                    'domain' => $domain,
                    'tracking_date' => $trackingDate,
                ],
                [
                    'browser_name' => $browser,
                    'page_title' => $pageTitle,
                    'is_active' => true,
                    'status' => 'active',
                    'visited_at' => $visitedAt,
                    'last_seen_at' => $now,
                    'duration_seconds' => $duration,
                    'closed_at' => null,
                ]
            );

            $activeKeys[] = $this->browserKey($browserTracking);
        }

        return $activeKeys;
    }

    protected function persistAppHistory(string $agentId, array $payload, string $trackingDate, Carbon $now): void
    {
        $apps = $payload['apps_history'] ?? [];
        if (! is_array($apps)) {
            return;
        }

        foreach ($apps as $app) {
            $processName = Arr::get($app, 'processname', Arr::get($app, 'processName', 'Unknown'));
            $displayName = Arr::get($app, 'displayname', Arr::get($app, 'displayName', $processName));
            $foregroundSeconds = (int) (Arr::get($app, 'foregroundseconds', Arr::get($app, 'foregroundSeconds', 0)));
            $totalSeconds = (int) (Arr::get($app, 'totalseconds', Arr::get($app, 'totalSeconds', $foregroundSeconds)));

            ApplicationTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'application_name' => $processName,
                    'tracking_date' => $trackingDate,
                ],
                [
                    'is_active' => false,
                    'status' => 'completed',
                    'duration_seconds' => $totalSeconds,
                    'opened_at' => $now,
                    'closed_at' => $now,
                    'last_seen_at' => $now,
                ]
            );
        }
    }

    protected function persistAppForegroundSessions(string $agentId, array $payload, string $trackingDate): void
    {
        $sessions = $payload['app_foreground_sessions'] ?? [];
        if (! is_array($sessions)) {
            return;
        }

        foreach ($sessions as $session) {
            $processName = Arr::get($session, 'processname', Arr::get($session, 'processName', 'Unknown'));
            $displayName = Arr::get($session, 'displayname', Arr::get($session, 'displayName', $processName));
            $windowTitle = Arr::get($session, 'windowtitle', Arr::get($session, 'windowTitle', 'Unknown'));
            $startedAt = $this->parseDate(Arr::get($session, 'startedutc', Arr::get($session, 'startedUtc'))) ?? now();
            $endedAt = $this->parseDate(Arr::get($session, 'endedutc', Arr::get($session, 'endedUtc'))) ?? $startedAt;
            $duration = (int) (Arr::get($session, 'durationseconds', Arr::get($session, 'durationSeconds', $startedAt->diffInSeconds($endedAt))));

            ApplicationTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'application_name' => $processName,
                    'opened_at' => $startedAt,
                ],
                [
                    'executable_path' => $displayName,
                    'is_active' => false,
                    'status' => 'completed',
                    'window_title' => $windowTitle,
                    'opened_at' => $startedAt,
                    'closed_at' => $endedAt,
                    'last_seen_at' => $endedAt,
                    'duration_seconds' => $duration,
                    'tracking_date' => $startedAt->toDateString(),
                ]
            );
        }
    }

    protected function persistBrowserVisitLog(string $agentId, array $payload, string $trackingDate, Carbon $now): void
    {
        $visits = $payload['browser_visit_log'] ?? [];
        if (! is_array($visits)) {
            return;
        }

        foreach ($visits as $visit) {
            $url = Arr::get($visit, 'url', 'Unknown');
            $domain = Arr::get($visit, 'domain', 'Unknown');
            $browser = Arr::get($visit, 'browser', 'Unknown');
            $pageTitle = Arr::get($visit, 'pagetitle', Arr::get($visit, 'pageTitle'));
            $startedAt = $this->parseDate(Arr::get($visit, 'visitstartedutc', Arr::get($visit, 'visitStartedUtc'))) ?? $now;
            $endedAt = $this->parseDate(Arr::get($visit, 'visitendedutc', Arr::get($visit, 'visitEndedUtc')));
            $duration = (int) (Arr::get($visit, 'durationseconds', Arr::get($visit, 'durationSeconds', 0)));
            $isActive = $endedAt === null;
            $status = $isActive ? 'active' : 'completed';

            BrowserTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'url' => $url,
                    'domain' => $domain,
                    'visited_at' => $startedAt,
                ],
                [
                    'browser_name' => $browser,
                    'page_title' => $pageTitle,
                    'is_active' => $isActive,
                    'status' => $status,
                    'last_seen_at' => $endedAt ?? $now,
                    'closed_at' => $endedAt,
                    'duration_seconds' => $duration,
                    'tracking_date' => $trackingDate,
                ]
            );
        }
    }

    protected function persistFileActivity(string $agentId, array $payload, string $trackingDate): void
    {
        $files = $payload['recent_file_activity'] ?? [];
        if (! is_array($files)) {
            return;
        }

        foreach ($files as $file) {
            $path = Arr::get($file, 'filepath', Arr::get($file, 'filePath', 'Unknown'));
            if (! $path) {
                continue;
            }

            $action = strtolower(Arr::get($file, 'type', Arr::get($file, 'action', 'opened')));
            if (! in_array($action, ['opened', 'created', 'modified', 'deleted', 'downloaded'], true)) {
                $action = 'opened';
            }

            $actionTime = $this->parseDate(Arr::get($file, 'timeutc', Arr::get($file, 'actionTime', Arr::get($file, 'timeUtc')))) ?? now();
            $fileName = Arr::get($file, 'filename', Arr::get($file, 'fileName', pathinfo($path, PATHINFO_BASENAME)));
            $extension = Arr::get($file, 'extension', Arr::get($file, 'fileExtension', pathinfo($path, PATHINFO_EXTENSION)));
            $folder = Arr::get($file, 'folder', Arr::get($file, 'Folder'));
            $details = Arr::get($file, 'details');

            FileTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'file_path' => $path,
                    'action' => $action,
                    'action_time' => $actionTime,
                ],
                [
                    'file_name' => $fileName,
                    'file_extension' => $extension ? '.' . ltrim($extension, '.') : null,
                    'application_used' => Arr::get($file, 'applicationUsed', Arr::get($file, 'application_used')),
                    'tracking_date' => $trackingDate,
                ]
            );
        }
    }

    protected function persistDailyStats(string $agentId, array $payload, string $trackingDate): void
    {
        $daily = $payload['stats'] ?? $payload['daily_stats'] ?? [];
        if (! is_array($daily) || empty($daily)) {
            return;
        }

        foreach ($daily as $record) {
            $date = $this->parseDate(Arr::get($record, 'date'))?->toDateString() ?? $trackingDate;
            DailyUsageTracking::updateOrCreate(
                [
                    'agent_id' => $agentId,
                    'tracking_date' => $date,
                ],
                [
                    'total_usage_seconds' => (float) (Arr::get($record, 'seconds') ?? 0),
                    'browser_usage' => [],
                    'application_usage' => [],
                    'domain_stats' => [],
                ]
            );
        }
    }

    protected function finalizeInactiveWindows(string $agentId, array $activeKeys, string $trackingDate, Carbon $now): void
    {
        $inactiveWindows = WindowTracking::where('agent_id', $agentId)
            ->where('tracking_date', $trackingDate)
            ->where('status', 'active')
            ->where('is_active', true)
            ->get();

        foreach ($inactiveWindows as $window) {
            if (in_array($this->windowKey($window), $activeKeys, true)) {
                continue;
            }

            $window->status = 'completed';
            $window->is_active = false;
            $window->duration_seconds = max(0, $now->diffInSeconds($window->activated_at ?? $now));
            $window->deactivated_at = $window->deactivated_at ?? $now;
            $window->last_seen_at = $now;
            $window->save();
        }
    }

    protected function finalizeInactiveBrowsers(string $agentId, array $activeKeys, string $trackingDate, Carbon $now): void
    {
        $inactiveBrowsers = BrowserTracking::where('agent_id', $agentId)
            ->where('tracking_date', $trackingDate)
            ->where('status', 'active')
            ->where('is_active', true)
            ->get();

        foreach ($inactiveBrowsers as $browser) {
            if (in_array($this->browserKey($browser), $activeKeys, true)) {
                continue;
            }

            $browser->status = 'completed';
            $browser->is_active = false;
            $browser->duration_seconds = max(0, $now->diffInSeconds($browser->visited_at ?? $now));
            $browser->closed_at = $browser->closed_at ?? $now;
            $browser->last_seen_at = $now;
            $browser->save();
        }
    }

    protected function finalizeInactiveApplications(string $agentId, array $activeWindowKeys, string $trackingDate, Carbon $now): void
    {
        $activeAppNames = [];
        foreach ($activeWindowKeys as $key) {
            // Keys are MD5, so we can't easily reverse them. 
            // But we can just use the application_name directly if we pass it.
        }
        
        // Actually, it's easier to just fetch all active apps and check if they still have an active window
        $activeApps = ApplicationTracking::where('agent_id', $agentId)
            ->where('tracking_date', $trackingDate)
            ->where('is_active', true)
            ->get();

        foreach ($activeApps as $app) {
            $hasActiveWindow = WindowTracking::where('agent_id', $agentId)
                ->where('application_name', $app->application_name)
                ->where('is_active', true)
                ->exists();

            if (!$hasActiveWindow) {
                $app->is_active = false;
                $app->status = 'completed';
                $app->closed_at = $now;
                $app->save();
            }
        }
    }

    protected function windowKey(WindowTracking $window): string
    {
        return md5(sprintf('%s|%s|%s|%s', $window->agent_id, $window->window_title, $window->application_name, $window->url));
    }

    protected function browserKey(BrowserTracking $browser): string
    {
        return md5(sprintf('%s|%s|%s|%s', $browser->agent_id, $browser->url, $browser->domain, $browser->browser_name));
    }
}
