<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ApplicationTracking;
use App\Models\WindowTracking;
use App\Models\BrowserTracking;
use App\Models\Agency;
use App\Services\TrackingPersistenceService;
use Carbon\Carbon;

class SessionTrackingController extends Controller
{
    /**
     * Start a new tracking session
     * This creates an active session immediately to prevent data loss
     */
    public function startSession(Request $request)
    {
        $validated = $request->validate([
            'agent_id' => 'required|string',
            'type' => 'required|in:application,window,browser',
            'data' => 'required|array',
        ]);

        $agentId = $validated['agent_id'];
        $type = $validated['type'];
        $data = $validated['data'];
        $today = now()->toDateString();

        // Ensure agent exists
        $agency = Agency::firstOrCreate(
            ['agent_id' => $agentId],
            ['agent_name' => $agentId, 'password' => 'auto-generated']
        );

        $session = null;

        switch ($type) {
            case 'application':
                // Finalize any existing active application sessions for this agent
                $this->finalizeActiveSessions($agentId, 'application');
                
                $session = ApplicationTracking::create([
                    'agent_id' => $agentId,
                    'application_name' => $data['application_name'] ?? 'Unknown',
                    'executable_path' => $data['executable_path'] ?? null,
                    'is_active' => true,
                    'status' => 'active',
                    'opened_at' => now(),
                    'last_seen_at' => now(),
                    'duration_seconds' => 0,
                    'tracking_date' => $today,
                ]);
                break;

            case 'window':
                // Finalize any existing active window sessions for this agent
                $this->finalizeActiveSessions($agentId, 'window');
                
                $session = WindowTracking::create([
                    'agent_id' => $agentId,
                    'window_title' => $data['window_title'] ?? 'Unknown',
                    'application_name' => $data['application_name'] ?? 'Unknown',
                    'url' => $data['url'] ?? null,
                    'is_active' => true,
                    'status' => 'active',
                    'activated_at' => now(),
                    'last_seen_at' => now(),
                    'duration_seconds' => 0,
                    'tracking_date' => $today,
                ]);
                break;

            case 'browser':
                // Finalize any existing active browser sessions for this agent
                $this->finalizeActiveSessions($agentId, 'browser');
                
                $session = BrowserTracking::create([
                    'agent_id' => $agentId,
                    'url' => $data['url'] ?? 'Unknown',
                    'domain' => $data['domain'] ?? parse_url($data['url'] ?? '', PHP_URL_HOST) ?? 'Unknown',
                    'page_title' => $data['page_title'] ?? null,
                    'browser_name' => $data['browser_name'] ?? null,
                    'is_active' => true,
                    'status' => 'active',
                    'visited_at' => now(),
                    'last_seen_at' => now(),
                    'duration_seconds' => 0,
                    'tracking_date' => $today,
                ]);
                break;
        }

        return response()->json([
            'success' => true,
            'session_id' => $session->id,
            'type' => $type,
            'status' => 'active',
            'started_at' => $session->opened_at ?? $session->activated_at ?? $session->visited_at,
        ]);
    }

    /**
     * Heartbeat update for an active session
     * Called every 5-15 seconds to update last_seen_at
     */
    public function heartbeat(Request $request)
    {
        $validated = $request->validate([
            'session_id' => 'required|integer',
            'type' => 'required|in:application,window,browser',
        ]);

        $sessionId = $validated['session_id'];
        $type = $validated['type'];

        $session = null;
        switch ($type) {
            case 'application':
                $session = ApplicationTracking::find($sessionId);
                break;
            case 'window':
                $session = WindowTracking::find($sessionId);
                break;
            case 'browser':
                $session = BrowserTracking::find($sessionId);
                break;
        }

        if (!$session) {
            return response()->json(['success' => false, 'error' => 'Session not found'], 404);
        }

        if ($session->status !== 'active') {
            return response()->json(['success' => false, 'error' => 'Session is not active'], 400);
        }

        // Update last_seen_at
        $session->last_seen_at = now();
        $session->save();

        // Calculate current duration
        $startTime = $session->opened_at ?? $session->activated_at ?? $session->visited_at;
        $currentDuration = now()->diffInSeconds($startTime);

        return response()->json([
            'success' => true,
            'session_id' => $session->id,
            'last_seen_at' => $session->last_seen_at,
            'current_duration_seconds' => $currentDuration,
        ]);
    }

