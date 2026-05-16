<?php

namespace App\Entities;

readonly class AgencyEntity
{
    public function __construct(
        public int $id,
        public string $agentId,
        public string $agentName,
    ) {}
}
