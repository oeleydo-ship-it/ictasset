<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\UpdateRelease;
use App\Models\UpdateLog;
use App\Services\UpdateService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class UpdateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('role:admin')];
    }

    // ─── Index / Dashboard ──────────────────────────────────────────

    public function index(UpdateService $updater)
    {
        $currentVersion = $updater->getCurrentVersion();
        $buildDate      = $updater->getBuildDate();
        $history        = $updater->getUpdateHistory();
        $releases       = $updater->getReleaseHistory();
        $phpVersion     = PHP_VERSION;
        $laravelVersion = app()->version();
        $publicKeyFingerprint = $updater->getPublicKeyFingerprintOrNull();
        $publicKeyContents = $updater->getPublicKeyContentsOrNull();
        $signingReady = $updater->signingIsReady();

        return view('admin.updates.index', compact(
            'currentVersion', 'buildDate', 'history', 'releases', 'phpVersion', 'laravelVersion', 'publicKeyFingerprint', 'publicKeyContents', 'signingReady'
        ));
    }

    // ─── Check Remote Server ────────────────────────────────────────

    public function check(UpdateService $updater)
    {
        $result = $updater->checkForUpdates();
        return response()->json($result);
    }

    // ─── Download from Remote ───────────────────────────────────────

    public function download(Request $request, UpdateService $updater)
    {
        $request->validate([
            'download_url' => 'required|url',
            'version'      => 'required|string|max:50',
            'product'      => 'nullable|string|max:100',
            'channel'      => 'nullable|string|max:50',
        ]);

        $result = $updater->downloadUpdate($request->download_url);

        if (!$result['success']) {
            return back()->with('error', 'Download failed: ' . $result['error']);
        }

        $log = $updater->applyUpdate($result['path'], $request->version, auth()->id(), [
            'source' => 'remote_api',
            'product' => $request->product,
            'channel' => $request->channel,
            'version' => $request->version,
        ]);

        if ($log->status === 'completed') {
            AuditLog::log('updated', $log, "Application updated to v{$request->version} via remote download");
            return redirect()->route('admin.updates.index')->with('success', "Updated to v{$request->version} successfully!");
        }

        return back()->with('error', 'Update failed: ' . $log->error_message);
    }

    // ─── Upload Zip ─────────────────────────────────────────────────

    public function upload(Request $request, UpdateService $updater)
    {
        $request->validate([
            'update_file' => 'required|file|mimes:zip|max:102400',
            'version'     => 'required|string|max:50',
            'product'     => 'nullable|string|max:100',
        ]);

        $file = $request->file('update_file');

        // Store into the updates directory using normalized path
        $updateDir = storage_path('app' . DIRECTORY_SEPARATOR . 'updates');
        if (!is_dir($updateDir)) {
            mkdir($updateDir, 0755, true);
        }

        $fileName = 'update_' . time() . '.zip';
        $fullPath = $updateDir . DIRECTORY_SEPARATOR . $fileName;
        $file->move($updateDir, $fileName);

        if (!file_exists($fullPath)) {
            return back()->with('error', 'Upload failed: could not save the file to disk.');
        }

        // Verify ZIP can be opened before applying
        $zip = new \ZipArchive;
        $openResult = $zip->open($fullPath);
        if ($openResult !== true) {
            @unlink($fullPath);
            $errorMap = [
                \ZipArchive::ER_NOZIP  => 'The file is not a valid ZIP archive.',
                \ZipArchive::ER_INCONS => 'The ZIP archive is inconsistent or corrupted.',
                \ZipArchive::ER_MEMORY => 'Not enough memory to open the archive.',
                \ZipArchive::ER_NOENT  => 'The file was not found after upload.',
                \ZipArchive::ER_OPEN   => 'Could not open the file for reading.',
                \ZipArchive::ER_READ   => 'Read error while opening the archive.',
                \ZipArchive::ER_SEEK   => 'Seek error while opening the archive.',
            ];
            $errorMsg = $errorMap[$openResult] ?? "Could not open ZIP file (error code: {$openResult}).";
            return back()->with('error', 'Update failed: ' . $errorMsg);
        }
        $zip->close();

        $log = $updater->applyUpdate($fullPath, $request->version, auth()->id(), [
            'source' => 'upload',
            'product' => $request->product,
            'version' => $request->version,
        ]);

        if ($log->status === 'completed') {
            AuditLog::log('updated', $log, "Application updated to v{$request->version} via zip upload");
            return redirect()->route('admin.updates.index')->with('success', "Updated to v{$request->version} successfully! {$log->files_updated} files updated.");
        }

        return back()->with('error', 'Update failed: ' . $log->error_message);
    }

    // ─── Download from URL ──────────────────────────────────────────

    public function downloadFromUrl(Request $request, UpdateService $updater)
    {
        $request->validate([
            'url'       => 'required|url',
            'version'   => 'required|string|max:50',
            'product'   => 'nullable|string|max:100',
        ]);

        $result = $updater->downloadUpdate($request->url);

        if (!$result['success']) {
            return back()->with('error', 'Download failed: ' . $result['error']);
        }

        $log = $updater->applyUpdate($result['path'], $request->version, auth()->id(), [
            'source' => 'manual_url',
            'product' => $request->product,
            'version' => $request->version,
        ]);

        if ($log->status === 'completed') {
            AuditLog::log('updated', $log, "Application updated to v{$request->version} via URL download");
            return redirect()->route('admin.updates.index')->with('success', "Updated to v{$request->version} successfully!");
        }

        return back()->with('error', 'Update failed: ' . $log->error_message);
    }

    // ─── Rollback ───────────────────────────────────────────────────

    public function rollback(UpdateLog $updateLog, UpdateService $updater)
    {
        if ($updater->rollback($updateLog)) {
            AuditLog::log('rolled_back', $updateLog, "Rolled back update v{$updateLog->version} to v{$updateLog->previous_version}");
            return back()->with('success', "Rolled back to v{$updateLog->previous_version}.");
        }

        return back()->with('error', 'Rollback failed. Backup may be missing or corrupted.');
    }

    public function storeRelease(Request $request, UpdateService $updater)
    {
        if (!$updater->signingIsReady()) {
            return back()->with('error', 'Update signing is not ready. Enable OpenSSL and ensure the signing key storage path is writable before publishing releases.');
        }

        $data = $request->validate([
            'release_file' => 'required|file|mimes:zip|max:204800',
            'product' => 'required|string|max:100',
            'version' => 'required|string|max:50',
            'channel' => 'required|string|max:50',
            'type' => 'required|in:major,minor,patch,hotfix',
            'description' => 'nullable|string|max:255',
            'changelog' => 'nullable|string',
            'min_php_version' => 'required|string|max:50',
            'is_published' => 'nullable|boolean',
        ]);

        $release = $updater->storeReleasePackage(
            $request->file('release_file'),
            $data,
            auth()->id()
        );

        AuditLog::log('created', $release, "Created signed update release v{$release->version} ({$release->channel})");

        return redirect()->route('admin.updates.index')->with('success', "Release v{$release->version} saved successfully.");
    }

    public function publish(UpdateRelease $release)
    {
        $release->update([
            'is_published' => true,
            'published_at' => now(),
        ]);

        AuditLog::log('published', $release, "Published update release v{$release->version} ({$release->channel})");

        return back()->with('success', "Release v{$release->version} published.");
    }

    public function destroyRelease(UpdateRelease $release)
    {
        if (Storage::disk($release->file_disk)->exists($release->file_path)) {
            Storage::disk($release->file_disk)->delete($release->file_path);
        }

        AuditLog::log('deleted', $release, "Deleted update release v{$release->version} ({$release->channel})");
        $release->delete();

        return back()->with('success', 'Release deleted successfully.');
    }
}
