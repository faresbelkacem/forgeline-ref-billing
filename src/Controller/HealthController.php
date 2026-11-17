<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HealthController
{
    public function __construct(private readonly string $release, private readonly string $environment)
    {
    }

    #[Route('/health', name: 'health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return new JsonResponse(['status' => 'ok', 'environment' => $this->environment, 'release' => $this->release]);
    }

    /** Deliberate error, used to prove the error monitor receives environment and release. */
    #[Route('/_boom', name: 'boom', methods: ['GET'])]
    public function boom(): never
    {
        throw new \RuntimeException('Deliberate error to prove error reporting.');
    }
}
