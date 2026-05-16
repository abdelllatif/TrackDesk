<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\DailyUsageTracking;
use App\Services\TrackingPersistenceService;
use Pusher\Pusher;

class RealTimeTrackingController extends Controller
{
    private $apiBaseUrl = 'http://127.0.0.1:17820/api/v1';
    private $cacheTtl = 30; // Cache API responses for 30 seconds

    public function index()
    {
        return view('tracking.realtime');
    }

    public function dailyUsage()
    {
        return view('tracking.daily-usage');
    }

    /**
     * Wrapper method to cache external API calls
     */
    private function fetchFromApi($endpoint, $timeout = 1)
    {
        $cacheKey = 'api_' . md5($endpoint);
        
        // Check cache first
        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        try {
            $response = Http::timeout($timeout)->get($this->apiBaseUrl . $endpoint);
            if ($response->successful()) {
                $data = $response->json();
                // Cache the response for 30 seconds
                \Illuminate\Support\Facades\Cache::put($cacheKey, $data, now()->addSeconds($this->cacheTtl));
                return $data;
            }
            return ['error' => 'Failed to fetch', 'status' => $response->status()];
        } catch (\Exception $e) {
            return ['error' => 'Tracking agent not responding', 'message' => 'Agent offline'];
        }
    }

    public function fetchSnapshot()
    {
        $agentId = request()->query('agent_id');
        if (! $agentId) {
            return response()->json(['error' => 'Missing agent_id']);
        }

        $data = $this->getLatestDataFromDb($agentId);
        return response()->json($data);
    }

    public function sync(Request $request)
    {
        $data = $request->all();
        $data['ip_address'] = $request->ip();

        try {
            $service = new TrackingPersistenceService();
            $result = $service->persistSnapshot($data);

            // Broadcast to Pusher immediately for real-time updates
            $this->triggerPusherUpdate($data);

            return response()->json([
                'success' => true,
                'message' => 'Data synced successfully',
                'result' => $result
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Sync error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Sync failed: ' . $e->getMessage()
            ], 500);
        }
    }

    private function triggerPusherUpdate($data)
    {
        try {
            $pusher = new Pusher(
                env('PUSHER_APP_KEY'),
                env('PUSHER_APP_SECRET'),
                env('PUSHER_APP_ID'),
                [
                    'cluster' => env('PUSHER_APP_CLUSTER'),
                    'useTLS' => true,
                ]
            );

            $pusher->trigger('tracking-updates', 'update', [
                'agent_id' => $data['agentId'] ?? $data['agent_id'] ?? 'unknown',
                'agent_name' => $data['agentName'] ?? $data['agent_name'] ?? 'Unknown',
                'machine_id' => $data['machineId'] ?? $data['machine_id'] ?? null,
                'session_id' => $data['sessionId'] ?? $data['session_id'] ?? null,
                'message' => $data['foregroundMessage'] ?? $data['foreground']['message'] ?? '',
                'event_type' => $data['eventType'] ?? $data['event_type'] ?? 'sync',
                'timestamp' => now()->toIso8601String()
            ]);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Pusher error: ' . $e->getMessage());
        }
    }

