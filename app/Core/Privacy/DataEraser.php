<?php

namespace App\Core\Privacy;

use App\Models\User;

class DataEraser
{
    /**
     * Erase user data.
     */
    public static function erase(User $user)
    {
        // For GDPR, we might want to anonymize or delete
        $user->delete();
        return true;
    }
}
