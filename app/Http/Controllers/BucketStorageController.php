<?php

namespace App\Http\Controllers;

use App\Models\Bucket;
use App\Models\Folder;
use App\Models\StoredFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BucketStorageController extends Controller
{
    public function index(Request $request)
    {
        $buckets = Bucket::withCount('files')->orderBy('id')->get();
        $activeBucket = $request->filled('bucket')
            ? Bucket::where('name', $request->bucket)->first()
            : $buckets->first();

        $activeFolder = null;
        $folders = collect();
        $files = collect();

        if ($request->filled('search')) {
            $keyword = trim($request->search);
            $files = StoredFile::with(['bucket', 'folder'])
                ->whereRaw('LOWER(original_name) LIKE ?', ['%' . strtolower($keyword) . '%'])
                ->latest()
                ->get();
        } elseif ($activeBucket) {
            if ($request->filled('folder')) {
                $activeFolder = Folder::where('bucket_id', $activeBucket->id)
                    ->where('id', $request->folder)
                    ->first();
            }

            if ($activeFolder) {
                $folders = $activeFolder->children()->withCount('files')->get();
                $files = $activeFolder->files()->latest()->get();
            } else {
                $folders = $activeBucket->rootFolders()->withCount('files')->get();
                $files = $activeBucket->files()->whereNull('folder_id')->latest()->get();
            }
        }

        $totalBytes = (int) StoredFile::sum('size');
        $totalUsed = $this->formatBytes($totalBytes);

        return view('storage.index', compact(
            'buckets',
            'activeBucket',
            'activeFolder',
            'folders',
            'files',
            'totalUsed'
        ));
    }

    public function storeBucket(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:60',
        ]);

        $slugName = Str::slug($request->name, '-');
        if (empty($slugName)) {
            return back()->withErrors(['name' => 'Nama bucket tidak valid.']);
        }

        $bucket = Bucket::firstOrCreate(['name' => $slugName]);

        if (!$this->useSupabase()) {
            Storage::disk('public')->makeDirectory("buckets/{$bucket->name}");
        }

        return redirect()->route('storage.index', ['bucket' => $bucket->name])
            ->with('success', "Bucket '{$bucket->name}' berhasil dibuat.");
    }

    public function destroyBucket(Bucket $bucket)
    {
        $files = $bucket->files()->get();
        foreach ($files as $file) {
            $this->deleteStoredObject($file->stored_path);
        }

        if (!$this->useSupabase()) {
            Storage::disk('public')->deleteDirectory("buckets/{$bucket->name}");
        }

        $bucketName = $bucket->name;
        $bucket->delete();

        return redirect()->route('storage.index')
            ->with('success', "Bucket '{$bucketName}' berhasil dihapus.");
    }

    public function storeFolder(Request $request, Bucket $bucket)
    {
        $request->validate([
            'name' => 'required|string|max:80',
            'parent_id' => 'nullable|exists:folders,id',
        ]);

        $folderName = preg_replace('/[^A-Za-z0-9_\-]/', '_', trim($request->name));
        if (empty($folderName)) {
            return back()->withErrors(['name' => 'Nama folder tidak valid.']);
        }

        $folder = Folder::create([
            'bucket_id' => $bucket->id,
            'parent_id' => $request->parent_id ?: null,
            'name' => $folderName,
        ]);

        if (!$this->useSupabase()) {
            Storage::disk('public')->makeDirectory($folder->storageDirectory());
        }

        return redirect()->route('storage.index', array_filter([
            'bucket' => $bucket->name,
            'folder' => $request->parent_id,
        ]))->with('success', "Folder '{$folderName}' berhasil dibuat.");
    }

    public function destroyFolder(Folder $folder)
    {
        $bucketName = $folder->bucket->name;
        $parentId = $folder->parent_id;
        $folderName = $folder->name;

        $folderIds = $this->collectFolderIds($folder);
        $files = StoredFile::whereIn('folder_id', $folderIds)->get();
        foreach ($files as $file) {
            $this->deleteStoredObject($file->stored_path);
        }

        if (!$this->useSupabase()) {
            Storage::disk('public')->deleteDirectory($folder->storageDirectory());
        }

        $folder->delete();

        return redirect()->route('storage.index', array_filter([
            'bucket' => $bucketName,
            'folder' => $parentId,
        ]))->with('success', "Folder '{$folderName}' berhasil dihapus.");
    }

    public function uploadFiles(Request $request, Bucket $bucket)
    {
        $maxKb = $this->useSupabase() ? 4096 : 20480;
        $request->validate([
            'files' => 'required|array',
            'files.*' => "file|max:{$maxKb}",
            'folder_id' => 'nullable|exists:folders,id',
        ]);

        $allowedExtensions = ['pdf', 'docx', 'xlsx', 'jpg', 'jpeg'];
        $folder = $request->folder_id ? Folder::find($request->folder_id) : null;
        $directory = $folder ? $folder->storageDirectory() : "buckets/{$bucket->name}";

        foreach ($request->file('files') as $uploadedFile) {
            $ext = strtolower($uploadedFile->getClientOriginalExtension());
            if (!in_array($ext, $allowedExtensions)) {
                return back()->withErrors([
                    'files' => 'Format file ditolak. Hanya diperbolehkan file PDF, DOCX, XLSX, atau JPG.',
                ]);
            }

            $originalName = $uploadedFile->getClientOriginalName();
            $safeFilename = time() . '_' . preg_replace('/[^A-Za-z0-9._\-]/', '_', $originalName);

            if ($this->useSupabase()) {
                $storedPath = $directory . '/' . $safeFilename;
                $url = rtrim(config('services.supabase.url'), '/');
                $key = config('services.supabase.key');
                $supabaseBucket = config('services.supabase.bucket');

                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $key,
                    'apikey' => $key,
                    'x-upsert' => 'true',
                ])->withBody(
                    file_get_contents($uploadedFile->getRealPath()),
                    $uploadedFile->getMimeType() ?: 'application/octet-stream'
                )->post("{$url}/storage/v1/object/{$supabaseBucket}/{$storedPath}");

                if ($response->failed()) {
                    return back()->withErrors([
                        'files' => 'Gagal unggah ke Supabase Storage (kode ' . $response->status() . '). Periksa pengaturan Supabase di Vercel.',
                    ]);
                }
            } else {
                $storedPath = $uploadedFile->storeAs($directory, $safeFilename, 'public');
            }

            StoredFile::create([
                'bucket_id' => $bucket->id,
                'folder_id' => $folder?->id,
                'original_name' => $originalName,
                'stored_path' => $storedPath,
                'extension' => strtoupper($ext === 'jpeg' ? 'JPG' : $ext),
                'size' => $uploadedFile->getSize(),
            ]);
        }

        return redirect()->route('storage.index', array_filter([
            'bucket' => $bucket->name,
            'folder' => $folder?->id,
        ]))->with('success', 'File berhasil diunggah ke penyimpanan.');
    }

    public function destroyFile(StoredFile $file)
    {
        $this->deleteStoredObject($file->stored_path);

        $bucketName = $file->bucket->name;
        $folderId = $file->folder_id;
        $file->delete();

        return redirect()->route('storage.index', array_filter([
            'bucket' => $bucketName,
            'folder' => $folderId,
        ]))->with('success', 'File berhasil dihapus.');
    }

    private function useSupabase(): bool
    {
        return !empty(config('services.supabase.url')) && !empty(config('services.supabase.key'));
    }

    private function deleteStoredObject(string $storedPath): void
    {
        if ($this->useSupabase()) {
            $url = rtrim(config('services.supabase.url'), '/');
            $key = config('services.supabase.key');
            $supabaseBucket = config('services.supabase.bucket');

            Http::withHeaders([
                'Authorization' => 'Bearer ' . $key,
                'apikey' => $key,
            ])->delete("{$url}/storage/v1/object/{$supabaseBucket}/{$storedPath}");
        } else {
            Storage::disk('public')->delete($storedPath);
        }
    }

    private function collectFolderIds(Folder $folder): array
    {
        $ids = [$folder->id];
        foreach ($folder->children()->get() as $child) {
            $ids = array_merge($ids, $this->collectFolderIds($child));
        }
        return $ids;
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }
}