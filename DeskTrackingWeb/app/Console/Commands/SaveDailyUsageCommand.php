<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Models\DailyUsageTracking;

#[Signature('tracking:save-daily-usage')]
#[Description('Save daily usage data from the tracking agent')]
class SaveDailyUsageCommand extends Command
{
    private $apiBaseUrl = 'http://localhost:17820/api/v1';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $this->info('Fetching snapshot from tracking agent...');
            
            $response = Http::get($this->apiBaseUrl . '/snapshot');
            
            if (!$response->successful()) {
                $this->error('Failed to fetch snapshot from tracking agent');
                return 1;
            }
            
            $data = $response->json();
            $today = now()->toDateString();
            
            $this->info('Processing data for date: ' . $today);
            
            // Calculate total usage from apps history
            $totalUsageSeconds = 0;
            $applicationUsage = [];
            
            if (isset($data['appsHistory']) && is_array($data['appsHistory'])) {
                foreach ($data['appsHistory'] as $app) {
                    $appName = $app['processName'] ?? $app['displayName'] ?? 'Unknown';
                    $foregroundSeconds = $app['foregroundSeconds'] ?? 0;
                    $totalUsageSeconds += $foregroundSeconds;
                    $applicationUsage[$appName] = ($applicationUsage[$appName] ?? 0) + $foregroundSeconds;
                }
            }
            
            // Calculate browser usage
            $browserUsage = [];
            if (isset($data['activeBrowserSessions']) && is_array($data['activeBrowserSessions'])) {
                foreach ($data['activeBrowserSessions'] as $session) {
                    $browser = $session['browser'] ?? 'Unknown';
                    $duration = $session['durationSeconds'] ?? 0;
                    $browserUsage[$browser] = ($browserUsage[$browser] ?? 0) + $duration;
                }
            }
            
            // Get domain stats
            $domainStats = [];
            if (isset($data['browserDomainStats']) && is_array($data['browserDomainStats'])) {
                foreach ($data['browserDomainStats'] as $stat) {
                    $domain = $stat['domain'] ?? 'Unknown';
                    $domainStats[$domain] = $stat;
                }
            }
            
            // Count file activities
            $fileActivities = [
                'opened' => 0,
                'created' => 0,
                'modified' => 0,
                'deleted' => 0,
                'downloaded' => 0,
            ];
            
            if (isset($data['recentFileActivity']) && is_array($data['recentFileActivity'])) {
                foreach ($data['recentFileActivity'] as $file) {
                    $type = strtolower($file['type'] ?? 'unknown');
                    if (isset($fileActivities[$type])) {
                        $fileActivities[$type]++;
                    }
                }
            }
            
            // Save or update daily usage
            $dailyUsage = DailyUsageTracking::updateOrCreate(
                ['tracking_date' => $today],
                [
                    'total_usage_seconds' => $totalUsageSeconds,
                    'application_usage' => $applicationUsage,
                    'browser_usage' => $browserUsage,
                    'domain_stats' => $domainStats,
                    'files_opened' => $fileActivities['opened'],
                    'files_created' => $fileActivities['created'],
                    'files_modified' => $fileActivities['modified'],
                    'files_deleted' => $fileActivities['deleted'],
                    'files_downloaded' => $fileActivities['downloaded'],
                ]
            );
            
            $this->info('Daily usage saved successfully!');
            $this->info('Total usage: ' . $this->formatTime($totalUsageSeconds));
            $this->info('Files opened: ' . $fileActivities['opened']);
            $this->info('Files created: ' . $fileActivities['created']);
            $this->info('Files modified: ' . $fileActivities['modified']);
            $this->info('Files deleted: ' . $fileActivities['deleted']);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('Error saving daily usage: ' . $e->getMessage());
            return 1;
        }
    }
    
    private function formatTime($seconds)
    {
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $secs = $seconds % 60;
        return sprintf('%02d:%02d:%02d', $hours, $minutes, $secs);
    }
}
