<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SessionSchemaEnsurer
{
    private static bool $ensured = false;

    public static function ensure(): bool
    {
        if (self::$ensured) {
            return true;
        }

        try {
            if (Cache::get('tripeago:session_schema_v1') === true) {
                self::$ensured = true;
                return true;
            }
        } catch (\Throwable) {
            // ignorar fallo de caché
        }

        try {
            $exists = DB::selectOne(
                "SELECT 1 AS ok
                 FROM information_schema.columns
                 WHERE table_schema = 'public'
                   AND table_name = 'users'
                   AND column_name = 'active_session_id'
                 LIMIT 1"
            );

            if ($exists) {
                self::$ensured = true;
                try {
                    Cache::put('tripeago:session_schema_v1', true, now()->addHours(12));
                } catch (\Throwable) {
                }

                return true;
            }
        } catch (\Throwable) {
            return false;
        }

        $statements = [
            'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_id VARCHAR(64)',
            'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_started_at TIMESTAMPTZ',
            'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_expires_at TIMESTAMPTZ',
            'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_ip VARCHAR(64)',
            'ALTER TABLE users ADD COLUMN IF NOT EXISTS active_session_user_agent VARCHAR(255)',
            'CREATE INDEX IF NOT EXISTS idx_users_active_session ON users (id, active_session_id) WHERE active_session_id IS NOT NULL',
        ];

        foreach ($statements as $sql) {
            try {
                DB::statement($sql);
            } catch (\Throwable) {
                // Continuar verificando al final si ya existen las columnas
            }
        }

        try {
            $recheck = DB::selectOne(
                "SELECT 1 AS ok
                 FROM information_schema.columns
                 WHERE table_schema = 'public'
                   AND table_name = 'users'
                   AND column_name = 'active_session_id'
                 LIMIT 1"
            );

            if ($recheck) {
                self::$ensured = true;
                try {
                    Cache::put('tripeago:session_schema_v1', true, now()->addHours(12));
                } catch (\Throwable) {
                }

                return true;
            }
        } catch (\Throwable) {
        }

        return false;
    }
}
