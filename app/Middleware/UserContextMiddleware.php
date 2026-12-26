<?php

namespace App\Middleware;

use App\Core\MiddlewareInterface;
use App\Repositories\LoggedClientsRepository;

class UserContextMiddleware implements MiddlewareInterface
{
    public const IDLE_SECONDS = 3600;
    public const TOUCH_SECONDS = 300;

    public function __construct(
        private LoggedClientsRepository $loggedClientsRepository
    ) {}

    public function handle(callable $next): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $userId = (int) ($_SESSION['user']['userId'] ?? 0);
        $now = new \DateTime();
        $status = $userId > 0
            ? $this->loggedClientsRepository->findStatusForSession(session_id(), $userId, (clone $now)->modify('-' . self::IDLE_SECONDS . ' seconds'))
            : null;

        if ($status === null) {
            if ($userId > 0) {
                $this->loggedClientsRepository->deleteBySessionId(session_id());
                $_SESSION['app']['sessionExpired'] = true;
            }

            unset(
                $_SESSION['user']['userId'],
                $_SESSION['user']['zalogowany'],
                $_SESSION['user']['isGoogle']
            );

            $_SESSION['user']['userStatus'] = 0;

        } else {
            $_SESSION['user']['userStatus'] = $status;
            $this->loggedClientsRepository->touchSession(session_id(), $now, (clone $now)->modify('-' . self::TOUCH_SECONDS . ' seconds'));
        }

        self::dropForeignDeliveryData((int) ($_SESSION['user']['userId'] ?? 0));

        $next();
    }

    public static function dropForeignDeliveryData(int $currentUserId): void
    {
        if (!isset($_SESSION['app']['dostawa'])) {
            return;
        }

        $owner = (int) ($_SESSION['app']['dostawaOwner'] ?? 0);

        if ($owner > 0 && $owner !== $currentUserId) {
            unset(
                $_SESSION['app']['dostawa'],
                $_SESSION['app']['dostawaOwner'],
                $_SESSION['app']['deliveryMethod'],
                $_SESSION['app']['paymentMethod'],
                $_SESSION['app']['parcelPoint']
            );
        }
    }
}