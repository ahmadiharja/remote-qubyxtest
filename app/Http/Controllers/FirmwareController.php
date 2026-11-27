<?php
namespace App\Http\Controllers;

use App\Models\Display;
use App\Models\DisplayPreference;
use App\Models\User;
use App\Models\Workstation;
use App\Support\FirmwareStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class FirmwareController extends Controller
{
    private function credentialVersion(User $user): string
    {
        return hash_hmac('sha256', $user->sync_password.'|'.$user->facility_id, (string) config('app.key'));
    }

    public function check(Request $request)
    {
        try {
            $json = json_decode($request->getContent(), true, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return response()->json(['error' => 'Invalid JSON.'], 400);
        }
        $data = validator(is_array($json) ? $json : [], [
            'header' => 'required|array', 'header.login' => 'required|string|max:150',
            'header.pwd' => 'required|string|max:255', 'header.workstationid' => 'required|string|max:255',
        ])->validate()['header'];
        $user = User::where('sync_user', $data['login'])->where('status', 1)->where('enabled', 1)->first();
        if (!$user || !hash_equals((string) $user->sync_password, $data['pwd'])) {
            return response()->json(['error' => 'Unauthorized.'], 401);
        }
        $workstation = Workstation::where('workstation_key', $data['workstationid'])
            ->whereNull('deleted_at')
            ->whereHas('workgroup', fn ($query) => $query->where('facility_id', $user->facility_id))
            ->firstOrFail();
        $result = [];
        foreach ($workstation->displays()->whereNull('deleted_at')->get() as $display) {
            if (!$display->client_id) { continue; }
            $model = Str::slug((string) $display->preference('Model'));
            $filename = $model ? FirmwareStorage::latest($model) : null;
            $result[(string) $display->client_id] = $filename ? [
                'has_firmware' => true, 'firmware_name' => $filename,
                'firmware_url' => URL::temporarySignedRoute('api.firmware.download', now()->addMinutes(15), [
                    'model' => $model, 'filename' => $filename, 'user' => $user->id,
                    'display' => $display->id, 'credential_version' => $this->credentialVersion($user),
                ]),
            ] : ['has_firmware' => false];
        }
        return response()->json(['displays' => $result]);
    }

    public function download(Request $request, string $model, string $filename)
    {
        if ($request->is('api/*')) {
            abort_unless($request->hasValidSignature(), 401);
            $user = User::find($request->query('user'));
            abort_unless($user && $user->enabled && $user->status
                && hash_equals($this->credentialVersion($user), (string) $request->query('credential_version')), 401);
            $display = Display::whereHas('workstation.workgroup', fn ($query) => $query->where('facility_id', $user->facility_id))
                ->findOrFail($request->query('display'));
            abort_unless(Str::slug((string) $display->preference('Model')) === $model, 404);
        } else {
            $user = User::find($request->session()->get('id'));
            abort_unless($user && $user->enabled && $user->status, 401);
            if (!$user->hasRole('super')) {
                $models = DisplayPreference::where('name', 'Model')
                    ->whereHas('display.workstation.workgroup', fn ($query) => $query->where('facility_id', $user->facility_id))
                    ->distinct()->pluck('value');
                abort_unless($models->contains(fn ($value) => Str::slug($value) === $model), 404);
            }
        }
        $path = FirmwareStorage::path($model, $filename);
        abort_unless($path, 404);
        return response()->download($path, $filename, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}