    private function saveSnapshotToDatabase($data)
    {
        try {
            $service = new TrackingPersistenceService();
            $service->persistSnapshot($data);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Error saving snapshot: ' . $e->getMessage(), [
                'payload' => is_array($data) ? array_keys($data) : null,
            ]);
        }
    }

    public function fetchHealth()
    {
        return response()->json($this->fetchFromApi('/health'));
    }

    public function fetchForeground()
    {
        return response()->json($this->fetchFromApi('/live/foreground'));
    }

    public function fetchWindows()
    {
        return response()->json($this->fetchFromApi('/live/windows'));
    }

    public function fetchBrowserSessions()
    {
        return response()->json($this->fetchFromApi('/live/browser-sessions'));
    }

    public function fetchAppsHistory()
    {
        return response()->json($this->fetchFromApi('/history/apps'));
    }

    public function fetchAppForegroundSessions()
    {
        return response()->json($this->fetchFromApi('/history/app-foreground-sessions'));
    }

    public function fetchBrowserVisits()
    {
        return response()->json($this->fetchFromApi('/history/browser-visits'));
    }

    public function fetchBrowserDomainStats()
    {
        return response()->json($this->fetchFromApi('/stats/browser-domains'));
    }

    public function fetchFileHistory()
    {
        return response()->json($this->fetchFromApi('/history/files'));
    }

    /**
     * Fetch all tracking data in parallel (optimized batch endpoint)
     */
    public function fetchAllTrackingData()
    {
        $agentId = request()->query('agent_id');
        
        // If an agent_id is provided, try to fetch from database first
        if ($agentId) {
            $agency = \App\Models\Agency::where('agent_id', $agentId)->first();
            if ($agency) {
                // Return data from database
                return response()->json($this->getLatestDataFromDb($agentId));
            }
        }

        // Fallback to old behavior for local agent if no agent_id
        $results = [];
        $endpoints = [
            'snapshot' => '/snapshot',
            'health' => '/health',
            'foreground' => '/live/foreground',
            'windows' => '/live/windows',
            'browser_sessions' => '/live/browser-sessions',
            'apps_history' => '/history/apps',
            'browser_visits' => '/history/browser-visits',
            'browser_domain_stats' => '/stats/browser-domains',
            'file_history' => '/history/files',
        ];

        foreach ($endpoints as $key => $endpoint) {
            $timeout = $key === 'snapshot' ? 2 : 1;
            $results[$key] = $this->fetchFromApi($endpoint, $timeout);
        }

        if (!isset($results['snapshot']['error']) && !empty($results['snapshot'])) {
            $this->saveSnapshotToDatabase($results['snapshot']);
        }

        return response()->json($results);
    }

    private function getLatestDataFromDb($agentId)
    {
        $agency = \App\Models\Agency::where('agent_id', $agentId)->first();
        
        return [
            'health' => [
                'status' => ($agency->last_seen_at && now()->diffInSeconds($agency->last_seen_at) < 30) ? 'ok' : 'offline',
                'agentId' => $agency->agent_id,
                'agentName' => $agency->agent_name,
                'serverUtc' => now()->toIso8601String(),
                'snapshotLastUpdatedUtc' => $agency->last_seen_at ? $agency->last_seen_at->toIso8601String() : null,
            ],
            'foreground' => [
                'message' => \App\Models\WindowTracking::where('agent_id', $agentId)->where('is_active', true)->orderBy('updated_at', 'desc')->value('window_title') ?? 'No active window'
            ],
            'windows' => \App\Models\WindowTracking::where('agent_id', $agentId)->where('is_active', true)->get(),
            'browser_sessions' => \App\Models\BrowserTracking::where('agent_id', $agentId)->where('is_active', true)->get(),
            'apps_history' => \App\Models\ApplicationTracking::where('agent_id', $agentId)->orderBy('updated_at', 'desc')->limit(20)->get(),
            'browser_domain_stats' => [], // Add if needed
            'file_history' => \App\Models\FileTracking::where('agent_id', $agentId)->orderBy('action_time', 'desc')->limit(20)->get(),
        ];
    }

    public function saveDailyUsage(Request $request)
    {
        $data = $request->all();
        $today = now()->toDateString();

        $dailyUsage = DailyUsageTracking::updateOrCreate(
            ['tracking_date' => $today],
            [
                'agent_id' => $data['agent_id'] ?? null,
                'total_usage_seconds' => $data['total_usage_seconds'] ?? 0,
                'application_usage' => $data['application_usage'] ?? [],
                'browser_usage' => $data['browser_usage'] ?? [],
                'domain_stats' => $data['domain_stats'] ?? [],
                'files_opened' => $data['files_opened'] ?? 0,
                'files_created' => $data['files_created'] ?? 0,
                'files_modified' => $data['files_modified'] ?? 0,
                'files_deleted' => $data['files_deleted'] ?? 0,
                'files_downloaded' => $data['files_downloaded'] ?? 0,
            ]
        );

        return response()->json(['success' => true, 'data' => $dailyUsage]);
    }

    public function getDailyUsageHistory(Request $request)
    {
        $agentId = $request->query('agent_id');
        $history = DailyUsageTracking::when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->orderBy('tracking_date', 'desc')
            ->get();
        return response()->json($history);
    }

    public function broadcastUpdate(Request $request)
    {
        $pusher = new Pusher(
            env('PUSHER_APP_KEY'),
            env('PUSHER_APP_SECRET'),
            env('PUSHER_APP_ID'),
            [
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'useTLS' => true,
            ]
        );

        $channel = $request->input('channel', 'tracking-updates');
        $event = $request->input('event', 'update');
        $data = $request->input('data', []);

        $pusher->trigger($channel, $event, $data);

        return response()->json(['success' => true]);
    }
}
