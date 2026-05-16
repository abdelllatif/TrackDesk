<!DOCTYPE html>
<html lang="fr" class="dark">
<head>
    <meta charset="UTF-8">
    <link rel="icon" type="image/x-icon" href="/logo.ico">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tracking List - AgentTrack</title>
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
                <a href="/tracking" class="flex items-center gap-3 px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 text-white rounded-2xl shadow-lg shadow-violet-500/20">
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
            <h1 class="text-2xl font-semibold">Tracking List</h1>
            
            <div class="flex items-center gap-4">
                <div class="bg-slate-800 rounded-3xl px-4 py-2 flex items-center gap-2 text-sm">
                    <i class="fa-solid fa-filter"></i>
                    <select id="filter" class="bg-transparent outline-none">
                        <option value="all">Tous les agents</option>
                        <option value="online">En ligne seulement</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Application Tracking Card -->
                <a href="/tracking/applications" class="card-hover bg-slate-900 rounded-3xl p-6 border border-slate-700 hover:border-blue-500 cursor-pointer">
                    <div class="w-14 h-14 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fa-solid fa-desktop text-white text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Application Tracking</h3>
                    <p class="text-sm text-slate-400 mb-4">Opened applications, active apps, usage duration per day</p>
                    <div class="flex items-center text-blue-400 text-sm font-medium">
                        <span>Voir détails</span>
                        <i class="fa-solid fa-arrow-right ml-2"></i>
                    </div>
                </a>

                <!-- Active Window Tracking Card -->
                <a href="/tracking/windows" class="card-hover bg-slate-900 rounded-3xl p-6 border border-slate-700 hover:border-purple-500 cursor-pointer">
                    <div class="w-14 h-14 bg-gradient-to-br from-purple-500 to-purple-600 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fa-solid fa-window-maximize text-white text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Active Window Tracking</h3>
                    <p class="text-sm text-slate-400 mb-4">Current active window, title, URL, time spent per window</p>
                    <div class="flex items-center text-purple-400 text-sm font-medium">
                        <span>Voir détails</span>
                        <i class="fa-solid fa-arrow-right ml-2"></i>
                    </div>
                </a>

                <!-- Browser Tracking Card -->
                <a href="/tracking/browsers" class="card-hover bg-slate-900 rounded-3xl p-6 border border-slate-700 hover:border-cyan-500 cursor-pointer">
                    <div class="w-14 h-14 bg-gradient-to-br from-cyan-500 to-cyan-600 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fa-solid fa-globe text-white text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Browser Tracking</h3>
                    <p class="text-sm text-slate-400 mb-4">Opened websites, URL history, time spent per domain</p>
                    <div class="flex items-center text-cyan-400 text-sm font-medium">
                        <span>Voir détails</span>
                        <i class="fa-solid fa-arrow-right ml-2"></i>
                    </div>
                </a>

                <!-- File Tracking Card -->
                <a href="/tracking/files" class="card-hover bg-slate-900 rounded-3xl p-6 border border-slate-700 hover:border-amber-500 cursor-pointer">
                    <div class="w-14 h-14 bg-gradient-to-br from-amber-500 to-amber-600 rounded-2xl flex items-center justify-center mb-4">
                        <i class="fa-solid fa-file-lines text-white text-2xl"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">File Tracking</h3>
                    <p class="text-sm text-slate-400 mb-4">Files opened, created, modified, deleted, downloaded</p>
                    <div class="flex items-center text-amber-400 text-sm font-medium">
                        <span>Voir détails</span>
                        <i class="fa-solid fa-arrow-right ml-2"></i>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Agent Registration Modal -->
<div id="agentModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50">
    <div class="bg-slate-900 rounded-3xl p-8 max-w-md w-full mx-4 border border-slate-700">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-2xl font-bold">Ajouter un Agent</h2>
            <button onclick="closeAgentModal()" class="w-10 h-10 bg-slate-800 hover:bg-slate-700 rounded-xl transition-colors flex items-center justify-center">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        
        <form id="agentForm" onsubmit="submitAgentForm(event)">
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium mb-2">Agent ID</label>
                    <input type="text" name="agent_id" required class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl focus:outline-none focus:border-violet-500" placeholder="AG-DEMO-001">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2">Agent Name</label>
                    <input type="text" name="agent_name" required class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl focus:outline-none focus:border-violet-500" placeholder="Agence Demo">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-2">Password</label>
                    <input type="password" name="password" required minlength="8" class="w-full px-4 py-3 bg-slate-800 border border-slate-700 rounded-xl focus:outline-none focus:border-violet-500" placeholder="••••••••">
                </div>
                <button type="submit" class="w-full px-4 py-3 bg-gradient-to-r from-violet-600 to-purple-600 hover:from-violet-700 hover:to-purple-700 text-white rounded-xl transition-colors font-medium">
                    Créer l'Agent
                </button>
            </div>
        </form>
        <div id="agentMessage" class="mt-4 text-center hidden"></div>
    </div>
</div>

<script>
function openAgentModal() {
    document.getElementById('agentModal').classList.remove('hidden');
    document.getElementById('agentModal').classList.add('flex');
}

function closeAgentModal() {
    document.getElementById('agentModal').classList.add('hidden');
    document.getElementById('agentModal').classList.remove('flex');
    document.getElementById('agentForm').reset();
    document.getElementById('agentMessage').classList.add('hidden');
}

function submitAgentForm(event) {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    const data = Object.fromEntries(formData);
    
    fetch('/agency/register', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        const messageDiv = document.getElementById('agentMessage');
        messageDiv.classList.remove('hidden');
        if (result.agency) {
            messageDiv.innerHTML = '<p class="text-emerald-400">Agent créé avec succès!</p>';
            setTimeout(() => {
                closeAgentModal();
                location.reload();
            }, 1500);
        } else {
            messageDiv.innerHTML = '<p class="text-rose-400">Erreur lors de la création de l\'agent</p>';
        }
    })
    .catch(error => {
        const messageDiv = document.getElementById('agentMessage');
        messageDiv.classList.remove('hidden');
        messageDiv.innerHTML = '<p class="text-rose-400">Erreur: ' + error.message + '</p>';
    });
}
</script>

</body>
</html>
