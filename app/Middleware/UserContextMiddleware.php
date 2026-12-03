<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;
use App\Repositories\ClientRepository;

class UserContextMiddleware implements MiddlewareInterface
{
    public function __construct(
        private ClientRepository $clientRepository
    ) {}

    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = $_SESSION['user']['userId'] ?? 0;

        if ($userId > 0) {
            if (!isset($_SESSION['user']['userStatus'])) {
                $_SESSION['user']['userStatus'] = $this->clientRepository->findStatusById($userId);
            }
        } else {
            $_SESSION['user']['userStatus'] = 0;
        }

        $next();
    }
}