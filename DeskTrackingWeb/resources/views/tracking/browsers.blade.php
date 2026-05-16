<!DOCTYPE html>
<html lang="fr" class="dark">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="/logo.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Browser Tracking - AgentTrack</title>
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
                <a href="/tracking/browsers" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 text-white rounded-2xl shadow-lg shadow-violet-500/20">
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
            <h1 class="text-2xl font-semibold">Browser Tracking</h1>
            
            <div class="flex items-center gap-4">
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
            <!-- Tabs -->
            <div class="flex gap-2 mb-6">
                <button onclick="showTab('active')" id="tab-active" class="px-6 py-2 bg-cyan-600 text-white rounded-2xl font-medium transition">
                    Active
                </button>
                <button onclick="showTab('historique')" id="tab-historique" class="px-6 py-2 bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-2xl font-medium transition">
                    Historique
                </button>
                <button onclick="showTab('domains')" id="tab-domains" class="px-6 py-2 bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-2xl font-medium transition">
                    Domain Usage
                </button>
            </div>

            <!-- Active Websites Section -->
            <div id="section-active" class="space-y-6">
                <div class="bg-slate-900 rounded-3xl overflow-hidden border border-slate-700">
                    <div class="p-6 border-b border-slate-700">
                        <h2 class="text-lg font-semibold">Currently Opened Websites</h2>
                    </div>
                    <table class="w-full">
                        <thead class="bg-slate-950">
                            <tr class="text-slate-400 text-sm border-b border-slate-700">
                                <th class="text-left p-6 font-medium">URL</th>
                                <th class="text-left p-6 font-medium">Domain</th>
                                <th class="text-left p-6 font-medium">Page Title</th>
                                <th class="text-left p-6 font-medium">Browser</th>
                                <th class="text-left p-6 font-medium">Agent</th>
                                <th class="text-left p-6 font-medium">Duration</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-sm">
                            @forelse($activeBrowsers as $browser)
                            <tr class="hover:bg-slate-800/70 transition-colors">
                                <td class="p-6">
                                    <p class="text-cyan-400 truncate max-w-xs">{{ $browser->url }}</p>
                                </td>
                                <td class="p-6 font-semibold">{{ $browser->domain }}</td>
                                <td class="p-6">{{ $browser->page_title }}</td>
                                <td class="p-6">{{ $browser->browser_name }}</td>
                                <td class="p-6">Agent #{{ $browser->agent_id }}</td>
                                <td class="p-6 font-mono">{{ gmdate('H:i:s', $browser->duration_seconds) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="p-6 text-center text-slate-500">No active websites</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Historique Section -->
            <div id="section-historique" class="space-y-6 hidden">
                <div class="bg-slate-900 rounded-3xl overflow-hidden border border-slate-700">
                    <div class="p-6 border-b border-slate-700">
                        <h2 class="text-lg font-semibold">URL History</h2>
                    </div>
                    <table class="w-full">
                        <thead class="bg-slate-950">
                            <tr class="text-slate-400 text-sm border-b border-slate-700">
                                <th class="text-left p-6 font-medium">URL</th>
                                <th class="text-left p-6 font-medium">Domain</th>
                                <th class="text-left p-6 font-medium">Page Title</th>
                                <th class="text-left p-6 font-medium">Browser</th>
                                <th class="text-left p-6 font-medium">Agent</th>
                                <th class="text-left p-6 font-medium">Visited At</th>
                                <th class="text-left p-6 font-medium">Duration</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-sm">
                            @forelse($historiqueBrowsers as $browser)
                            <tr class="hover:bg-slate-800/70 transition-colors">
                                <td class="p-6">
                                    <p class="text-cyan-400 truncate max-w-xs">{{ $browser->url }}</p>
                                </td>
                                <td class="p-6 font-semibold">{{ $browser->domain }}</td>
                                <td class="p-6">{{ $browser->page_title }}</td>
                                <td class="p-6">{{ $browser->browser_name }}</td>
                                <td class="p-6">Agent #{{ $browser->agent_id }}</td>
                                <td class="p-6">{{ $browser->visited_at ? $browser->visited_at->format('d/m H:i') : '-' }}</td>
                                <td class="p-6 font-mono">{{ gmdate('H:i:s', $browser->duration_seconds) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="p-6 text-center text-slate-500">No history available</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                    @if($historiqueBrowsers->hasPages())
                    <div class="p-4 border-t border-slate-700 flex justify-center">
                        {{ $historiqueBrowsers->links() }}
                    </div>
                    @endif
                </div>
            </div>

            <!-- Domain Usage Section -->
            <div id="section-domains" class="space-y-6 hidden">
                <div class="bg-slate-900 rounded-3xl overflow-hidden border border-slate-700">
                    <div class="p-6 border-b border-slate-700">
                        <h2 class="text-lg font-semibold">Time Spent per Website (Total per Domain)</h2>
                    </div>
                    <table class="w-full">
                        <thead class="bg-slate-950">
                            <tr class="text-slate-400 text-sm border-b border-slate-700">
                                <th class="text-left p-6 font-medium">Domain</th>
                                <th class="text-left p-6 font-medium">Total Duration</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-800 text-sm">
                            @forelse($domainUsage as $usage)
                            <tr class="hover:bg-slate-800/70 transition-colors">
                                <td class="p-6 font-semibold">{{ $usage->domain }}</td>
                                <td class="p-6 font-mono">{{ gmdate('H:i:s', $usage->total_duration) }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="2" class="p-6 text-center text-slate-500">No domain usage data available</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function showTab(tab) {
    document.getElementById('section-active').classList.add('hidden');
    document.getElementById('section-historique').classList.add('hidden');
    document.getElementById('section-domains').classList.add('hidden');
    
    document.getElementById('tab-active').classList.remove('bg-cyan-600', 'text-white');
    document.getElementById('tab-active').classList.add('bg-slate-800', 'text-slate-300');
    document.getElementById('tab-historique').classList.remove('bg-cyan-600', 'text-white');
    document.getElementById('tab-historique').classList.add('bg-slate-800', 'text-slate-300');
    document.getElementById('tab-domains').classList.remove('bg-cyan-600', 'text-white');
    document.getElementById('tab-domains').classList.add('bg-slate-800', 'text-slate-300');
    
    document.getElementById('section-' + tab).classList.remove('hidden');
    document.getElementById('tab-' + tab).classList.remove('bg-slate-800', 'text-slate-300');
    document.getElementById('tab-' + tab).classList.add('bg-cyan-600', 'text-white');
}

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

const urlParams = new URLSearchParams(window.location.search);
const tab = urlParams.get('tab') || 'active';
showTab(tab);

@if($agentId)
document.getElementById('agentFilter').value = '{{ $agentId }}';
@endif
</script>

@include('tracking.partials.agent-modal')
</body>
</html>
