<?php

namespace App\Http\Controllers;

use App\Services\AgencyAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgencyAuthController extends Controller
{
    public function register(Request $request, AgencyAuthService $auth): JsonResponse
    {
        $data = $request->validate([
            'agent_id' => ['required', 'string', 'max:255', 'unique:agencies,agent_id'],
            'agent_name' => ['required', 'string', 'max:255', 'unique:agencies,agent_name'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $entity = $auth->register(
            $data['agent_id'],
            $data['agent_name'],
            $data['password'],
        );

        return response()->json([
            'agency' => [
                'id' => $entity->id,
                'agent_id' => $entity->agentId,
                'agent_name' => $entity->agentName,
            ],
        ], 201);
    }

    public function login(Request $request, AgencyAuthService $auth): JsonResponse
    {
        $data = $request->validate([
            'agent_name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $entity = $auth->login(
            $data['agent_name'],
            $data['password'],
            $request->boolean('remember'),
        );

        return response()->json([
            'agency' => [
                'id' => $entity->id,
                'agent_id' => $entity->agentId,
                'agent_name' => $entity->agentName,
            ],
        ]);
    }

    public function logout(AgencyAuthService $auth): JsonResponse
    {
        $auth->logout();

        return response()->json(['message' => 'OK']);
    }
}
