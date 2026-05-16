<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\TrackingPersistenceService;
use Illuminate\Support\Facades\Log;
use Pusher\Pusher;

class TrackingIngestionController extends Controller
{
    /**
     * Main sync endpoint (full snapshot or generic event)
     */
    public function sync(Request $request)
    {
        return $this->processEvent($request, 'sync');
    }

    /**
     * Specific event handlers
     */
    public function appForegroundSession(Request $request)
    {
        return $this->processEvent($request, 'app-foreground-session');
    }

    public function browserNavigation(Request $request)
    {
        return $this->processEvent($request, 'browser-navigation');
    }

    public function fileActivity(Request $request)
    {
        return $this->processEvent($request, 'file-activity');
    }

    public function liveAppsSnapshot(Request $request)
    {
        return $this->processEvent($request, 'live-apps-snapshot');
    }

    public function browserDomainStats(Request $request)
    {
        return $this->processEvent($request, 'browser-domain-stats');
    }

    public function dailyStats(Request $request)
    {
        return $this->processEvent($request, 'daily-stats');
    }

    /**
     * Unified processor for all ingestion events
     */
    protected function processEvent(Request $request, string $endpointType)
    {
        $payload = $request->all();
        $payload['ip_address'] = $request->ip();
        $payload['endpoint_type'] = $endpointType;

        Log::info("[TrackingIngestion] Received event: {$endpointType}", [
            'agent_id' => $payload['agentId'] ?? $payload['agent_id'] ?? 'unknown',
            'machine_id' => $payload['machineId'] ?? $payload['machine_id'] ?? 'unknown',
            'event_type' => $payload['eventType'] ?? $payload['event_type'] ?? 'none'
        ]);

        try {
            $service = new TrackingPersistenceService();
            
            // If it's a specific event sent by TrackingSyncService.cs, it has 'data' and 'eventType'
            if (isset($payload['data']) && isset($payload['eventType'])) {
                $result = $service->persistEvent($payload);
            } else {
                // Otherwise treat as full snapshot (old behavior or heartbeat)
                $result = $service->persistSnapshot($payload);
            }

            // Trigger Pusher update
            $this->broadcastUpdate($payload);

            return response()->json([
                'success' => true,
                'message' => 'Data processed successfully',
                'result' => $result
            ]);
        } catch (\Exception $e) {
            Log::error("[TrackingIngestion] Error: " . $e->getMessage(), [
                'endpoint' => $endpointType,
                'payload_keys' => array_keys($payload)
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    protected function broadcastUpdate(array $payload)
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

            // Extract message for real-time display
            $message = '';
            $type = $payload['eventType'] ?? $payload['event_type'] ?? 'sync';
            $data = $payload['data'] ?? $payload;

            if ($type === 'AppForegroundSession' || $type === 'app-foreground-session') {
                $message = ($data['displayName'] ?? $data['display_name'] ?? 'App') . " | " . ($data['windowTitle'] ?? $data['window_title'] ?? '');
            } elseif ($type === 'BrowserNavigation' || $type === 'browser-navigation') {
                $message = ($data['domain'] ?? 'Web') . " | " . ($data['pageTitle'] ?? $data['page_title'] ?? '');
            } elseif (isset($data['live_windows'][0])) {
                $win = $data['live_windows'][0];
                $message = ($win['displayname'] ?? $win['display_name'] ?? 'App') . " | " . ($win['windowtitle'] ?? $win['window_title'] ?? '');
            }

            $pusher->trigger('tracking-updates', 'update', [
                'agent_id' => $payload['agentId'] ?? $payload['agent_id'] ?? 'unknown',
                'agent_name' => $payload['agentName'] ?? $payload['agent_name'] ?? 'Unknown',
                'machine_id' => $payload['machineId'] ?? $payload['machine_id'] ?? null,
                'session_id' => $payload['sessionId'] ?? $payload['session_id'] ?? null,
                'message' => $message,
                'event_type' => $type,
                'timestamp' => now()->toIso8601String()
            ]);
        } catch (\Exception $e) {
            Log::error("[TrackingIngestion] Pusher error: " . $e->getMessage());
        }
    }
}
