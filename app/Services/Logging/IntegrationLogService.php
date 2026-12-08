<?php

namespace App\Services\Logging;

use App\Models\IntegrationLog;

class IntegrationLogService
{
    public function log(
        string $integrationName,
        string $direction,
        string $endpoint,
        string $status,
        ?string $requestId = null,
        ?int $responseCode = null,
        ?string $errorMessage = null
    ): IntegrationLog {
        return IntegrationLog::create([
            'integration_name' => $integrationName,
            'direction' => $direction,
            'endpoint' => $endpoint,
            'status' => $status,
            'request_id' => $requestId,
            'response_code' => $responseCode,
            'error_message' => $errorMessage,
            'created_at' => now(),
        ]);
    }
}
