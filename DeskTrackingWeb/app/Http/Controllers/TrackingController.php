<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Agency;
use App\Models\ApplicationTracking;
use App\Models\WindowTracking;
use App\Models\BrowserTracking;
use App\Models\FileTracking;

class TrackingController extends Controller
{
    public function index()
    {
        $agencies = Agency::orderBy('agent_name')->get();
        return view('tracking.index', compact('agencies'));
    }

    // Application Tracking
    public function applications(Request $request)
    {
        $agentId = $request->query('agent_id');
        
        $activeApplications = ApplicationTracking::where('is_active', true)
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->orderBy('updated_at', 'desc')
            ->get();
        
        $historiqueApplications = ApplicationTracking::where('is_active', false)
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->orderBy('closed_at', 'desc')
            ->paginate(50);

        $dailyUsage = ApplicationTracking::select('application_name', 'tracking_date')
            ->selectRaw('SUM(duration_seconds) as total_duration')
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->groupBy('application_name', 'tracking_date')
            ->orderBy('tracking_date', 'desc')
            ->limit(100)
            ->get();

        $agencies = Agency::orderBy('agent_name')->get();

        return view('tracking.applications', compact(
            'activeApplications',
            'historiqueApplications',
            'dailyUsage',
            'agentId',
            'agencies'
        ));
    }

    // Window Tracking
    public function windows(Request $request)
    {
        $agentId = $request->query('agent_id');
        $activeWindow = WindowTracking::where('is_active', true)
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->first();
        
        $historiqueWindows = WindowTracking::where('is_active', false)
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->orderBy('deactivated_at', 'desc')
            ->paginate(50);

        $agencies = Agency::orderBy('agent_name')->get();

        return view('tracking.windows', compact(
            'activeWindow',
            'historiqueWindows',
            'agentId',
            'agencies'
        ));
    }

    // Browser Tracking
    public function browsers(Request $request)
    {
        $agentId = $request->query('agent_id');
        $activeBrowsers = BrowserTracking::where('is_active', true)
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->get();
        
        $historiqueBrowsers = BrowserTracking::where('is_active', false)
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->orderBy('closed_at', 'desc')
            ->paginate(50);

        $domainUsage = BrowserTracking::select('domain')
            ->selectRaw('SUM(duration_seconds) as total_duration')
            ->when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->groupBy('domain')
            ->orderBy('total_duration', 'desc')
            ->get();

        $agencies = Agency::orderBy('agent_name')->get();

        return view('tracking.browsers', compact(
            'activeBrowsers',
            'historiqueBrowsers',
            'domainUsage',
            'agentId',
            'agencies'
        ));
    }

    // File Tracking
    public function files(Request $request)
    {
        $agentId = $request->query('agent_id');
        $action = $request->query('action', 'all');
        
        $query = FileTracking::when($agentId, fn($q) => $q->where('agent_id', $agentId));
        
        if ($action !== 'all') {
            $query->where('action', $action);
        }
        
        $files = $query->orderBy('action_time', 'desc')->paginate(50);

        // Get all action counts in a single query instead of 5 separate queries
        $baseQuery = FileTracking::when($agentId, fn($q) => $q->where('agent_id', $agentId));
        $actionCounts = $baseQuery->selectRaw('action, COUNT(*) as count')
            ->groupBy('action')
            ->pluck('count', 'action')
            ->toArray();

        $openedFiles = $actionCounts['opened'] ?? 0;
        $createdFiles = $actionCounts['created'] ?? 0;
        $modifiedFiles = $actionCounts['modified'] ?? 0;
        $deletedFiles = $actionCounts['deleted'] ?? 0;
        $downloadedFiles = $actionCounts['downloaded'] ?? 0;

        $agencies = Agency::orderBy('agent_name')->get();

        return view('tracking.files', compact(
            'files',
            'agentId',
            'action',
            'openedFiles',
            'createdFiles',
            'modifiedFiles',
            'deletedFiles',
            'downloadedFiles',
            'agencies'
        ));
    }

    // Agents Real-time Tracking
    public function agentsRealtime(Request $request)
    {
        $agentId = $request->query('agent_id');
        
        // Get all agents with their latest activity
        $agents = Agency::when($agentId, fn($q) => $q->where('agent_id', $agentId))
            ->orderBy('agent_name')
            ->get();
        
        $agentActivities = [];
        
        foreach ($agents as $agent) {
            // Get active window for this specific agent instance (machine)
            $activeWindow = WindowTracking::where('agent_id', $agent->agent_id)
                ->when($agent->machine_id, fn($q) => $q->where('machine_id', $agent->machine_id))
                ->where('is_active', true)
                ->orderBy('updated_at', 'desc')
                ->first();
            
            // Get active browser session
            $activeBrowser = BrowserTracking::where('agent_id', $agent->agent_id)
                ->when($agent->machine_id, fn($q) => $q->where('machine_id', $agent->machine_id))
                ->where('is_active', true)
                ->orderBy('updated_at', 'desc')
                ->first();
            
            // Get active application
            $activeApp = ApplicationTracking::where('agent_id', $agent->agent_id)
                ->when($agent->machine_id, fn($q) => $q->where('machine_id', $agent->machine_id))
                ->where('is_active', true)
                ->orderBy('updated_at', 'desc')
                ->first();
            
            $activity = [
                'agent_id' => $agent->agent_id,
                'agent_name' => $agent->agent_name,
                'machine_id' => $agent->machine_id,
                'status' => ($agent->last_seen_at && now()->diffInSeconds($agent->last_seen_at) < 30) ? 'online' : 'offline',
                'current_activity' => null,
                'activity_type' => null,
                'started_at' => null,
                'duration_seconds' => 0,
            ];
            
            if ($activeWindow) {
                $activity['current_activity'] = $activeWindow->window_title;
                $activity['activity_type'] = $activeWindow->application_name;
                $activity['started_at'] = $activeWindow->activated_at;
                $activity['duration_seconds'] = $activeWindow->duration_seconds;
            } elseif ($activeBrowser) {
                $activity['current_activity'] = $activeBrowser->page_title;
                $activity['activity_type'] = $activeBrowser->browser_name . ' - ' . $activeBrowser->domain;
                $activity['started_at'] = $activeBrowser->visited_at;
                $activity['duration_seconds'] = $activeBrowser->duration_seconds;
            } elseif ($activeApp) {
                $activity['current_activity'] = $activeApp->application_name;
                $activity['activity_type'] = 'Application';
                $activity['started_at'] = $activeApp->opened_at;
                $activity['duration_seconds'] = $activeApp->duration_seconds;
            }
            
            $agentActivities[] = $activity;
        }
        
        $agencies = Agency::orderBy('agent_name')->get();

        return view('tracking.agents-realtime', compact(
            'agentActivities',
            'agentId',
            'agencies'
        ));
    }
}
