<!DOCTYPE html>
<html lang="fr" class="dark">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="/logo.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Agents Real-Time - AgentTrack</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600&display=swap');
        
        .tail-container { font-family: 'Inter', system_ui, sans-serif; }
        .logo-font { font-family: 'Space Grotesk', sans-serif; }

        .gradient-bg {
            background: linear-gradient(135deg, #0f172a 0%, #1e2937 100%);
        }
        .card-hover {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .card-hover:hover {
            transform: translateY(-4px);
        }
    </style>
</head>
<body class="tail-container bg-slate-950 text-slate-200 min-h-screen">

<div class="flex h-screen overflow-hidden">
    <!-- Sidebar -->
    <div class="w-72 bg-slate-900 border-r border-slate-800 flex flex-col">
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
                <a href="/tracking/agents-realtime" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 text-white rounded-2xl shadow-lg shadow-violet-500/20">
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
    <div class="flex-1 flex flex-col overflow-auto">
        <div class="h-16 bg-slate-900 border-b border-slate-800 px-8 flex items-center justify-between">
            <h1 class="text-2xl font-semibold">Agents Real-Time</h1>
            
            <div class="flex items-center gap-4">
                <div class="bg-slate-800 rounded-3xl px-4 py-2 flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-search text-slate-400"></i>
                    <input type="text" id="searchInput" placeholder="Rechercher par nom..." class="bg-transparent outline-none w-48 text-slate-200 placeholder-slate-500" oninput="filterByName()">
                </div>
                <div class="bg-slate-800 rounded-3xl px-4 py-2 flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-filter"></i>
                    <select id="agentFilter" class="bg-transparent outline-none" onchange="filterByAgent()">
                        <option value="">Tous les agents</option>
                        @foreach($agencies as $agency)
                            <option value="{{ $agency->agent_id }}">{{ $agency->agent_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="p-8">
            <div class="bg-slate-900 rounded-3xl overflow-hidden border border-slate-700 shadow-2xl">
                <div class="p-6 border-b border-slate-700 flex justify-between items-center bg-slate-900/50 backdrop-blur-xl">
                    <h2 class="text-lg font-semibold flex items-center gap-2">
                        <i class="fa-solid fa-circle-dot text-violet-500 animate-pulse"></i>
                        Live Agent Activity
                    </h2>
                    <div class="text-xs text-slate-500 font-mono" id="lastSyncTime">
                        Last update: Just now
                    </div>
                </div>
                <table class="w-full" id="agentsTable">
                    <thead class="bg-slate-950/50">
                        <tr class="text-slate-400 text-xs uppercase tracking-wider border-b border-slate-800">
                            <th class="text-left p-6 font-semibold">Status</th>
                            <th class="text-left p-6 font-semibold">Agent & Machine</th>
                            <th class="text-left p-6 font-semibold">Current App</th>
                            <th class="text-left p-6 font-semibold">Title/Activity</th>
                            <th class="text-left p-6 font-semibold">Started At</th>
                            <th class="text-left p-6 font-semibold">Duration</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800/50 text-sm" id="agentsTableBody">
                        @forelse($agentActivities as $activity)
                        <tr class="hover:bg-slate-800/40 transition-all duration-200 agent-row" data-agent-id="{{ $activity['agent_id'] }}">
                            <td class="p-6">
                                <div class="flex items-center gap-2">
                                    @if($activity['status'] === 'online')
                                        <div class="relative flex h-3 w-3">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                                        </div>
                                        <span class="text-emerald-400 font-medium text-xs uppercase tracking-widest">Online</span>
                                    @else
                                        <span class="h-3 w-3 rounded-full bg-slate-600"></span>
                                        <span class="text-slate-500 font-medium text-xs uppercase tracking-widest">Offline</span>
                                    @endif
                                </div>
                            </td>
                            <td class="p-6">
                                <div class="flex flex-col">
                                    <span class="font-bold text-slate-100">{{ $activity['agent_name'] }}</span>
                                    <span class="text-xs text-slate-500 font-mono">{{ $activity['machine_id'] ?: 'Unknown PC' }}</span>
                                </div>
                            </td>
                            <td class="p-6">
                                @if($activity['activity_type'])
                                    <span class="px-3 py-1 bg-slate-800/50 border border-slate-700 rounded-full text-xs text-slate-300 font-medium">
                                        {{ $activity['activity_type'] }}
                                    </span>
                                @else
                                    <span class="text-slate-600 italic">Idle</span>
                                @endif
                            </td>
                            <td class="p-6">
                                <div class="max-w-xs truncate font-medium text-slate-300" title="{{ $activity['current_activity'] }}">
                                    {{ $activity['current_activity'] ?? 'No activity detected' }}
                                </div>
                            </td>
                            <td class="p-6 text-slate-400 font-mono text-xs">
                                {{ $activity['started_at'] ? \Carbon\Carbon::parse($activity['started_at'])->format('H:i:s') : '--:--:--' }}
                            </td>
                            <td class="p-6">
                                <span class="font-mono text-emerald-400 bg-emerald-500/10 px-2 py-1 rounded text-xs duration-counter" data-seconds="{{ $activity['duration_seconds'] ?? 0 }}">
                                    {{ gmdate('H:i:s', floor($activity['duration_seconds'] ?? 0)) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="p-12 text-center text-slate-500">
                                <div class="flex flex-col items-center gap-3">
                                    <i class="fa-solid fa-users-slash text-4xl opacity-20"></i>
                                    <span>Aucun agent connecté pour le moment.</span>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://js.pusher.com/8.0/pusher.min.js"></script>
<script>
// Real-time Durations
setInterval(() => {
    document.querySelectorAll('.duration-counter').forEach(el => {
        let seconds = parseFloat(el.dataset.seconds);
        // Only increment if the agent is online (we can check the row)
        const row = el.closest('tr');
        const isOnline = row.querySelector('.text-emerald-400');
        if (isOnline) {
            seconds += 1;
            el.dataset.seconds = seconds;
            el.textContent = formatDuration(seconds);
        }
    });
}, 1000);

function formatDuration(sec) {
    const hours = Math.floor(sec / 3600);
    const minutes = Math.floor((sec % 3600) / 60);
    const seconds = Math.floor(sec % 60);
    return [hours, minutes, seconds].map(v => v < 10 ? "0" + v : v).join(":");
}

// Pusher Real-time
const pusher = new Pusher('{{ env('PUSHER_APP_KEY') }}', {
    cluster: '{{ env('PUSHER_APP_CLUSTER') }}',
    forceTLS: true
});

const channel = pusher.subscribe('tracking-updates');
channel.bind('update', function(data) {
    console.log('Real-time update received:', data);
    document.getElementById('lastSyncTime').textContent = 'Last update: ' + new Date().toLocaleTimeString();
    
    // Check if we should reload or update DOM
    // For now, let's update the specific row if it exists, or reload if it's a major change
    const row = document.querySelector(`.agent-row[data-agent-id="${data.agent_id}"]`);
    if (row) {
        // Update activity title
        const titleEl = row.querySelector('.max-w-xs');
        if (titleEl && data.message) {
            titleEl.textContent = data.message;
            titleEl.title = data.message;
        }

        // Update status to Online
        const statusCell = row.querySelector('td:first-child .flex');
        if (statusCell && !statusCell.querySelector('.text-emerald-400')) {
            statusCell.innerHTML = `
                <div class="relative flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                </div>
                <span class="text-emerald-400 font-medium text-xs uppercase tracking-widest">Online</span>
            `;
        }

        // If it's a sync event, we might want to refresh the whole row data from API to be sure
        // but for now, simple DOM update is enough for "Wow" effect.
    } else {
        // New agent or row not found -> Reload
        window.location.reload();
    }
});

function filterByAgent() {
    const agentId = document.getElementById('agentFilter').value;
    const url = new URL(window.location.href);
    if (agentId) {
        url.searchParams.set('agent_id', agentId);
    } else {
        url.searchParams.delete('agent_id');
    }
    window.location.href = url.toString();
}

function filterByName() {
    const searchVal = document.getElementById('searchInput').value.toLowerCase();
    const rows = document.querySelectorAll('#agentsTableBody tr.agent-row');
    
    rows.forEach(row => {
        const nameText = row.querySelector('td:nth-child(2)').textContent.toLowerCase();
        if (nameText.includes(searchVal)) {
            row.classList.remove('hidden');
        } else {
            row.classList.add('hidden');
        }
    });
}
</script>

@include('tracking.partials.agent-modal')
</body>
</html>
