<?php

namespace App\Http\Controllers;

use App\Models\ScormPackage;
use App\Models\ScormTrack;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

class ScormController extends Controller
{
    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:zip|max:204800',
        ]);

        $file = $request->file('file');
        $uuid = Str::uuid();

        $extractionPath = storage_path('app/public/scorm/' . $uuid);
        File::makeDirectory($extractionPath, 0755, true, true);

        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) === true) {
            $zip->extractTo($extractionPath);
            $zip->close();
        }

        $indexPath = $this->findIndexFile($extractionPath);
        if (!$indexPath) {
            File::deleteDirectory($extractionPath);
            return response()->json(['error' => 'No index file found in the package'], 422);
        }

        $relativeIndex = Str::after($indexPath, $extractionPath . '/');

        $package = ScormPackage::create([
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
            'uuid' => $uuid,
            'index_path' => $relativeIndex,
        ]);

        return response()->json([
            'message' => 'Package uploaded successfully',
            'package' => $package,
        ], 201);
    }

    private function findIndexFile($directory)
    {
        $commonNames = ['index.html', 'story.html', 'index.htm', 'story.htm'];

        foreach ($commonNames as $name) {
            $path = $directory . '/' . $name;
            if (File::exists($path)) {
                return $path;
            }
        }

        $files = File::glob($directory . '/*.html');
        if (!empty($files)) {
            return $files[0];
        }

        $files = File::glob($directory . '/**/*.html');
        if (!empty($files)) {
            return $files[0];
        }

        return null;
    }

    public function player($packageId)
    {
        $package = ScormPackage::findOrFail($packageId);

        $userId = Auth::id() ?? 1;
        $track = ScormTrack::where('scorm_package_id', $package->id)
            ->where('user_id', $userId)
            ->first();

        $contentUrl = asset('storage/scorm/' . $package->uuid . '/' . $package->index_path);

        return view('scorm_player', compact('package', 'track', 'contentUrl'));
    }

    public function saveProgress(Request $request, $packageId)
    {
        $package = ScormPackage::findOrFail($packageId);

        $userId = Auth::id() ?? 1;

        $validated = $request->validate([
            'cmi.core.lesson_status' => 'nullable|string',
            'cmi.core.score.raw' => 'nullable|numeric',
            'cmi.core.lesson_location' => 'nullable|string',
        ]);

        $track = ScormTrack::updateOrCreate(
            [
                'user_id' => $userId,
                'scorm_package_id' => $package->id,
            ],
            [
                'cmi_core_lesson_status' => $validated['cmi.core.lesson_status'] ?? 'not attempted',
                'cmi_core_score_raw' => $validated['cmi.core.score.raw'] ?? null,
                'cmi_core_lesson_location' => $validated['cmi.core.lesson_location'] ?? null,
            ]
        );

        return response()->json([
            'message' => 'Progress saved',
            'track' => $track,
        ]);
    }
}
