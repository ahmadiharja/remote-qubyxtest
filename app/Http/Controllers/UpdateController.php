<?php
namespace App\Http\Controllers;

use App\Jobs\BuildVersionJob;
use App\Models\User;
use App\Support\ReleaseBuild;
use Illuminate\Http\Request;

class UpdateController extends Controller
{
    public function create_build(Request $request)
    {
        $user = User::find($request->session()->get('id'));
        abort_unless($user && $user->hasRole('super'), 403);
        $data = ReleaseBuild::validate($request->input('next_version'), $request->input('comment'), $user);
        BuildVersionJob::dispatch($data['version'], $data['comment'] ?? '', $user);
        return redirect('build-version')->with('success', 'Version '.$data['version'].' is building.');
    }
}
