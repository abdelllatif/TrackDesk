<!DOCTYPE html>
<html lang="fr" class="dark">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="/logo.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daily Usage History - TrackDesk</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap');
        
        .tail-container { font-family: 'Inter', system_ui, sans-serif; }
        .logo-font { font-family: 'Space Grotesk', sans-serif; }

        .glass-card {
            background: rgba(30, 41, 59, 0.8);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(148, 163, 184, 0.1);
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
                <a href="/tracking/realtime" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-800 rounded-2xl text-slate-300 transition-colors">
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
                <a href="/tracking/daily-usage" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 text-white rounded-2xl shadow-lg shadow-violet-500/20">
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
            <h1 class="text-2xl font-bold">Daily Usage History</h1>
            
            <div class="flex items-center gap-4">
                <div class="bg-slate-800 rounded-3xl px-4 py-2 flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-filter"></i>
                    <select id="agentFilter" class="bg-transparent outline-none" onchange="fetchDailyUsageHistory()">
                        <option value="">Tous les agents</option>
                        @foreach(\App\Models\Agency::orderBy('agent_name')->get() as $agency)
                            <option value="{{ $agency->agent_id }}">{{ $agency->agent_name }}</option>
                        @endforeach
                    </select>
                </div>
                <button onclick="exportData()" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 rounded-xl transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-download"></i>
                    <span class="text-sm">Export</span>
                </button>
            </div>
        </div>

        <div class="p-8">
            <!-- Summary Stats -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="glass-card rounded-3xl p-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-violet-500 to-purple-500 rounded-2xl flex items-center justify-center shadow-lg shadow-violet-500/20">
                            <i class="fa-solid fa-clock text-white text-xl"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold" id="totalDays">0</p>
                            <p class="text-sm text-slate-400">Total Days Tracked</p>
                        </div>
                    </div>
                </div>
                <div class="glass-card rounded-3xl p-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-emerald-500 to-teal-500 rounded-2xl flex items-center justify-center shadow-lg shadow-emerald-500/20">
                            <i class="fa-solid fa-hourglass-half text-white text-xl"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold" id="totalUsage">00:00:00</p>
                            <p class="text-sm text-slate-400">Total Usage Time</p>
                        </div>
                    </div>
                </div>
                <div class="glass-card rounded-3xl p-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-cyan-500 rounded-2xl flex items-center justify-center shadow-lg shadow-blue-500/20">
                            <i class="fa-solid fa-file text-white text-xl"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold" id="totalFiles">0</p>
                            <p class="text-sm text-slate-400">Total File Activities</p>
                        </div>
                    </div>
                </div>
                <div class="glass-card rounded-3xl p-6">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 bg-gradient-to-br from-amber-500 to-orange-500 rounded-2xl flex items-center justify-center shadow-lg shadow-amber-500/20">
                            <i class="fa-solid fa-globe text-white text-xl"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold" id="avgDailyUsage">00:00:00</p>
                            <p class="text-sm text-slate-400">Avg Daily Usage</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daily Usage Table -->
            <div class="glass-card rounded-3xl overflow-hidden">
                <div class="p-6 border-b border-slate-700">
                    <h2 class="text-lg font-semibold">Daily Usage Records</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-slate-950">
                            <tr class="text-slate-400 text-sm border-b border-slate-700">
                                <th class="text-left p-6 font-medium">Date</th>
                                <th class="text-left p-6 font-medium">Total Usage</th>
                                <th class="text-left p-6 font-medium">Files Opened</th>
                                <th class="text-left p-6 font-medium">Files Created</th>
                                <th class="text-left p-6 font-medium">Files Modified</th>
                                <th class="text-left p-6 font-medium">Files Deleted</th>
                                <th class="text-left p-6 font-medium">Files Downloaded</th>
                                <th class="text-left p-6 font-medium">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="dailyUsageTable" class="divide-y divide-slate-800 text-sm">
                            <tr>
                                <td colspan="8" class="p-6 text-center text-slate-500">Loading daily usage data...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Detail Modal -->
            <div id="detailModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50">
                <div class="glass-card rounded-3xl p-8 max-w-4xl w-full mx-4 max-h-[90vh] overflow-y-auto scrollbar-thin">
                    <div class="flex items-center justify-between mb-6">
                        <h2 class="text-2xl font-bold" id="modalDate">Date Details</h2>
                        <button onclick="closeModal()" class="w-10 h-10 bg-slate-800 hover:bg-slate-700 rounded-xl transition-colors flex items-center justify-center">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    
                    <div id="modalContent" class="space-y-6">
                        <!-- Content will be loaded dynamically -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const API_BASE = '/api/tracking';

// Format seconds to HH:MM:SS
function formatTime(seconds) {
    if (!seconds) return '00:00:00';
    const hours = Math.floor(seconds / 3600);
    const minutes = Math.floor((seconds % 3600) / 60);
    const secs = Math.floor(seconds % 60);
    return `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
}

// Fetch daily usage history
function fetchDailyUsageHistory() {
    const agentId = $('#agentFilter').val();
    $.get(`${API_BASE}/daily-usage-history`, { agent_id: agentId }, function(data) {
        let totalSeconds = 0;
        let totalFiles = 0;
        
        let html = '';
        if (data && data.length > 0) {
            data.forEach(function(day) {
                totalSeconds += parseFloat(day.total_usage_seconds || 0);
                totalFiles += (parseInt(day.files_opened || 0) + parseInt(day.files_created || 0) + 
                              parseInt(day.files_modified || 0) + parseInt(day.files_deleted || 0) + 
                              parseInt(day.files_downloaded || 0));
                
                html += `
                    <tr class="hover:bg-slate-800/50 transition-colors">
                        <td class="p-6 font-medium">${day.tracking_date ? new Date(day.tracking_date).toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) : '--'}</td>
                        <td class="p-6 text-violet-400 font-semibold">${formatTime(day.total_usage_seconds)}</td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-blue-500/10 rounded-lg flex items-center justify-center">
                                    <i class="fa-solid fa-folder-open text-blue-400 text-sm"></i>
                                </div>
                                <span>${day.files_opened || 0}</span>
                            </div>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-emerald-500/10 rounded-lg flex items-center justify-center">
                                    <i class="fa-solid fa-plus text-emerald-400 text-sm"></i>
                                </div>
                                <span>${day.files_created || 0}</span>
                            </div>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-amber-500/10 rounded-lg flex items-center justify-center">
                                    <i class="fa-solid fa-pen text-amber-400 text-sm"></i>
                                </div>
                                <span>${day.files_modified || 0}</span>
                            </div>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-rose-500/10 rounded-lg flex items-center justify-center">
                                    <i class="fa-solid fa-trash text-rose-400 text-sm"></i>
                                </div>
                                <span>${day.files_deleted || 0}</span>
                            </div>
                        </td>
                        <td class="p-6">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 bg-purple-500/10 rounded-lg flex items-center justify-center">
                                    <i class="fa-solid fa-download text-purple-400 text-sm"></i>
                                </div>
                                <span>${day.files_downloaded || 0}</span>
                            </div>
                        </td>
                        <td class="p-6">
                            <button onclick="showDetails('${day.id}')" class="px-4 py-2 bg-violet-600 hover:bg-violet-700 rounded-xl transition-colors text-sm">
                                View Details
                            </button>
                        </td>
                    </tr>
                `;
            });
        } else {
            html = '<tr><td colspan="8" class="p-6 text-center text-slate-500">No daily usage data available</td></tr>';
        }
        
        $('#dailyUsageTable').html(html);
        $('#totalDays').text(data.length || 0);
        $('#totalUsage').text(formatTime(totalSeconds));
        $('#totalFiles').text(totalFiles);
        $('#avgDailyUsage').text(data.length > 0 ? formatTime(totalSeconds / data.length) : '00:00:00');
    });
}

// Show details modal
function showDetails(id) {
    $.get(`${API_BASE}/daily-usage-history`, function(data) {
        const day = data.find(d => d.id == id);
        if (!day) return;
        
        $('#modalDate').text(day.tracking_date ? new Date(day.tracking_date).toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) : 'Date Details');
        
        let content = `
            <div class="grid grid-cols-2 gap-6">
                <div class="bg-slate-800/50 rounded-2xl p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-clock text-violet-400"></i>
                        Usage Summary
                    </h3>
                    <p class="text-3xl font-bold text-violet-400 mb-2">${formatTime(day.total_usage_seconds)}</p>
                    <p class="text-sm text-slate-400">Total Usage Time</p>
                </div>
                <div class="bg-slate-800/50 rounded-2xl p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-file text-amber-400"></i>
                        File Activities
                    </h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-2xl font-bold text-blue-400">${day.files_opened || 0}</p>
                            <p class="text-xs text-slate-400">Opened</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-emerald-400">${day.files_created || 0}</p>
                            <p class="text-xs text-slate-400">Created</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-amber-400">${day.files_modified || 0}</p>
                            <p class="text-xs text-slate-400">Modified</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-rose-400">${day.files_deleted || 0}</p>
                            <p class="text-xs text-slate-400">Deleted</p>
                        </div>
                    </div>
                </div>
            </div>
        `;
        
        if (day.application_usage && Object.keys(day.application_usage).length > 0) {
            content += `
                <div class="bg-slate-800/50 rounded-2xl p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-desktop text-emerald-400"></i>
                        Application Usage
                    </h3>
                    <div class="space-y-3">
            `;
            
            Object.entries(day.application_usage).forEach(([app, time]) => {
                content += `
                    <div class="flex items-center justify-between p-3 bg-slate-900/50 rounded-xl">
                        <span class="font-medium">${app}</span>
                        <span class="text-emerald-400">${formatTime(time)}</span>
                    </div>
                `;
            });
            
            content += `</div></div>`;
        }
        
        if (day.browser_usage && Object.keys(day.browser_usage).length > 0) {
            content += `
                <div class="bg-slate-800/50 rounded-2xl p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-globe text-purple-400"></i>
                        Browser Usage
                    </h3>
                    <div class="space-y-3">
            `;
            
            Object.entries(day.browser_usage).forEach(([browser, time]) => {
                content += `
                    <div class="flex items-center justify-between p-3 bg-slate-900/50 rounded-xl">
                        <span class="font-medium">${browser}</span>
                        <span class="text-purple-400">${formatTime(time)}</span>
                    </div>
                `;
            });
            
            content += `</div></div>`;
        }
        
        if (day.domain_stats && Object.keys(day.domain_stats).length > 0) {
            content += `
                <div class="bg-slate-800/50 rounded-2xl p-6">
                    <h3 class="text-lg font-semibold mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-rose-400"></i>
                        Top Domains
                    </h3>
                    <div class="space-y-3">
            `;
            
            Object.entries(day.domain_stats).slice(0, 10).forEach(([domain, stats]) => {
                const time = typeof stats === 'object' ? stats.secondsThisRun : stats;
                content += `
                    <div class="flex items-center justify-between p-3 bg-slate-900/50 rounded-xl">
                        <span class="font-medium">${domain}</span>
                        <span class="text-rose-400">${formatTime(time)}</span>
                    </div>
                `;
            });
            
            content += `</div></div>`;
        }
        
        $('#modalContent').html(content);
        $('#detailModal').removeClass('hidden').addClass('flex');
    });
}

// Close modal
function closeModal() {
    $('#detailModal').removeClass('flex').addClass('hidden');
}

// Export data
function exportData() {
    $.get(`${API_BASE}/daily-usage-history`, function(data) {
        const csvContent = "data:text/csv;charset=utf-8," 
            + "Date,Total Usage (seconds),Files Opened,Files Created,Files Modified,Files Deleted,Files Downloaded\n"
            + data.map(e => `${e.tracking_date},${e.total_usage_seconds},${e.files_opened},${e.files_created},${e.files_modified},${e.files_deleted},${e.files_downloaded}`).join("\n");
        
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "daily_usage_history.csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });
}

// Initialize
$(document).ready(function() {
    fetchDailyUsageHistory();
});
</script>

@include('tracking.partials.agent-modal')
</body>
</html>
