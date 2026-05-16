<!DOCTYPE html>
<html lang="fr" class="dark">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="/logo.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>File Tracking - AgentTrack</title>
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
                <a href="/tracking/files" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 text-white rounded-2xl shadow-lg shadow-violet-500/20">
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
            <h1 class="text-2xl font-semibold">File Tracking</h1>
            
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
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div class="bg-slate-900 rounded-2xl p-4 border border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-blue-500/10 rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-folder-open text-blue-400"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ $openedFiles }}</p>
                            <p class="text-xs text-slate-400">Opened</p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-900 rounded-2xl p-4 border border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-emerald-500/10 rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-plus text-emerald-400"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ $createdFiles }}</p>
                            <p class="text-xs text-slate-400">Created</p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-900 rounded-2xl p-4 border border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-amber-500/10 rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-pen text-amber-400"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ $modifiedFiles }}</p>
                            <p class="text-xs text-slate-400">Modified</p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-900 rounded-2xl p-4 border border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-red-500/10 rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-trash text-red-400"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ $deletedFiles }}</p>
                            <p class="text-xs text-slate-400">Deleted</p>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-900 rounded-2xl p-4 border border-slate-700">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 bg-purple-500/10 rounded-xl flex items-center justify-center">
                            <i class="fa-solid fa-download text-purple-400"></i>
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ $downloadedFiles }}</p>
                            <p class="text-xs text-slate-400">Downloaded</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Filter -->
            <div class="flex gap-2 mb-6">
                <button onclick="filterByAction('all')" id="action-all" class="px-6 py-2 bg-amber-600 text-white rounded-2xl font-medium transition">
                    All
                </button>
                <button onclick="filterByAction('opened')" id="action-opened" class="px-6 py-2 bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-2xl font-medium transition">
                    Opened
                </button>
                <button onclick="filterByAction('created')" id="action-created" class="px-6 py-2 bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-2xl font-medium transition">
                    Created
                </button>
                <button onclick="filterByAction('modified')" id="action-modified" class="px-6 py-2 bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-2xl font-medium transition">
                    Modified
                </button>
                <button onclick="filterByAction('deleted')" id="action-deleted" class="px-6 py-2 bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-2xl font-medium transition">
                    Deleted
                </button>
                <button onclick="filterByAction('downloaded')" id="action-downloaded" class="px-6 py-2 bg-slate-800 text-slate-300 hover:bg-slate-700 rounded-2xl font-medium transition">
                    Downloaded
                </button>
            </div>

            <!-- Files Table -->
            <div class="bg-slate-900 rounded-3xl overflow-hidden border border-slate-700">
                <div class="p-6 border-b border-slate-700">
                    <h2 class="text-lg font-semibold">File History</h2>
                </div>
                <table class="w-full">
                    <thead class="bg-slate-950">
                        <tr class="text-slate-400 text-sm border-b border-slate-700">
                            <th class="text-left p-6 font-medium">File Name</th>
                            <th class="text-left p-6 font-medium">Path</th>
                            <th class="text-left p-6 font-medium">Extension</th>
                            <th class="text-left p-6 font-medium">Action</th>
                            <th class="text-left p-6 font-medium">Application</th>
                            <th class="text-left p-6 font-medium">Agent</th>
                            <th class="text-left p-6 font-medium">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800 text-sm">
                        @forelse($files as $file)
                        <tr class="hover:bg-slate-800/70 transition-colors">
                            <td class="p-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl flex items-center justify-center">
                                        <i class="fa-solid fa-file text-white"></i>
                                    </div>
                                    <p class="font-semibold">{{ $file->file_name }}</p>
                                </div>
                            </td>
                            <td class="p-6">
                                <p class="text-slate-400 truncate max-w-xs">{{ $file->file_path }}</p>
                            </td>
                            <td class="p-6">
                                <span class="px-3 py-1 bg-slate-700 rounded-full text-xs">{{ $file->file_extension }}</span>
                            </td>
                            <td class="p-6">
                                @php
                                    $actionColors = [
                                        'opened' => 'bg-blue-500/10 text-blue-400',
                                        'created' => 'bg-emerald-500/10 text-emerald-400',
                                        'modified' => 'bg-amber-500/10 text-amber-400',
                                        'deleted' => 'bg-red-500/10 text-red-400',
                                        'downloaded' => 'bg-purple-500/10 text-purple-400',
                                    ];
                                    $color = $actionColors[$file->action] ?? 'bg-slate-500/10 text-slate-400';
                                @endphp
                                <span class="px-4 py-1.5 {{ $color }} rounded-3xl text-xs font-medium capitalize">
                                    {{ $file->action }}
                                </span>
                            </td>
                            <td class="p-6">{{ $file->application_used }}</td>
                            <td class="p-6">Agent #{{ $file->agent_id }}</td>
                            <td class="p-6">{{ $file->action_time ? $file->action_time->format('d/m H:i') : '-' }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="p-6 text-center text-slate-500">No file history available</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
                @if($files->hasPages())
                <div class="p-4 border-t border-slate-700 flex justify-center">
                    {{ $files->links() }}
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<script>
function filterByAgent() {
    const agentId = document.getElementById('agentFilter').value;
    const action = document.getElementById('action-all').classList.contains('bg-amber-600') ? 'all' : getCurrentAction();
    const url = new URL(window.location.href);
    if (agentId) {
        url.searchParams.set('agent_id', agentId);
    } else {
        url.searchParams.delete('agent_id');
    }
    if (action && action !== 'all') {
        url.searchParams.set('action', action);
    } else {
        url.searchParams.delete('action');
    }
    window.location.href = url.toString();
}

function filterByAction(action) {
    const agentId = document.getElementById('agentFilter').value;
    const url = new URL(window.location.href);
    
    // Reset all action buttons
    ['all', 'opened', 'created', 'modified', 'deleted', 'downloaded'].forEach(a => {
        document.getElementById('action-' + a).classList.remove('bg-amber-600', 'text-white');
        document.getElementById('action-' + a).classList.add('bg-slate-800', 'text-slate-300');
    });
    
    // Highlight selected action
    document.getElementById('action-' + action).classList.remove('bg-slate-800', 'text-slate-300');
    document.getElementById('action-' + action).classList.add('bg-amber-600', 'text-white');
    
    if (agentId) {
        url.searchParams.set('agent_id', agentId);
    } else {
        url.searchParams.delete('agent_id');
    }
    if (action && action !== 'all') {
        url.searchParams.set('action', action);
    } else {
        url.searchParams.delete('action');
    }
    window.location.href = url.toString();
}

function getCurrentAction() {
    if (document.getElementById('action-opened').classList.contains('bg-amber-600')) return 'opened';
    if (document.getElementById('action-created').classList.contains('bg-amber-600')) return 'created';
    if (document.getElementById('action-modified').classList.contains('bg-amber-600')) return 'modified';
    if (document.getElementById('action-deleted').classList.contains('bg-amber-600')) return 'deleted';
    if (document.getElementById('action-downloaded').classList.contains('bg-amber-600')) return 'downloaded';
    return 'all';
}

// Set initial action filter
@if($action && $action !== 'all')
filterByAction('{{ $action }}');
@endif

// Set agent filter if present in URL
@if($agentId)
document.getElementById('agentFilter').value = '{{ $agentId }}';
@endif
</script>

@include('tracking.partials.agent-modal')
</body>
</html>
