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
        $machineId = $payload['machine_id'] ?? null;
        $sessionId = $payload['session_id'] ?? null;

        if (! $agentId) {
            throw new \InvalidArgumentException('Missing required agent_id');
        }

        $agency = $this->ensureAgency($agentId, $agentName, $payload['ip_address'] ?? null, $machineId);
        $snapshotTime = $this->parseDate($payload['server_utc'] ?? $payload['serverUtc'] ?? null) ?? now();
        $trackingDate = $snapshotTime->toDateString();
        $now = now();

        // Update agency status
        $agency->last_seen_at = $now;
        if (isset($payload['ip_address'])) {
            $agency->ip_address = $payload['ip_address'];
        }
        if ($machineId) {
            $agency->machine_id = $machineId;
        }
        $agency->save();

        $context = [
            'agent_id' => $agentId,
            'machine_id' => $machineId,
            'session_id' => $sessionId,
            'tracking_date' => $trackingDate,
            'now' => $now
        ];

        $activeAppKeys = $this->persistLiveWindows($context, $payload);
        $activeBrowserKeys = $this->persistLiveBrowserSessions($context, $payload);
        $this->persistLiveForeground($context, $payload);
        $this->persistAppHistory($context, $payload);
        $this->persistAppForegroundSessions($context, $payload);
        $this->persistBrowserVisitLog($context, $payload);
        $this->persistFileActivity($context, $payload);
        $this->persistDailyStats($context, $payload);

        $this->finalizeInactiveWindows($agentId, $machineId, $activeAppKeys, $trackingDate, $now);
        $this->finalizeInactiveBrowsers($agentId, $machineId, $activeBrowserKeys, $trackingDate, $now);
        $this->finalizeInactiveApplications($agentId, $machineId, $activeAppKeys, $trackingDate, $now);

        return [
            'agent_id' => $agency->agent_id,
            'agent_name' => $agency->agent_name,
            'machine_id' => $agency->machine_id,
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

    protected function ensureAgency(string $agentId, string $agentName, ?string $ipAddress = null, ?string $machineId = null): Agency
    {
        // Try to find by machine_id first if provided
        $agency = null;
        if ($machineId) {
            $agency = Agency::where('machine_id', $machineId)->first();
        }

        // Fallback to agent_id if machine_id not found or not provided
        if (! $agency) {
            $agency = Agency::where('agent_id', $agentId)->first();
        }

        if (! $agency) {
            $agency = Agency::create([
                'agent_id' => $agentId,
                'agent_name' => $agentName,
                'machine_id' => $machineId,
                'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(32)),
                'ip_address' => $ipAddress
            ]);
        } else {
            // Update existing record
            $agency->agent_name = $agentName;
            $agency->agent_id = $agentId; // Keep it updated
            if ($machineId) {
                $agency->machine_id = $machineId;
            }
            if ($ipAddress) {
                $agency->ip_address = $ipAddress;
            }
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

    public function persistEvent(array $payload): array
    {
        $payload = $this->normalizePayload($payload);
        
        $agentId = $payload['agent_id'] ?? null;
        $agentName = $payload['agent_name'] ?? 'Unknown Agent';
        $machineId = $payload['machine_id'] ?? null;
        $sessionId = $payload['session_id'] ?? null;
        $eventType = $payload['event_type'] ?? 'Generic';
        $data = $payload['data'] ?? [];

        if (! $agentId) {
            throw new \InvalidArgumentException('Missing required agent_id');
        }

        $agency = $this->ensureAgency($agentId, $agentName, $payload['ip_address'] ?? null, $machineId);
        $now = now();

        // Update agency status
        $agency->last_seen_at = $now;
        if (isset($payload['ip_address'])) {
            $agency->ip_address = $payload['ip_address'];
        }
        if ($machineId) {
            $agency->machine_id = $machineId;
        }
        $agency->save();

        $context = [
            'agent_id' => $agentId,
            'machine_id' => $machineId,
            'session_id' => $sessionId,
            'tracking_date' => $now->toDateString(),
            'now' => $now
        ];

        switch ($eventType) {
            case 'AppForegroundSession':
                $this->persistAppForegroundSessions($context, ['app_foreground_sessions' => [$data]]);
                break;
            case 'BrowserNavigation':
                $this->persistBrowserVisitLog($context, ['browser_visit_log' => [$data]]);
                break;
            case 'FileActivity':
                $this->persistFileActivity($context, ['file_activity' => [$data]]);
                break;
            case 'LiveAppsSnapshot':
                $this->persistLiveWindows($context, ['live_windows' => $data]);
                break;
            case 'BrowserDomainStats':
                // Handled as part of daily stats or separate stats table if needed
                break;
            case 'DailyStats':
                $this->persistDailyStats($context, ['daily_stats' => $data]);
                break;
        }

        return [
            'agent_id' => $agency->agent_id,
            'event_type' => $eventType,
            'processed_at' => $now->toIso8601String(),
        ];
    }

    protected function persistLiveWindows(array $context, array $payload): array
    {
        $activeKeys = [];
        $windows = $payload['live_windows'] ?? [];
        if (! is_array($windows)) {
            return $activeKeys;
        }

        foreach ($windows as $win) {
            $title = Arr::get($win, 'window_title', Arr::get($win, 'windowtitle', 'Unknown'));
            $application = Arr::get($win, 'process_name', Arr::get($win, 'processname', 'Unknown'));
            $displayName = Arr::get($win, 'display_name', Arr::get($win, 'displayname', $application));
            $url = Arr::get($win, 'current_tab', Arr::get($win, 'currenttab'));
            $duration = (float) (Arr::get($win, 'seen_seconds', Arr::get($win, 'seenseconds', 0)));
            $activatedAt = $this->parseDate(Arr::get($win, 'window_first_seen_utc', Arr::get($win, 'windowfirstseenutc'))) ?? $context['now'];

            $window = WindowTracking::updateOrCreate(
                [
                    'agent_id' => $context['agent_id'],
                    'machine_id' => $context['machine_id'],
                    'window_title' => $title,
                    'application_name' => $displayName,
                    'tracking_date' => $context['tracking_date'],
                ],
                [
                    'session_id' => $context['session_id'],
                    'url' => $url,
                    'is_active' => true,
                    'status' => 'active',
                    'activated_at' => $activatedAt,
                    'last_seen_at' => $context['now'],
                    'duration_seconds' => $duration,
                    'deactivated_at' => null,
                ]
            );

            $activeKeys[] = $this->windowKey($window);

            // Also update ApplicationTracking to mark this app as active
            ApplicationTracking::updateOrCreate(
                [
                    'agent_id' => $context['agent_id'],
                    'application_name' => $displayName,
                    'tracking_date' => $context['tracking_date'],
                ],
                [
                    'machine_id' => $context['machine_id'],
                    'session_id' => $context['session_id'],
                    'is_active' => true,
                    'status' => 'active',
                    'opened_at' => $activatedAt,
                    'last_seen_at' => $context['now'],
                    'duration_seconds' => $duration,
                ]
            );
        }

        return $activeKeys;
    }

    protected function persistLiveBrowserSessions(array $context, array $payload): array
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
            $pageTitle = Arr::get($session, 'page_title', Arr::get($session, 'pagetitle'));
            $duration = (float) (Arr::get($session, 'duration_seconds', Arr::get($session, 'durationseconds', 0)));
            $visitedAt = $this->parseDate(Arr::get($session, 'visit_started_utc', Arr::get($session, 'visitstartedutc'))) ?? $context['now'];

            $browserTracking = BrowserTracking::updateOrCreate(
                [
                    'agent_id' => $context['agent_id'],
                    'machine_id' => $context['machine_id'],
                    'url' => $url,
                    'domain' => $domain,
                    'tracking_date' => $context['tracking_date'],
                ],
                [
                    'session_id' => $context['session_id'],
                    'browser_name' => $browser,
                    'page_title' => $pageTitle,
                    'is_active' => true,
                    'status' => 'active',
                    'visited_at' => $visitedAt,
                    'last_seen_at' => $context['now'],
                    'duration_seconds' => $duration,
                    'closed_at' => null,
                ]
            );

            $activeKeys[] = $this->browserKey($browserTracking);
        }

        return $activeKeys;
    }

    protected function persistAppHistory(array $context, array $payload): void
    {
        $apps = $payload['apps_history'] ?? [];
        if (! is_array($apps)) {
            return;
        }

        foreach ($apps as $app) {
            $processName = Arr::get($app, 'process_name', Arr::get($app, 'processname', 'Unknown'));
            $displayName = Arr::get($app, 'display_name', Arr::get($app, 'displayname', $processName));
            $foregroundSeconds = (float) (Arr::get($app, 'foreground_seconds', Arr::get($app, 'foregroundseconds', 0)));
            $totalSeconds = (float) (Arr::get($app, 'total_seconds', Arr::get($app, 'totalseconds', $foregroundSeconds)));

            ApplicationTracking::updateOrCreate(
                [
                    'agent_id' => $context['agent_id'],
                    'machine_id' => $context['machine_id'],
                    'application_name' => $displayName,
                    'tracking_date' => $context['tracking_date'],
                ],
                [
                    'session_id' => $context['session_id'],
                    'is_active' => false,
                    'status' => 'completed',
                    'duration_seconds' => $totalSeconds,
                    'opened_at' => $context['now'],
                    'closed_at' => $context['now'],
                    'last_seen_at' => $context['now'],
                ]
            );
        }
    }

    protected function persistAppForegroundSessions(array $context, array $payload): void
    {
        $sessions = $payload['app_foreground_sessions'] ?? [];
        if (! is_array($sessions)) {
            return;
        }

        foreach ($sessions as $session) {
            $processName = Arr::get($session, 'process_name', Arr::get($session, 'processname', 'Unknown'));
            $displayName = Arr::get($session, 'display_name', Arr::get($session, 'displayname', $processName));
            $title = Arr::get($session, 'window_title', Arr::get($session, 'windowtitle', 'Unknown'));
            $start = $this->parseDate(Arr::get($session, 'start_utc', Arr::get($session, 'startutc'))) ?? $context['now'];
            $end = $this->parseDate(Arr::get($session, 'end_utc', Arr::get($session, 'endutc'))) ?? $context['now'];
            $duration = (float) (Arr::get($session, 'duration_seconds', Arr::get($session, 'durationseconds', 0)));

            if ($duration <= 0) {
                $duration = $end->diffInSeconds($start);
            }

            WindowTracking::create([
                'agent_id' => $context['agent_id'],
                'machine_id' => $context['machine_id'],
                'session_id' => $context['session_id'],
                'application_name' => $displayName,
                'window_title' => $title,
                'activated_at' => $start,
                'deactivated_at' => $end,
                'last_seen_at' => $end,
                'duration_seconds' => $duration,
                'is_active' => false,
                'status' => 'completed',
                'tracking_date' => $start->toDateString(),
            ]);

            $this->logActivity($context, [
                'type' => 'app',
                'app_name' => $displayName,
                'window_title' => $title,
                'started_at' => $start,
                'ended_at' => $end,
                'duration_seconds' => $duration,
            ]);
        }
    }

    protected function persistBrowserVisitLog(array $context, array $payload): void
    {
        $visits = $payload['browser_visit_log'] ?? [];
        if (! is_array($visits)) {
            return;
        }

        foreach ($visits as $visit) {
            $url = Arr::get($visit, 'url', 'Unknown');
            $domain = Arr::get($visit, 'domain', 'Unknown');
            $browser = Arr::get($visit, 'browser', 'Unknown');
            $pageTitle = Arr::get($visit, 'page_title', Arr::get($visit, 'pagetitle'));
            $visitTime = $this->parseDate(Arr::get($visit, 'visit_time', Arr::get($visit, 'visittime'))) ?? $context['now'];
            $endTime = $this->parseDate(Arr::get($visit, 'end_time', Arr::get($visit, 'endtime')));
            $duration = (float) (Arr::get($visit, 'duration_seconds', Arr::get($visit, 'durationseconds', 0)));

            BrowserTracking::create([
                'agent_id' => $context['agent_id'],
                'machine_id' => $context['machine_id'],
                'session_id' => $context['session_id'],
                'url' => $url,
                'domain' => $domain,
                'browser_name' => $browser,
                'page_title' => $pageTitle,
                'is_active' => false,
                'status' => 'completed',
                'visited_at' => $visitTime,
                'closed_at' => $endTime,
                'last_seen_at' => $endTime ?? $visitTime,
                'duration_seconds' => $duration,
                'tracking_date' => $visitTime->toDateString(),
            ]);

            $this->logActivity($context, [
                'type' => 'browser',
                'website' => $domain,
                'window_title' => $pageTitle,
                'started_at' => $visitTime,
                'ended_at' => $endTime,
                'duration_seconds' => $duration,
            ]);
        }
    }

    protected function persistFileActivity(array $context, array $payload): void
    {
        $files = $payload['file_activity'] ?? [];
        if (! is_array($files)) {
            return;
        }

        foreach ($files as $file) {
            $path = Arr::get($file, 'file_path', Arr::get($file, 'filepath', 'Unknown'));
            $name = Arr::get($file, 'file_name', Arr::get($file, 'filename', 'Unknown'));
            $type = Arr::get($file, 'type', 'Activity');
            $time = $this->parseDate(Arr::get($file, 'time')) ?? $context['now'];

            FileTracking::create([
                'agent_id' => $context['agent_id'],
                'machine_id' => $context['machine_id'],
                'session_id' => $context['session_id'],
                'file_path' => $path,
                'file_name' => $name,
                'extension' => Arr::get($file, 'extension'),
                'folder' => Arr::get($file, 'folder'),
                'activity_type' => $type,
                'occurred_at' => $time,
                'tracking_date' => $time->toDateString(),
            ]);

            $this->logActivity($context, [
                'type' => 'file',
                'file_name' => $name,
                'file_path' => $path,
                'window_title' => $type,
                'started_at' => $time,
                'ended_at' => $time,
            ]);
        }
    }

    protected function persistDailyStats(array $context, array $payload): void
    {
        $stats = Arr::get($payload, 'daily_stats');
        if (! $stats) {
            return;
        }

        $trackingDate = Arr::get($payload, 'tracking_date', Arr::get($stats, 'tracking_date', $context['tracking_date']));

        DailyUsageTracking::updateOrCreate(
            [
                'agent_id' => $context['agent_id'],
                'tracking_date' => $trackingDate,
            ],
            [
                'machine_id' => $context['machine_id'],
                'session_id' => $context['session_id'],
                'total_usage_seconds' => (float) (Arr::get($stats, 'total_usage_seconds', Arr::get($stats, 'totalUsageSeconds', 0))),
                'application_usage' => Arr::get($stats, 'application_usage', Arr::get($stats, 'applicationUsage', [])),
                'browser_usage' => Arr::get($stats, 'browser_usage', Arr::get($stats, 'browserUsage', [])),
                'domain_stats' => Arr::get($stats, 'domain_stats', Arr::get($stats, 'domainStats', [])),
                'files_opened' => (int) (Arr::get($stats, 'files_opened', Arr::get($stats, 'filesOpened', 0))),
                'files_created' => (int) (Arr::get($stats, 'files_created', Arr::get($stats, 'filesCreated', 0))),
                'files_modified' => (int) (Arr::get($stats, 'files_modified', Arr::get($stats, 'filesModified', 0))),
                'files_deleted' => (int) (Arr::get($stats, 'files_deleted', Arr::get($stats, 'filesDeleted', 0))),
                'files_downloaded' => (int) (Arr::get($stats, 'files_downloaded', Arr::get($stats, 'filesDownloaded', 0))),
            ]
        );
    }

    protected function logActivity(array $context, array $data): void
    {
        \App\Models\ActivityLog::create(array_merge([
            'agent_id' => $context['agent_id'],
            'machine_id' => $context['machine_id'],
            'session_id' => $context['session_id'],
        ], $data));
    }

    protected function finalizeInactiveWindows(string $agentId, ?string $machineId, array $activeKeys, string $trackingDate, Carbon $now): void
    {
        WindowTracking::where('agent_id', $agentId)
            ->when($machineId, fn($q) => $q->where('machine_id', $machineId))
            ->where('tracking_date', $trackingDate)
            ->where('is_active', true)
            ->where('status', 'active')
            ->get()
            ->each(function ($win) use ($activeKeys, $now) {
                if (! in_array($this->windowKey($win), $activeKeys)) {
                    $win->update([
                        'is_active' => false,
                        'status' => 'inactive',
                        'deactivated_at' => $now,
                    ]);
                }
            });
    }

    protected function finalizeInactiveBrowsers(string $agentId, ?string $machineId, array $activeKeys, string $trackingDate, Carbon $now): void
    {
        BrowserTracking::where('agent_id', $agentId)
            ->when($machineId, fn($q) => $q->where('machine_id', $machineId))
            ->where('tracking_date', $trackingDate)
            ->where('is_active', true)
            ->where('status', 'active')
            ->get()
            ->each(function ($sess) use ($activeKeys, $now) {
                if (! in_array($this->browserKey($sess), $activeKeys)) {
                    $sess->update([
                        'is_active' => false,
                        'status' => 'inactive',
                        'closed_at' => $now,
                    ]);
                }
            });
    }

    protected function finalizeInactiveApplications(string $agentId, ?string $machineId, array $activeAppNames, string $trackingDate, Carbon $now): void
    {
        ApplicationTracking::where('agent_id', $agentId)
            ->when($machineId, fn($q) => $q->where('machine_id', $machineId))
            ->where('tracking_date', $trackingDate)
            ->where('is_active', true)
            ->where('status', 'active')
            ->get()
            ->each(function ($app) use ($activeAppNames, $now) {
                if (! in_array($app->application_name, $activeAppNames)) {
                    $app->update([
                        'is_active' => false,
                        'status' => 'inactive',
                        'closed_at' => $now,
                    ]);
                }
            });
    }

    protected function windowKey(WindowTracking $win): string
    {
        return "{$win->application_name}|{$win->window_title}";
    }

    protected function browserKey(BrowserTracking $sess): string
    {
        return "{$sess->domain}|{$sess->url}";
    }
}
