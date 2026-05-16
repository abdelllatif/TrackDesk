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
