<?php

namespace App\Services;

use App\Entities\AgencyEntity;
use App\Repositories\AgencyRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AgencyAuthService
{
    public function __construct(
        private AgencyRepository $agencies,
    ) {}

    public function register(string $agentId, string $agentName, string $password): AgencyEntity
    {
        $agency = $this->agencies->create($agentId, $agentName, $password);

        Auth::guard('agency')->login($agency);

        return $this->agencies->toEntity($agency);
    }

    public function login(string $agentName, string $password, bool $remember = false): AgencyEntity
    {
        if (! Auth::guard('agency')->attempt(['agent_name' => $agentName, 'password' => $password], $remember)) {
            throw ValidationException::withMessages([
                'agent_name' => __('Invalid credentials.'),
            ]);
        }

        /** @var \App\Models\Agency $agency */
        $agency = Auth::guard('agency')->user();

        return $this->agencies->toEntity($agency);
    }

    public function logout(): void
    {
        Auth::guard('agency')->logout();
    }
}
