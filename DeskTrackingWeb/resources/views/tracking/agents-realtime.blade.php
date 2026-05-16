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
            <div class="bg-slate-900 rounded-3xl overflow-hidden border border-slate-700">
                <div class="p-6 border-b border-slate-700">
                    <h2 class="text-lg font-semibold">Real-Time Activity</h2>
                </div>
                <table class="w-full">
                    <thead class="bg-slate-950">
                        <tr class="text-slate-400 text-sm border-b border-slate-700">
                            <th class="text-left p-6 font-medium">Agent Name</th>
                            <th class="text-left p-6 font-medium">Current App</th>
                            <th class="text-left p-6 font-medium">Title/Activity</th>
                            <th class="text-left p-6 font-medium">Started At</th>
                            <th class="text-left p-6 font-medium">Duration</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800 text-sm">
                        @forelse($agentActivities as $activity)
                        <tr class="hover:bg-slate-800/70 transition-colors">
                            <td class="p-6 font-semibold">{{ $activity['agent_name'] }} ({{ $activity['agent_id'] }})</td>
                            <td class="p-6">
                                @if($activity['activity_type'])
                                    <span class="px-2 py-1 bg-slate-800 rounded text-slate-300">
                                        {{ $activity['activity_type'] }}
                                    </span>
                                @else
                                    <span class="text-slate-500">-</span>
                                @endif
                            </td>
                            <td class="p-6 font-medium">
                                {{ $activity['current_activity'] ?? 'Idle / No Activity' }}
                            </td>
                            <td class="p-6">
                                {{ $activity['started_at'] ? \Carbon\Carbon::parse($activity['started_at'])->format('H:i:s') : '-' }}
                            </td>
                            <td class="p-6 font-mono text-emerald-400">
                                {{ gmdate('H:i:s', $activity['duration_seconds'] ?? 0) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="p-6 text-center text-slate-500">No agents found</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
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
    const rows = document.querySelectorAll('tbody tr');
    let found = false;
    
    rows.forEach(row => {
        const nameCell = row.querySelector('td:first-child');
        if (nameCell && row.querySelector('td').colSpan === 1) { // Skip "No agents found" row
            const name = nameCell.textContent.toLowerCase();
            if (name.includes(searchVal)) {
                row.style.display = '';
                found = true;
            } else {
                row.style.display = 'none';
            }
        }
    });
    
    // Update URL without reloading
    const url = new URL(window.location.href);
    if (searchVal) {
        url.searchParams.set('search', searchVal);
    } else {
        url.searchParams.delete('search');
    }
    window.history.replaceState({}, '', url);
}

@if($agentId)
document.getElementById('agentFilter').value = '{{ $agentId }}';
@endif

let isSearchFocused = false;
document.getElementById('searchInput').addEventListener('focus', () => isSearchFocused = true);
document.getElementById('searchInput').addEventListener('blur', () => isSearchFocused = false);

// Restore search value from URL on load
const urlParams = new URLSearchParams(window.location.search);
const initialSearch = urlParams.get('search');
if (initialSearch) {
    document.getElementById('searchInput').value = initialSearch;
    filterByName();
}

// Auto-refresh the page every 5 seconds for real-time effect
setInterval(() => {
    if (!isSearchFocused) {
        window.location.reload();
    }
}, 5000);
</script>

@include('tracking.partials.agent-modal')
</body>
</html>
