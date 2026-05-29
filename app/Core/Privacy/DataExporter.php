<?php

namespace App\Core\Privacy;

use App\Models\User;

class DataExporter
{
    /**
     * Export user data.
     */
    public static function export(User $user)
    {
        $data = [
            'user' => $user->toArray(),
            'posts' => $user->posts ?? [], // Assuming a relationship exists
        ];

        return json_encode($data, JSON_PRETTY_PRINT);
    }
}
