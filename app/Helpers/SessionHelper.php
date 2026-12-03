<?php

namespace App\Helpers;

class SessionHelper
{
    public static function getLoginError(): ?string
    {
        if (!empty($_SESSION['app']['loginError'])) {
            $error = $_SESSION['app']['loginError'];
            unset($_SESSION['app']['loginError']);
            return $error;
        }

        return null;
    }
}