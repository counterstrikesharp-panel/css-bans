<?php

namespace App\Http\Controllers;

use App\Helpers\PermissionsHelper;
use App\Helpers\SetupHelper;
use App\Models\SaAdmin;
use App\Models\SaAdminsFlags;
use App\Models\SaBan;
use App\Models\SaServer;
use App\Models\ServerStats;
use App\Models\ServerVisibilitySetting;
use App\Services\RconService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ServerController extends Controller
{
    /**
     * @param RconService $rcon
     * @return \Illuminate\Http\JsonResponse
     */

    public function showServerSettings()
    {
        $servers = SaServer::all();
        $serverVisibilitySettings = ServerVisibilitySetting::pluck('is_visible', 'server_id')->toArray();

        return view('settings.servers', compact('servers', 'serverVisibilitySettings'));
    }

    public function updateServerSettings(Request $request)
    {
        $serverSettings = $request->input('servers', []);

        try {
            // Insert new settings
            foreach ($serverSettings as $serverId => $isVisible) {
                ServerVisibilitySetting::updateOrCreate(
                    ['server_id' => $serverId],
                    ['is_visible' => $isVisible]
                );
            }

            return redirect()->back()->with('success', 'Server visibility settings updated successfully.');
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['error' => 'Failed to update server visibility settings: ' . $e->getMessage()]);
        }
    }

    public function getAllServerInfo(RconService $rcon)
    {
        $servers = SaServer::all();
        $serverVisibilitySettings = ServerVisibilitySetting::pluck('is_visible', 'server_id')->toArray();

        $formattedServers = [];
        $loggedInPlayerSteam = null;
        if(auth()->check()){
            $loggedInPlayerSteam = Auth::user()?->steam_id;
        }
        foreach ($servers as $server) {
            if (isset($serverVisibilitySettings[$server->id]) && !$serverVisibilitySettings[$server->id]) {
                continue; // Skip hidden servers
            }

            list($serverIp, $serverPort) = explode(":", $server->address);
            // Fetch server information: A2S first, Steam Web API as fallback.
            try {
                $serverDetails = $this->getServerDetails($serverIp, $serverPort, $rcon);
                if ($serverDetails) {
                    $banned = '';
                    if($loggedInPlayerSteam){
                        if(SaBan::where('player_steamid', $loggedInPlayerSteam)
                            ->where('server_id', $server->id)
                            ->where('status', 'ACTIVE')
                            ->exists()) {
                            $banned = ' <span class="badge badge-light-danger mb-2 me-4">' . __('admins.banned') . '</span>';
                        }
                    }
                    $formattedServer = [
                        'id' => $server->id,
                        'name' => e($server->hostname).$banned,
                        'ip' => e($serverIp),
                        'port' => (int) $serverPort,
                        'players' => (int) $serverDetails['players'] . "/" . (int) $serverDetails['max_players'],
                        'map' => e($serverDetails['map']),
                        'connect_button' => '<a class="btn btn-success" href="steam://connect/' . e($serverIp) . ':' . (int) $serverPort . '">' . __('dashboard.connect') . '</a>',
                    ];
                } else {
                    $formattedServer = [
                        'id' => $server->id,
                        'name' => e($server->hostname),
                        'ip' => e($serverIp),
                        'port' => (int) $serverPort,
                        'players' => '0',
                        'map' => '<h6><span class="badge badge-danger">' . __('dashboard.offline') . '</span></h6>',
                        'connect_button' => '<h6><span class="badge badge-danger">' . __('dashboard.offline') . '</span></h6>'
                    ];
                }
            } catch (\Exception $e) {
                Log::error('Steam Web API Error: ' . $e->getMessage());
                $formattedServer = [
                    'id' => $server->id,
                    'name' => e($server->hostname),
                    'ip' => e($serverIp),
                    'port' => (int) $serverPort,
                    'players' => '0',
                    'map' => '<h6><span class="badge badge-danger">' . __('dashboard.offline') . '</span></h6>',
                    'connect_button' => '<h6><span class="badge badge-danger">' . __('dashboard.offline') . '</span></h6>'
                ];
            }

            $formattedServers[] = $formattedServer;
        }

        return response()->json($formattedServers);
    }
    public function syncNewServers(Request $request)
    {
        $servers = SaServer::all();
        $synced = false;

        foreach ($servers as $server) {
            $existingSetting = ServerVisibilitySetting::where('server_id', $server->id)->first();
            if (!$existingSetting) {
                ServerVisibilitySetting::create([
                    'server_id' => $server->id,
                    'is_visible' => 1 // Default to visible, change as needed
                ]);
                $synced = true;
            }
        }

        if ($synced) {
            return response()->json(['success' => 'New servers synced successfully.']);
        } else {
            return response()->json(['error' => 'No new servers to sync.']);
        }
    }
    private function isPortOpen($ip, $port, $timeout = 1) {
        $fp = @fsockopen($ip, $port, $errno, $errstr, $timeout);
        if (!in_array($errno, [SOCKET_ETIMEDOUT,SOCKET_EHOSTUNREACH,SOCKET_ENETUNREACH]) && stripos(strtolower($errstr), 'failed') === false) {
            $fp ? fclose($fp) : '';
            return true;
        } else {
            return false;
        }
    }

    /**
     * @param Request $request
     * @param $serverId
     * @param RconService $rcon
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View|\Illuminate\Foundation\Application
     */
    public function getPlayers(Request $request, $serverId, RconService $rcon) {
        $players = [];
        $error = null;
        $server = SaServer::where('id', $serverId)->first();
        list($serverIp, $serverPort) = explode(":", $server->address);
        if($this->isPortOpen($serverIp, $serverPort)) {
            try {
                $rcon->connect($serverIp, $serverPort);
                $players = $rcon->getPlayers();
                $rcon->disconnect();
            } catch (\Exception $e) {
                Log::error('rcon.players.error' . $e->getMessage());
                $error = 'Failed to get server players!';
            }
        } else {
            $error = __('admins.rconError');
        }
        return view('admin.servers.players', compact('players', 'server', 'error'));
    }


    public function setup(Request $request)
    {
        // Routes already block this once installed; check again so the
        // installer can never rewrite .env on a live panel.
        if (SetupHelper::isInstalled()) {
            abort(403, 'Setup has already been completed.');
        }

        $validated = $request->validate([
            'APP_URL' => 'required|url|max:255',
            'APP_NAME' => 'required|string|max:100',
            'DB_HOST' => 'required|string|max:255',
            'DB_DATABASE' => 'required|string|max:64',
            'DB_USERNAME' => 'required|string|max:64',
            'DB_PASSWORD' => 'required|string|max:255',
            'STEAM_CLIENT_SECRET' => 'required|string|max:64',
            'STEAM_REDIRECT_URI' => 'nullable|url|max:255',
            'STEAM_ID_64' => 'required|string|digits:17',
            'RCON_PASSWORD'=> 'required|string|max:255'
        ]);

        try {
            config([
                'database.connections.mysql.host' => $validated['DB_HOST'],
                'database.connections.mysql.database' => $validated['DB_DATABASE'],
                'database.connections.mysql.username' => $validated['DB_USERNAME'],
                'database.connections.mysql.password' => $validated['DB_PASSWORD'],
            ]);

            DB::connection()->getPdo();

            // Only these keys are ever written, each on its own line with its
            // value quoted; anything else in the request is ignored.
            $envKeys = ['APP_URL', 'APP_NAME', 'DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
                'STEAM_CLIENT_SECRET', 'STEAM_REDIRECT_URI', 'RCON_PASSWORD'];
            $values = [];
            foreach ($envKeys as $key) {
                if (isset($validated[$key]) && $validated[$key] !== '') {
                    $values[$key] = $validated[$key];
                }
            }
            // Token for the /stats/player_count cron URL (used to be the CSRF token).
            $values['_token'] = Str::random(40);
            $values['ASSET_URL'] = $validated['APP_URL'];
            // Release zips ship one APP_KEY for everybody: give this install its own.
            $values['APP_KEY'] = 'base64:' . base64_encode(random_bytes(32));
            $values['SETUP'] = 'true';
            foreach ($values as $key => $value) {
                SetupHelper::envLine($key, $value); // throws on bad input before anything is written
            }

            $sqlFilePath = storage_path('app/cssbans.sql');
            $sql = file_get_contents($sqlFilePath);
            DB::unprepared($sql);

            foreach ($values as $key => $value) {
                SetupHelper::setEnvValue($key, $value);
            }
            SetupHelper::markInstalled();

            foreach(SaServer::all() as $server) {
                $admin = new SaAdmin();
                $admin->player_steamid = $validated['STEAM_ID_64'];
                $admin->player_name = 'Admin';
                $admin->immunity = 1;
                $admin->server_id = $server->id;
                $admin->ends = Carbon::now()->addYears(5)->format(('Y-m-d'));
                $admin->created = now();
                $admin->save();

                $adminFlag = new SaAdminsFlags();
                $adminFlag->admin_id= $admin->id;
                $adminFlag->flag = '@css/root';
                $adminFlag->save();
            }
            return redirect('/')->with('success', 'Environment variables updated successfully. Database connection established. Tables imported.');
        } catch (\Exception $e) {
            Log::error('setup.error ' . $e->getMessage());
            return redirect()->back()->withInput($request->except(['DB_PASSWORD', 'RCON_PASSWORD', 'STEAM_CLIENT_SECRET']))
                ->withErrors(['error' => 'Setup failed: ' . $e->getMessage()]);
        }
    }

    public function serverPlayerAction(Request $request) {
        $validated = $request->validate([
            'action' => 'required|in:ban,kick,mute',
            'name' => 'required|string|max:128',
            'serverId' => 'required|integer|exists:sa_servers,id',
            'reason' => 'nullable|string|max:255',
        ]);
        $requestType = $validated['action'];
        $playerName = $this->rconArgument($validated['name']);
        $serverId = (string) $validated['serverId'];
        $reason = $this->rconArgument($validated['reason'] ?? '');
        if ($playerName === '') {
            abort(422, 'Invalid player name.');
        }
        switch ($requestType){
            case "ban":
                if(PermissionsHelper::hasBanPermission())
                    return $this->executeCommand('css_ban "' . $playerName . '" 1440 "' . $reason . '"', $serverId);
                break;
            case "kick":
                if(PermissionsHelper::hasKickPermission())
                    return $this->executeCommand('css_kick "' . $playerName . '" "' . $reason . '"', $serverId);
                break;
            case "mute":
                if(PermissionsHelper::hasMutePermission())
                    return $this->executeCommand('css_mute "' . $playerName . '" 1440 "' . $reason . '"', $serverId);
                break;
        }
        abort(403);
    }

    /**
     * Player names and reasons go inside a quoted console argument. A quote,
     * a semicolon or a line break would end it and start a new console
     * command, so those are removed.
     */
    private function rconArgument(string $value): string
    {
        return trim(preg_replace('/["\';\x00-\x1F\x7F]/', '', $value));
    }

    private function executeCommand(string $command, string $serverId)
    {
        $server = SaServer::where('id', $serverId)->first();
        list($serverIp, $serverPort) = explode(":", $server->address);

        try {
            $rcon = app(RconService::class);
            $rcon->connect($serverIp, $serverPort);
            $rcon->setRconPassword(env('RCON_PASSWORD'));
            $output = $rcon->rcon($command);
            $rcon->disconnect();
            $pattern = "/Target [a-zA-Z]+ not found\./";
            if (preg_match($pattern, $output)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Player not found.'
                ],500);
            } else {
                return response()->json([
                    'status' => 'success',
                    'message' => __('admins.rconSuccess')
                ]);
            }
        } catch(\Exception $e){
            Log::error('rcon.players.error ' . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => __('admins.rconStatusFailed')
            ], 500);
        }
    }

    private function getServerDetails($ip, $port, RconService $rcon = null)
    {
        // Prefer a direct A2S (UDP) query to the game server: it is real-time,
        // needs no Steam Web API key, and works even when the server is not yet
        // listed on the Steam master server. Fall back to the Steam Web API when
        // the server blocks or rate-limits A2S (e.g. sv_a2s_ip_protection).
        if ($rcon !== null) {
            try {
                $rcon->connect($ip, (int) $port, 1);
                $info = $rcon->getInfo();
                $rcon->disconnect();

                if (is_array($info) && isset($info['MaxPlayers'])) {
                    return [
                        'players' => $info['Players'] ?? 0,
                        'max_players' => $info['MaxPlayers'] ?? 0,
                        'map' => $info['Map'] ?? '',
                    ];
                }
            } catch (\Throwable $e) {
                Log::info('a2s.query.fallback ' . $ip . ':' . $port . ' ' . $e->getMessage());
                try {
                    $rcon->disconnect();
                } catch (\Throwable $ignored) {
                    // socket may already be closed
                }
            }
        }

        // Fallback: Steam Web API.
        $apiKey = env('STEAM_CLIENT_SECRET');
        $response = Http::get("https://api.steampowered.com/IGameServersService/GetServerList/v1/?key=$apiKey&filter=addr\\$ip:$port");
        if ($response->successful()) {
            return $response->json('response.servers')[0] ?? null;
        } else {
            Log::error('steam.api.server.listing '. $response->body());
            return null;
        }
    }


    public function trackServerPlayerCounts(Request $request)
    {
        $token = $request->query('token');

        // Validate the token (an unset token must not match an absent one)
        $expected = (string) env('_token');
        if ($expected === '' || !is_string($token) || !hash_equals($expected, $token)) {
            Log::warning('Unauthorized player_count request from ' . $request->ip());
            return response()->json(['status' => 'error', 'message' => 'Invalid API token'], 403);
        }
        $servers = SaServer::has('visible')->get();
        foreach ($servers as $server) {
            list($serverIp, $serverPort) = explode(":", $server->address);

            try {
                $serverDetails = $this->getServerDetails($serverIp, $serverPort);
                if ($serverDetails) {
                    // Save the player count using the ServerStats model
                    if($serverDetails['players'] > 0 ) {
                        ServerStats::create([
                            'server_id' => $server->id,
                            'player_count' => $serverDetails['players'],
                            'map' => $serverDetails['map'],
                            'recorded_at' => now(),
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error('Steam Web API Error: ' . $e->getMessage());
            }
        }

        return response()->json(['status' => 'success', 'message' => 'Player counts recorded']);
    }
}
