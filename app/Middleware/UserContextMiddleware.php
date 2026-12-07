<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;
use App\Repositories\LoggedClientsRepository;

class UserContextMiddleware implements MiddlewareInterface
{
    public function __construct(
        private LoggedClientsRepository $loggedClientsRepository
    ) {}

    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user']['userId'] ?? 0);
        $status = $userId > 0
            ? $this->loggedClientsRepository->findStatusForSession(session_id(), $userId)
            : null;

        if ($status === null) {
            unset(
                $_SESSION['user']['userId'],
                $_SESSION['user']['zalogowany'],
                $_SESSION['user']['isGoogle']
            );

            $_SESSION['user']['userStatus'] = 0;

        } else {
            $_SESSION['user']['userStatus'] = $status;
        }

        $next();
    }
}