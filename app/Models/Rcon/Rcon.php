<?php

namespace App\Models\Rcon;

use App\Models\SaServer;
use Illuminate\Database\Eloquent\Model;

class Rcon extends Model
{
    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->setConnection('mysql');
    }
    public function server() {
        return $this->belongsTo(SaServer::class, 'server_id', 'server_id');
    }

    /**
     * Stored password in plain text. Never unserialize()s: passwords saved by
     * older versions with Crypt::encrypt() are read with decryptString() and
     * the serialized string wrapper is stripped by hand.
     */
    public static function plainPassword(?string $stored): string
    {
        if (empty($stored)) {
            return '';
        }
        try {
            $plain = \Illuminate\Support\Facades\Crypt::decryptString($stored);
        } catch (\Throwable $e) {
            return '';
        }
        if (preg_match('/^s:(\d+):"(.*)";$/s', $plain, $m) && strlen($m[2]) === (int) $m[1]) {
            return $m[2];
        }
        return $plain;
    }
}
