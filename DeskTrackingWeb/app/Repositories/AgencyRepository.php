<?php

namespace App\Repositories;

use App\Entities\AgencyEntity;
use App\Models\Agency;

class AgencyRepository
{
    public function findByAgentName(string $agentName): ?Agency
    {
        return Agency::query()->where('agent_name', $agentName)->first();
    }

    public function create(string $agentId, string $agentName, string $plainPassword): Agency
    {
        $agency = new Agency;
        $agency->agent_id = $agentId;
        $agency->agent_name = $agentName;
        $agency->password = $plainPassword;
        $agency->save();

        return $agency;
    }

    public function toEntity(Agency $agency): AgencyEntity
    {
        return new AgencyEntity(
            id: (int) $agency->id,
            agentId: $agency->agent_id,
            agentName: $agency->agent_name,
        );
    }
}