    /**
     * Finalize a session (mark as completed)
     * Called when user switches to a different session
     */
    public function finalizeSession(Request $request)
    {
        $validated = $request->validate([
            'session_id' => 'required|integer',
            'type' => 'required|in:application,window,browser',
        ]);

        $sessionId = $validated['session_id'];
        $type = $validated['type'];

        $session = null;
        switch ($type) {
            case 'application':
                $session = ApplicationTracking::find($sessionId);
                break;
            case 'window':
                $session = WindowTracking::find($sessionId);
                break;
            case 'browser':
                $session = BrowserTracking::find($sessionId);
                break;
        }

        if (!$session) {
            return response()->json(['success' => false, 'error' => 'Session not found'], 404);
        }

        if ($session->status === 'completed') {
            return response()->json(['success' => true, 'message' => 'Session already completed']);
        }

        // Calculate final duration
        $startTime = $session->opened_at ?? $session->activated_at ?? $session->visited_at;
        $endTime = now();
        $duration = $endTime->diffInSeconds($startTime);

        // Update session as completed
        $session->status = 'completed';
        $session->is_active = false;
        $session->duration_seconds = $duration;
        
        // Set appropriate end time field
        if ($type === 'application') {
            $session->closed_at = $endTime;
        } elseif ($type === 'window') {
            $session->deactivated_at = $endTime;
        } elseif ($type === 'browser') {
            $session->closed_at = $endTime;
        }
        
        $session->save();

        return response()->json([
            'success' => true,
            'session_id' => $session->id,
            'status' => 'completed',
            'duration_seconds' => $duration,
            'ended_at' => $endTime,
        ]);
    }

    /**
     * Finalize all active sessions for an agent
     * Useful for shutdown/crash scenarios
     */
    public function finalizeAllActiveSessions(Request $request)
    {
        $validated = $request->validate([
            'agent_id' => 'required|string',
        ]);

        $agentId = $validated['agent_id'];

        // Finalize all active application sessions
        $this->finalizeActiveSessions($agentId, 'application');
        
        // Finalize all active window sessions
        $this->finalizeActiveSessions($agentId, 'window');
        
        // Finalize all active browser sessions
        $this->finalizeActiveSessions($agentId, 'browser');

        return response()->json([
            'success' => true,
            'message' => 'All active sessions finalized',
        ]);
    }

    /**
     * Get current active session for an agent and type
     */
    public function getActiveSession(Request $request)
    {
        $validated = $request->validate([
            'agent_id' => 'required|string',
            'type' => 'required|in:application,window,browser',
        ]);

        $agentId = $validated['agent_id'];
        $type = $validated['type'];

        $session = null;
        switch ($type) {
            case 'application':
                $session = ApplicationTracking::where('agent_id', $agentId)
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->latest('opened_at')
                    ->first();
                break;
            case 'window':
                $session = WindowTracking::where('agent_id', $agentId)
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->latest('activated_at')
                    ->first();
                break;
            case 'browser':
                $session = BrowserTracking::where('agent_id', $agentId)
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->latest('visited_at')
                    ->first();
                break;
        }

        if (!$session) {
            return response()->json(['success' => false, 'message' => 'No active session found'], 404);
        }

        // Calculate current duration
        $startTime = $session->opened_at ?? $session->activated_at ?? $session->visited_at;
        $currentDuration = now()->diffInSeconds($startTime);

        return response()->json([
            'success' => true,
            'session' => $session,
            'current_duration_seconds' => $currentDuration,
        ]);
    }

    /**
     * Receive tracking data directly from agent
     * This is the main endpoint the agent should call to send tracking data
     */
    public function receiveTrackingData(Request $request)
    {
        $payload = $request->all();

        $service = new TrackingPersistenceService();
        $summary = $service->persistSnapshot($payload);

        return response()->json([
            'success' => true,
            'message' => 'Tracking data saved successfully',
            'summary' => $summary,
        ]);
    }

    /**
     * Helper method to finalize all active sessions of a specific type for an agent
     */
    private function finalizeActiveSessions($agentId, $type)
    {
        $now = now();
        
        switch ($type) {
            case 'application':
                $activeSessions = ApplicationTracking::where('agent_id', $agentId)
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->get();
                
                foreach ($activeSessions as $session) {
                    $startTime = $session->opened_at;
                    $duration = $now->diffInSeconds($startTime);
                    
                    $session->status = 'completed';
                    $session->is_active = false;
                    $session->duration_seconds = $duration;
                    $session->closed_at = $now;
                    $session->save();
                }
                break;

            case 'window':
                $activeSessions = WindowTracking::where('agent_id', $agentId)
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->get();
                
                foreach ($activeSessions as $session) {
                    $startTime = $session->activated_at;
                    $duration = $now->diffInSeconds($startTime);
                    
                    $session->status = 'completed';
                    $session->is_active = false;
                    $session->duration_seconds = $duration;
                    $session->deactivated_at = $now;
                    $session->save();
                }
                break;

            case 'browser':
                $activeSessions = BrowserTracking::where('agent_id', $agentId)
                    ->where('status', 'active')
                    ->where('is_active', true)
                    ->get();
                
                foreach ($activeSessions as $session) {
                    $startTime = $session->visited_at;
                    $duration = $now->diffInSeconds($startTime);
                    
                    $session->status = 'completed';
                    $session->is_active = false;
                    $session->duration_seconds = $duration;
                    $session->closed_at = $now;
                    $session->save();
                }
                break;
        }
    }
}
