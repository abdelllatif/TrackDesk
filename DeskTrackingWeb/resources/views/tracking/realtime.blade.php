<!DOCTYPE html>
<html lang="fr" class="dark">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="/logo.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Real-Time Dashboard - TrackDesk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap');
        
        .tail-container { font-family: 'Inter', system_ui, sans-serif; }
        .logo-font { font-family: 'Space Grotesk', sans-serif; }

        .gradient-bg {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
        }
        
        .glass-card {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(148, 163, 184, 0.1);
        }
        
        .pulse-dot {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        
        .stat-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }

        .scrollbar-thin::-webkit-scrollbar {
            width: 6px;
        }
        
        .scrollbar-thin::-webkit-scrollbar-track {
            background: rgba(30, 41, 59, 0.5);
        }
        
        .scrollbar-thin::-webkit-scrollbar-thumb {
            background: rgba(148, 163, 184, 0.3);
            border-radius: 3px;
        }
    </style>
</head>
<body class="tail-container bg-slate-950 text-slate-200 min-h-screen">

<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
    <div class="w-72 bg-slate-900/80 backdrop-blur-xl border-r border-slate-800 flex flex-col">
        <div class="p-6 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-gradient-to-br from-violet-500 to-purple-600 rounded-2xl flex items-center justify-center shadow-lg shadow-violet-500/20">
                    <i class="fa-solid fa-bolt text-white text-lg"></i>
                </div>
                <span class="logo-font text-2xl font-bold tracking-tight bg-gradient-to-r from-violet-400 to-purple-400 bg-clip-text text-transparent">TrackDesk</span>
            </div>
        </div>

        <div class="p-4 flex-1 overflow-y-auto">
            <nav class="space-y-1">
                <a href="/tracking" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
                    <i class="fa-solid fa-chart-pie w-5"></i>
                    <span class="font-medium">Tracking List</span>
                </a>
                <a href="/tracking/agents-realtime" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
                    <i class="fa-solid fa-users w-5"></i>
                    <span class="font-medium">Agents Real-Time</span>
                </a>
                <a href="/tracking/realtime" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 text-white rounded-2xl shadow-lg shadow-violet-500/20">
                    <i class="fa-solid fa-satellite-dish w-5"></i>
                    <span class="font-medium">Real-Time Dashboard</span>
                </a>
                <a href="/tracking/applications" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
                    <i class="fa-solid fa-desktop w-5"></i>
                    <span class="font-medium">Applications</span>
                </a>
                <a href="/tracking/windows" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
                    <i class="fa-solid fa-window-maximize w-5"></i>
                    <span class="font-medium">Windows</span>
                </a>
                <a href="/tracking/browsers" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
                    <i class="fa-solid fa-globe w-5"></i>
                    <span class="font-medium">Browsers</span>
                </a>
                <a href="/tracking/files" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
                    <i class="fa-solid fa-file-lines w-5"></i>
                    <span class="font-medium">Files</span>
                </a>
                <a href="/tracking/daily-usage" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
                    <i class="fa-solid fa-calendar-days w-5"></i>
                    <span class="font-medium">Daily Usage</span>
                </a>
            </nav>
        </div>

        <div class="p-4 border-t border-slate-800">
            <button onclick="openAgentModal()" class="w-full px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 hover:from-violet-700 hover:to-purple-700 text-white rounded-2xl transition-colors flex items-center justify-center gap-2 shadow-lg shadow-violet-500/20">
                <i class="fa-solid fa-plus w-5"></i>
                <span class="font-medium">Ajouter Agent</span>
            </button>
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-auto bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950">
        <!-- Header -->
        <div class="h-16 bg-slate-900/50 backdrop-blur-xl border-b border-slate-800 px-8 flex items-center justify-between sticky top-0 z-10">
            <div class="flex items-center gap-4">
                <h1 class="text-2xl font-bold">Real-Time Dashboard</h1>
                <div class="flex items-center gap-2 px-3 py-1 bg-emerald-500/10 border border-emerald-500/20 rounded-full">
                </div>
            </div>
            
            <div class="flex items-center gap-4">
                <div class="bg-slate-800 rounded-3xl px-4 py-2 flex items-center gap-2 text-sm border border-slate-700">
                    <i class="fa-solid fa-users text-violet-400"></i>
                    <select id="agentSelector" class="bg-transparent outline-none text-slate-200" onchange="switchAgent()">
                        <option value="">Sélectionner un agent</option>
                        @foreach(\App\Models\Agency::all() as $agent)
                            <option value="{{ $agent->agent_id }}" {{ request('agent_id') == $agent->agent_id ? 'selected' : '' }}>
                                {{ $agent->agent_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="text-right">
                    <p class="text-sm text-slate-400">Today's Usage</p>
                    <p class="text-lg font-bold text-violet-400" id="totalUsageTime">00:00:00</p>
                </div>
                <button onclick="refreshData()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 rounded-xl transition-colors flex items-center gap-2 border border-slate-700">
                    <i class="fa-solid fa-rotate"></i>
                    <span class="text-sm">Refresh</span>
                </button>
            </div>
        </div>

        <div class="p-8 space-y-6">
            <!-- Health Status Card -->
            <div class="glass-card rounded-3xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-heart-pulse text-rose-400"></i>
                        Agent Health Status
                    </h2>
                    <span id="healthStatus" class="px-3 py-1 bg-slate-700 rounded-full text-sm">Checking...</span>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-3 gap-4" id="healthDetails">
                    <div class="bg-slate-800/50 rounded-2xl p-4">
                        <p class="text-xs text-slate-400 mb-1">Agent Name</p>
                        <p class="font-semibold" id="agentName">--</p>
                    </div>
                    <div class="bg-slate-800/50 rounded-2xl p-4">
                        <p class="text-xs text-slate-400 mb-1">Server Time</p>
                        <p class="font-semibold" id="serverTime">--</p>
                    </div>
                    <div class="bg-slate-800/50 rounded-2xl p-4">
                        <p class="text-xs text-slate-400 mb-1">Last Snapshot</p>
                        <p class="font-semibold" id="snapshotTime">--</p>
                    </div>
  
                </div>
            </div>

            <!-- Foreground Activity -->
            <div class="glass-card rounded-3xl p-6">
                <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-eye text-blue-400"></i>
                    Current Foreground Activity
                </h2>
                <div class="bg-gradient-to-r from-blue-500/10 to-violet-500/10 rounded-2xl p-6 border border-blue-500/20">
                    <p class="text-xl font-semibold" id="foregroundMessage">Loading...</p>
                </div>
            </div>

            <!-- Stats Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Active Windows -->
                <div class="stat-card glass-card rounded-3xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-2xl flex items-center justify-center shadow-lg shadow-blue-500/20">
                            <i class="fa-solid fa-window-maximize text-white text-xl"></i>
                        </div>
                        <span class="text-3xl font-bold" id="activeWindowsCount">0</span>
                    </div>
                    <p class="text-sm text-slate-400">Active Windows</p>
                </div>

                <!-- Browser Sessions -->
                <div class="stat-card glass-card rounded-3xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-violet-500 to-purple-500 rounded-2xl flex items-center justify-center shadow-lg shadow-violet-500/20">
                            <i class="fa-solid fa-globe text-white text-xl"></i>
                        </div>
                        <span class="text-3xl font-bold" id="browserSessionsCount">0</span>
                    </div>
                    <p class="text-sm text-slate-400">Browser Sessions</p>
                </div>

                <!-- Apps History -->
                <div class="stat-card glass-card rounded-3xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center shadow-lg shadow-emerald-500/20">
                            <i class="fa-solid fa-desktop text-white text-xl"></i>
                        </div>
                        <span class="text-3xl font-bold" id="appsHistoryCount">0</span>
                    </div>
                    <p class="text-sm text-slate-400">Apps Tracked</p>
                </div>

                <!-- File Activities -->
                <div class="stat-card glass-card rounded-3xl p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl flex items-center justify-center shadow-lg shadow-amber-500/20">
                            <i class="fa-solid fa-file-lines text-white text-xl"></i>
                        </div>
                        <span class="text-3xl font-bold" id="fileActivitiesCount">0</span>
                    </div>
                    <p class="text-sm text-slate-400">File Activities</p>
                </div>
            </div>

            <!-- Windows & Browsers Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Active Windows -->
                <div class="glass-card rounded-3xl p-6">
                    <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-window-maximize text-cyan-400"></i>
                        Active Windows
                    </h2>
                    <div class="space-y-3 max-h-80 overflow-y-auto scrollbar-thin" id="windowsList">
                        <p class="text-slate-500 text-sm">Loading windows...</p>
                    </div>
                </div>

                <!-- Browser Sessions -->
                <div class="glass-card rounded-3xl p-6">
                    <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-globe text-purple-400"></i>
                        Browser Sessions
                    </h2>
                    <div class="space-y-3 max-h-80 overflow-y-auto scrollbar-thin" id="browserSessionsList">
                        <p class="text-slate-500 text-sm">Loading browser sessions...</p>
                    </div>
                </div>
            </div>

            <!-- Apps History -->
            <div class="glass-card rounded-3xl p-6">
                <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-chart-bar text-emerald-400"></i>
                    Applications History
                </h2>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-slate-400 text-sm border-b border-slate-700">
                                <th class="text-left p-4 font-medium">Application</th>
                                <th class="text-left p-4 font-medium">Display Name</th>
                                <th class="text-left p-4 font-medium">Foreground Time</th>
                                <th class="text-left p-4 font-medium">Total Time</th>
                            </tr>
                        </thead>
                        <tbody id="appsHistoryTable" class="divide-y divide-slate-800 text-sm">
                            <tr>
                                <td colspan="4" class="p-4 text-center text-slate-500">Loading applications...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Browser Domain Stats -->
            <div class="glass-card rounded-3xl p-6">
                <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-chart-pie text-rose-400"></i>
                    Browser Domain Statistics
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4" id="domainStatsGrid">
                    <p class="text-slate-500 text-sm col-span-full">Loading domain stats...</p>
                </div>
            </div>

            <!-- File Activities -->
            <div class="glass-card rounded-3xl p-6">
                <h2 class="text-lg font-semibold mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-file-lines text-amber-400"></i>
                    Recent File Activities
                </h2>
                <div class="space-y-3 max-h-96 overflow-y-auto scrollbar-thin" id="fileActivitiesList">
                    <p class="text-slate-500 text-sm">Loading file activities...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const API_BASE = '/api/tracking';
const AGENT_ID = new URLSearchParams(window.location.search).get('agent_id');
let pusher = null;
let channel = null;

function switchAgent() {
    const agentId = $('#agentSelector').val();
    const url = new URL(window.location.href);
    if (agentId) {
        url.searchParams.set('agent_id', agentId);
    } else {
        url.searchParams.delete('agent_id');
    }
    window.location.href = url.toString();
}

// Initialize Pusher
function initPusher() {
    const pusherKey = '{{ env('PUSHER_APP_KEY', 'your-pusher-key') }}';
    
    // Only initialize Pusher if valid credentials are configured
    if (pusherKey && pusherKey !== 'your-pusher-key' && pusherKey !== '') {
        try {
            pusher = new Pusher(pusherKey, {
                cluster: '{{ env('PUSHER_APP_CLUSTER', 'mt1') }}',
                encrypted: true
            });

            channel = pusher.subscribe('tracking-updates');
            
            channel.bind('update', function(data) {
                console.log('Real-time update received:', data);
                // Only refresh if the update is for the current agent or no agent is selected
                if (!AGENT_ID || data.agent_id === AGENT_ID) {
                    refreshData();
                }
            });

            channel.bind('foreground', function(data) {
                $('#foregroundMessage').text(data.message || 'No activity');
            });
        } catch (error) {
            console.warn('Pusher initialization failed, falling back to polling:', error);
        }
    } else {
        console.log('Pusher not configured, using polling mode');
    }
}

// Format seconds to HH:MM:SS
function formatTime(seconds) {
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = Math.floor(seconds % 60);
    return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
}

// Fetch health status
function fetchHealth() {
    $.get(`${API_BASE}/health`, function(data) {
        $('#healthStatus').removeClass('bg-slate-700').addClass('bg-emerald-500/20 text-emerald-400').text('Online');
        $('#agentName').text(data.agentName || '--');
        $('#serverTime').text(data.serverUtc ? new Date(data.serverUtc).toLocaleString() : '--');
        $('#snapshotTime').text(data.snapshotLastUpdatedUtc ? new Date(data.snapshotLastUpdatedUtc).toLocaleString() : '--');
        $('#apiPort').text(data.apiPort || '--');
    }).fail(function() {
        $('#healthStatus').removeClass('bg-emerald-500/20 text-emerald-400').addClass('bg-rose-500/20 text-rose-400').text('Agent Offline');
        $('#agentName').text('--');
        $('#serverTime').text('--');
        $('#snapshotTime').text('--');
        $('#apiPort').text('--');
    });
}

// Fetch foreground
function fetchForeground() {
    $.get(`${API_BASE}/foreground`, function(data) {
        $('#foregroundMessage').text(data.message || 'No activity detected');
    }).fail(function() {
        $('#foregroundMessage').text('Tracking agent offline - unable to fetch activity');
    });
}

// Fetch windows
function fetchWindows() {
    $.get(`${API_BASE}/windows`, function(data) {
        $('#activeWindowsCount').text(data.length || 0);
        
        let html = '';
        if (data && data.length > 0) {
            data.forEach(function(win) {
                html += `
                    <div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                        <div class="flex items-center justify-between mb-2">
                            <p class="font-semibold truncate">${win.displayName || win.processName || 'Unknown'}</p>
                            <span class="text-xs text-slate-400">${formatTime(win.seenSeconds || 0)}</span>
                        </div>
                        <p class="text-xs text-slate-400 truncate">${win.windowTitle || 'No title'}</p>
                    </div>
                `;
            });
        } else {
            html = '<p class="text-slate-500 text-sm">No active windows</p>';
        }
        $('#windowsList').html(html);
    }).fail(function() {
        $('#activeWindowsCount').text('0');
        $('#windowsList').html('<p class="text-slate-500 text-sm">Tracking agent offline</p>');
    });
}

// Fetch browser sessions
function fetchBrowserSessions() {
    $.get(`${API_BASE}/browser-sessions`, function(data) {
        $('#browserSessionsCount').text(data.length || 0);
        
        let html = '';
        if (data && data.length > 0) {
            data.forEach(function(session) {
                html += `
                    <div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                        <div class="flex items-center justify-between mb-2">
                            <p class="font-semibold truncate">${session.browser || 'Unknown'}</p>
                            <span class="text-xs text-slate-400">${formatTime(session.durationSeconds || 0)}</span>
                        </div>
                        <p class="text-xs text-slate-400 truncate">${session.domain || session.pageTitle || 'No URL'}</p>
                    </div>
                `;
            });
        } else {
            html = '<p class="text-slate-500 text-sm">No active browser sessions</p>';
        }
        $('#browserSessionsList').html(html);
    }).fail(function() {
        $('#browserSessionsCount').text('0');
        $('#browserSessionsList').html('<p class="text-slate-500 text-sm">Tracking agent offline</p>');
    });
}

// Fetch apps history
function fetchAppsHistory() {
    $.get(`${API_BASE}/apps-history`, function(data) {
        $('#appsHistoryCount').text(data.length || 0);
        
        let html = '';
        if (data && data.length > 0) {
            data.forEach(function(app) {
                html += `
                    <tr class="hover:bg-slate-800/50 transition-colors">
                        <td class="p-4 font-medium">${app.processName || 'Unknown'}</td>
                        <td class="p-4">${app.displayName || '--'}</td>
                        <td class="p-4 text-emerald-400">${formatTime(app.foregroundSeconds || 0)}</td>
                        <td class="p-4 text-blue-400">${formatTime(app.totalSeconds || 0)}</td>
                    </tr>
                `;
            });
        } else {
            html = '<tr><td colspan="4" class="p-4 text-center text-slate-500">No applications tracked</td></tr>';
        }
        $('#appsHistoryTable').html(html);
    }).fail(function() {
        $('#appsHistoryCount').text('0');
        $('#appsHistoryTable').html('<tr><td colspan="4" class="p-4 text-center text-slate-500">Tracking agent offline</td></tr>');
    });
}

// Fetch browser domain stats
function fetchBrowserDomainStats() {
    $.get(`${API_BASE}/browser-domain-stats`, function(data) {
        let html = '';
        if (data && data.length > 0) {
            data.forEach(function(stat) {
                html += `
                    <div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                        <div class="flex items-center justify-between mb-2">
                            <p class="font-semibold truncate">${stat.domain || 'Unknown'}</p>
                            <span class="text-xs text-slate-400">${stat.visitsToday || 0} visits</span>
                        </div>
                        <p class="text-xs text-rose-400">${formatTime(stat.secondsThisRun || 0)}</p>
                    </div>
                `;
            });
        } else {
            html = '<p class="text-slate-500 text-sm col-span-full">No domain statistics available</p>';
        }
        $('#domainStatsGrid').html(html);
    }).fail(function() {
        $('#domainStatsGrid').html('<p class="text-slate-500 text-sm col-span-full">Tracking agent offline</p>');
    });
}

// Fetch file history
function fetchFileHistory() {
    $.get(`${API_BASE}/file-history`, function(data) {
        $('#fileActivitiesCount').text(data.length || 0);
        
        let html = '';
        if (data && data.length > 0) {
            data.slice(0, 20).forEach(function(file) {
                const actionColors = {
                    'opened': 'bg-blue-500/10 text-blue-400',
                    'created': 'bg-emerald-500/10 text-emerald-400',
                    'modified': 'bg-amber-500/10 text-amber-400',
                    'deleted': 'bg-rose-500/10 text-rose-400',
                    'downloaded': 'bg-purple-500/10 text-purple-400'
                };
                const color = actionColors[file.type] || 'bg-slate-500/10 text-slate-400';
                
                html += `
                    <div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 bg-gradient-to-br from-amber-500 to-orange-500 rounded-xl flex items-center justify-center">
                                    <i class="fa-solid fa-file text-white text-sm"></i>
                                </div>
                                <div>
                                    <p class="font-semibold">${file.fileName || 'Unknown'}</p>
                                    <p class="text-xs text-slate-400">${file.folder || 'No path'}</p>
                                </div>
                            </div>
                            <span class="px-3 py-1 ${color} rounded-full text-xs font-medium capitalize">${file.type || 'unknown'}</span>
                        </div>
                        <p class="text-xs text-slate-500">${file.timeUtc ? new Date(file.timeUtc).toLocaleString() : '--'}</p>
                    </div>
                `;
            });
        } else {
            html = '<p class="text-slate-500 text-sm">No file activities recorded</p>';
        }
        $('#fileActivitiesList').html(html);
    }).fail(function() {
        $('#fileActivitiesCount').text('0');
        $('#fileActivitiesList').html('<p class="text-slate-500 text-sm">Tracking agent offline</p>');
    });
}

function refreshData() {
    if (!AGENT_ID) {
        $('#foregroundMessage').text('Veuillez sélectionner un agent pour voir les données en temps réel.');
        return;
    }

    // Fetch all tracking data in parallel
    $.get(`${API_BASE}/all?agent_id=${AGENT_ID}`, function(data) {
        // Process all responses
        if (data.health && !data.health.error) {
            $('#healthStatus').removeClass('bg-slate-700').addClass('bg-emerald-500/20 text-emerald-400').text('Online');
            $('#agentName').text(data.health.agentName || '--');
            $('#serverTime').text(data.health.serverUtc ? new Date(data.health.serverUtc).toLocaleString() : '--');
            $('#snapshotTime').text(data.health.snapshotLastUpdatedUtc ? new Date(data.health.snapshotLastUpdatedUtc).toLocaleString() : '--');
            $('#apiPort').text(data.health.apiPort || '--');
        } else {
            $('#healthStatus').removeClass('bg-emerald-500/20 text-emerald-400').addClass('bg-rose-500/20 text-rose-400').text('Agent Offline');
        }

        // Process foreground
        if (data.foreground && !data.foreground.error) {
            $('#foregroundMessage').text(data.foreground.message || 'No activity detected');
        } else {
            $('#foregroundMessage').text('Tracking agent offline - unable to fetch activity');
        }

        // Process windows
        if (data.windows && !data.windows.error && data.windows.length > 0) {
            $('#activeWindowsCount').text(data.windows.length || 0);
            let html = '';
            data.windows.forEach(function(win) {
                html += `<div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                    <div class="flex items-center justify-between mb-2">
                        <p class="font-semibold truncate">${win.displayName || win.processName || 'Unknown'}</p>
                        <span class="text-xs text-slate-400">${formatTime(win.seenSeconds || 0)}</span>
                    </div>
                    <p class="text-xs text-slate-400 truncate">${win.windowTitle || 'No title'}</p>
                </div>`;
            });
            $('#windowsList').html(html);
        } else {
            $('#activeWindowsCount').text('0');
            $('#windowsList').html('<p class="text-slate-500 text-sm">No active windows</p>');
        }

        // Process browser sessions
        if (data.browser_sessions && !data.browser_sessions.error && data.browser_sessions.length > 0) {
            $('#browserSessionsCount').text(data.browser_sessions.length || 0);
            let html = '';
            data.browser_sessions.forEach(function(session) {
                html += `<div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                    <div class="flex items-center justify-between mb-2">
                        <p class="font-semibold truncate">${session.browser || 'Unknown'}</p>
                        <span class="text-xs text-slate-400">${formatTime(session.durationSeconds || 0)}</span>
                    </div>
                    <p class="text-xs text-slate-400 truncate">${session.domain || session.pageTitle || 'No URL'}</p>
                </div>`;
            });
            $('#browserSessionsList').html(html);
        } else {
            $('#browserSessionsCount').text('0');
            $('#browserSessionsList').html('<p class="text-slate-500 text-sm">No active browser sessions</p>');
        }

        // Process apps history
        if (data.apps_history && !data.apps_history.error && data.apps_history.length > 0) {
            $('#appsHistoryCount').text(data.apps_history.length || 0);
            let html = '';
            data.apps_history.forEach(function(app) {
                html += `<tr class="hover:bg-slate-800/50 transition-colors">
                    <td class="p-4 font-medium">${app.processName || 'Unknown'}</td>
                    <td class="p-4">${app.displayName || '--'}</td>
                    <td class="p-4 text-emerald-400">${formatTime(app.foregroundSeconds || 0)}</td>
                    <td class="p-4 text-blue-400">${formatTime(app.totalSeconds || 0)}</td>
                </tr>`;
            });
            $('#appsHistoryTable').html(html);
        } else {
            $('#appsHistoryCount').text('0');
            $('#appsHistoryTable').html('<tr><td colspan="4" class="p-4 text-center text-slate-500">No applications tracked</td></tr>');
        }

        // Process domain stats
        if (data.browser_domain_stats && !data.browser_domain_stats.error && data.browser_domain_stats.length > 0) {
            let html = '';
            data.browser_domain_stats.forEach(function(stat) {
                html += `<div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                    <div class="flex items-center justify-between mb-2">
                        <p class="font-semibold truncate">${stat.domain || 'Unknown'}</p>
                        <span class="text-xs text-slate-400">${stat.visitsToday || 0} visits</span>
                    </div>
                    <p class="text-xs text-rose-400">${formatTime(stat.secondsThisRun || 0)}</p>
                </div>`;
            });
            $('#domainStatsGrid').html(html);
        } else {
            $('#domainStatsGrid').html('<p class="text-slate-500 text-sm col-span-full">No domain statistics available</p>');
        }

        // Process file history
        if (data.file_history && !data.file_history.error && data.file_history.length > 0) {
            $('#fileActivitiesCount').text(data.file_history.length || 0);
            let html = '';
            const actionColors = {
                'opened': 'bg-blue-500/10 text-blue-400',
                'created': 'bg-emerald-500/10 text-emerald-400',
                'modified': 'bg-amber-500/10 text-amber-400',
                'deleted': 'bg-rose-500/10 text-rose-400',
                'downloaded': 'bg-purple-500/10 text-purple-400'
            };
            data.file_history.slice(0, 20).forEach(function(file) {
                const color = actionColors[file.type] || 'bg-slate-500/10 text-slate-400';
                html += `<div class="bg-slate-800/50 rounded-xl p-4 hover:bg-slate-800 transition-colors">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 bg-gradient-to-br from-amber-500 to-orange-500 rounded-xl flex items-center justify-center">
                                <i class="fa-solid fa-file text-white text-sm"></i>
                            </div>
                            <div>
                                <p class="font-semibold truncate text-sm">${file.fileName || 'Unknown'}</p>
                                <p class="text-xs text-slate-400 truncate">${file.filePath || '--'}</p>
                            </div>
                        </div>
                        <span class="${color} text-xs px-2 py-1 rounded-full capitalize">${file.type || 'unknown'}</span>
                    </div>
                </div>`;
            });
            $('#fileActivitiesList').html(html);
        } else {
            $('#fileActivitiesCount').text('0');
            $('#fileActivitiesList').html('<p class="text-slate-500 text-sm">No file activities</p>');
        }
    }).fail(function() {
        $('#healthStatus').removeClass('bg-emerald-500/20 text-emerald-400').addClass('bg-rose-500/20 text-rose-400').text('Agent Offline');
        $('#fileActivitiesList').html('<p class="text-slate-500 text-sm">Unable to fetch tracking data</p>');
    });
    
    $('#lastUpdate').text('Last update: ' + new Date().toLocaleTimeString());
}

// Initialize
$(document).ready(function() {
    initPusher();
    refreshData();
    
    // Auto-refresh every 2 seconds
    setInterval(refreshData, 2000);
});
</script>

@include('tracking.partials.agent-modal')
</body>
</html>
