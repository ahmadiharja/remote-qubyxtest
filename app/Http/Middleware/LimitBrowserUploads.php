<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class LimitBrowserUploads
{
    public function handle(Request $request, Closure $next)
    {
        // Native sync JSON/XML is outside this browser multipart upload boundary.
        if (str_starts_with(strtolower((string) $request->header('Content-Type')), 'multipart/form-data')) {
            $limit = 8 * 1024 * 1024;
            if ($request->is('installation/update/check')) $limit = 21 * 1024 * 1024;
            if ($request->is('api/display-modal/*/save')) $limit = 65 * 1024 * 1024;
            if ((int) $request->server('CONTENT_LENGTH') > $limit) {
                return response()->json(['message' => 'Upload is too large. Reduce the file size and try again.'], 413);
            }
            $files = collect($request->allFiles())->flatten();
            if ($files->contains(fn ($file) => !$file->isValid())) {
                return response()->json(['message' => 'Upload failed or exceeded the server limit.'], 422);
            }
            if ($files->sum(fn ($file) => (int) $file->getSize()) > $limit) {
                return response()->json(['message' => 'Upload is too large. Reduce the file size and try again.'], 413);
            }
            if ($files->count() > 3) return response()->json(['message' => 'Upload at most three files at a time.'], 422);
            foreach ($files as $file) {
                // Extension tricks (PHP.jpg / ADS) are blocked before any controller writes.
                if (\App\Support\SafeUploads::unsafeFilename($file->getClientOriginalName())) {
                    return response()->json(['message' => 'This file type is not allowed.'], 422);
                }
            }
        }
        return $next($request);
    }
}
