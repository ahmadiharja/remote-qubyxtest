<?php

namespace App\Http\Controllers;

use App\Support\ReleaseWelcome;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReleaseWelcomeController extends Controller
{
    public function dismiss(Request $request): JsonResponse
    {
        $data = $request->validate([
            'release_id' => ['required', 'string', 'max:120'],
            'dont_show_again' => ['required', 'boolean'],
        ]);

        $release = ReleaseWelcome::active();
        if (!$release || !hash_equals($release['id'], $data['release_id'])) {
            return response()->json(['message' => 'This announcement is no longer active.'], 409);
        }

        $userId = (int) $request->session()->get('id');
        if ($request->boolean('dont_show_again')) {
            DB::table('release_welcome_dismissals')->insertOrIgnore([
                'user_id' => $userId,
                'release_id' => $release['id'],
                'dismissed_at' => now(),
            ]);
        }

        $request->session()->put(ReleaseWelcome::sessionKey($release['id']), true);

        return response()->json(['success' => true]);
    }
}
