<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bucket Storage - Cloud Computing</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 text-gray-800 h-screen flex overflow-hidden">

    <!-- PANEL KIRI: DAFTAR BUCKET -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col justify-between shrink-0">
        <div class="p-4 overflow-y-auto">
            <h1 class="text-lg font-bold text-gray-900 mb-4">Bucket Storage</h1>

            <button type="button" onclick="openModal('modalBucket', 'inputBucketName')"
                class="w-full bg-blue-700 hover:bg-blues-800 text-white font-medium py-2 px-4 rounded-lg text-sm transition shadow-sm">
                Buat bucket
            </button>

            <nav class="mt-5 space-y-1">
                @forelse($buckets as $b)
                    @php
                        $isActive = $activeBucket && $activeBucket->id === $b->id && !request('search');
                    @endphp
                    <a href="{{ route('storage.index', ['bucket' => $b->name]) }}"
                       class="flex items-center justify-between px-3 py-2 rounded-lg text-sm transition {{ $isActive ? 'bg-blue-50 text-blue-800 font-semibold' : 'text-gray-600 hover:bg-gray-100' }}">
                        <span class="truncate">{{ $b->name }}</span>
                        <span class="text-xs {{ $isActive ? 'text-blue-700' : 'text-gray-400' }}">{{ $b->files_count }}</span>
                    </a>
                @empty
                    <p class="text-xs text-gray-400 px-2 py-3">Belum ada bucket. Klik tombol di atas untuk membuat.</p>
                @endforelse
            </nav>
        </div>

        <div class="p-4 border-t border-gray-100 text-xs text-gray-500 bg-gray-50/60">
            Total terpakai: <span class="font-semibold text-gray-700">{{ $totalUsed }}</span> di {{ $buckets->count() }} bucket
        </div>
    </aside>

    <!-- PANEL KANAN: ISI BUCKET / FOLDER / PENCARIAN -->
    <main class="flex-1 flex flex-col overflow-y-auto p-6">

        @if(session('success'))
            <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex justify-between items-center">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-600 font-bold">&times;</button>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm flex justify-between items-center">
                <span>{{ $errors->first() }}</span>
                <button onclick="this.parentElement.remove()" class="text-red-600 font-bold">&times;</button>
            </div>
        @endif

        <!-- HEADER & TOOLBAR -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
            <div class="flex items-center flex-wrap gap-1.5 text-lg font-bold text-blue-700">
                @if(request('search'))
                    <span>Hasil Pencarian: "{{ request('search') }}"</span>
                    <a href="{{ route('storage.index', $activeBucket ? ['bucket' => $activeBucket->name] : []) }}"
                       class="ml-2 text-xs font-normal bg-gray-200 hover:bg-gray-300 text-gray-700 px-2.5 py-1 rounded-md">
                        Tutup Pencarian
                    </a>
                @elseif($activeBucket)
                    <a href="{{ route('storage.index', ['bucket' => $activeBucket->name]) }}" class="hover:underline">
                        {{ $activeBucket->name }}
                    </a>
                    @if($activeFolder)
                        @foreach($activeFolder->breadcrumbs() as $crumb)
                            <span class="text-gray-400 font-normal">/</span>
                            <a href="{{ route('storage.index', ['bucket' => $activeBucket->name, 'folder' => $crumb->id]) }}"
                               class="hover:underline {{ $loop->last ? 'text-gray-800' : 'text-blue-700' }}">
                                {{ $crumb->name }}
                            </a>
                        @endforeach
                    @endif
                @else
                    <span class="text-gray-500">Pilih atau Buat Bucket Baru</span>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form method="GET" action="{{ route('storage.index') }}" class="flex items-center">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari nama..."
                        class="border border-gray-300 bg-white rounded-lg px-3 py-1.5 text-sm w-48 focus:w-60 transition-all focus:outline-none focus:border-blue-600">
                </form>

                @if($activeBucket && !request('search'))
                    <button type="button" onclick="openModal('modalFolder', 'inputFolderName')"
                        class="border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 px-3 py-1.5 rounded-lg text-sm font-medium transition">
                        Folder baru
                    </button>

                    <button type="button" onclick="document.getElementById('fileInput').click()"
                        class="bg-blue-700 hover:bg-blue-800 text-white px-3 py-1.5 rounded-lg text-sm font-medium transition">
                        Unggah file
                    </button>

                    <form method="POST" action="{{ route('buckets.destroy', $activeBucket) }}"
                          onsubmit="return confirm('Hapus bucket {{ $activeBucket->name }} beserta seluruh isinya?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                            class="border border-red-200 bg-white hover:bg-red-50 text-red-600 px-3 py-1.5 rounded-lg text-sm font-medium transition">
                            Hapus bucket
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- AREA DRAG & DROP UPLOAD -->
        @if($activeBucket && !request('search'))
            @php
                $currentPathLabel = $activeBucket->name . '/' . ($activeFolder ? collect($activeFolder->breadcrumbs())->pluck('name')->implode('/') . '/' : '');
            @endphp
            <form id="uploadForm" method="POST" action="{{ route('files.upload', $activeBucket) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="folder_id" value="{{ $activeFolder?->id }}">
                <input id="fileInput" type="file" name="files[]" multiple accept=".pdf,.docx,.xlsx,.jpg,.jpeg"
                       class="hidden" onchange="document.getElementById('uploadForm').submit()">

                <div id="dropZone"
                     onclick="document.getElementById('fileInput').click()"
                     class="border-2 border-dashed border-gray-300 rounded-xl p-6 text-center text-sm text-gray-500 bg-gray-100/70 hover:border-blue-600 hover:bg-blue-50/40 transition cursor-pointer mb-6">
                    Seret file ke sini untuk mengunggah ke <strong class="text-gray-700">{{ $currentPathLabel }}</strong>
                    <p class="text-xs text-gray-400 mt-1">Format yang didukung: PDF, DOCX, XLSX, JPG (Maks. 20 MB)</p>
                </div>
            </form>
        @endif

        <!-- TABEL DAFTAR FOLDER & FILE -->
        @if(!$activeBucket && !request('search'))
            <div class="border border-gray-200 bg-white rounded-xl p-12 text-center text-sm text-gray-400">
                Belum ada bucket tersedia. Klik tombol <strong>Buat bucket</strong> di panel kiri untuk memulai.
            </div>
        @elseif($folders->isEmpty() && $files->isEmpty())
            <div class="border border-gray-200 bg-white rounded-xl p-12 text-center text-sm text-gray-400">
                {{ request('search') ? 'Tidak ditemukan dokumen yang cocok dengan kata kunci tersebut.' : 'Folder ini kosong. Unggah file atau buat folder baru.' }}
            </div>
        @else
            <div class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-xs">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-gray-600 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Nama Item</th>
                            <th class="py-3 px-4">Lokasi / Format</th>
                            <th class="py-3 px-4">Ukuran</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($folders as $folder)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-3 px-4 font-medium text-blue-800">
                                    <a href="{{ route('storage.index', ['bucket' => $activeBucket->name, 'folder' => $folder->id]) }}"
                                       class="flex items-center gap-2.5 hover:underline">
                                        <span class="text-base">📁</span>
                                        <span>{{ $folder->name }}</span>
                                    </a>
                                </td>
                                <td class="py-3 px-4 text-gray-500 text-xs">
                                    Folder ({{ $folder->files_count }} file)
                                </td>
                                <td class="py-3 px-4 text-gray-400">-</td>
                                <td class="py-3 px-4 text-right space-x-3">
                                    <a href="{{ route('storage.index', ['bucket' => $activeBucket->name, 'folder' => $folder->id]) }}"
                                       class="text-xs font-medium text-blue-700 hover:underline">Buka</a>
                                    <form method="POST" action="{{ route('folders.destroy', $folder) }}" class="inline"
                                          onsubmit="return confirm('Hapus folder {{ $folder->name }} beserta isinya?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach

                        @foreach($files as $file)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-3 px-4 font-medium text-gray-800">
                                    <div class="flex items-center gap-2.5">
                                        <span class="text-base">📄</span>
                                        <span>{{ $file->original_name }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 text-xs rounded bg-blue-50 text-blue-800 font-semibold">
                                        {{ $file->extension }}
                                    </span>
                                    <span class="text-xs text-gray-500 ml-1.5">
                                        {{ $file->bucket->name }}{{ $file->folder ? '/' . collect($file->folder->breadcrumbs())->pluck('name')->implode('/') : '' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-gray-500 text-xs">{{ $file->formatted_size }}</td>
                                <td class="py-3 px-4 text-right space-x-3">
                                    <a href=<a href="{{ $file->file_url }}" target="_blank" class="text-xs font-medium text-blue-600 hover:underline">Lihat</a>
                                       class="text-xs font-medium text-blue-600 hover:underline">Lihat</a>
                                    <form method="POST" action="{{ route('files.destroy', $file) }}" class="inline"
                                          onsubmit="return confirm('Hapus file {{ $file->original_name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs text-red-600 hover:underline">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </main>

    <!-- MODAL BUAT BUCKET -->
    <div id="modalBucket" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl max-w-sm w-full p-5 shadow-lg">
            <h2 class="font-bold text-gray-800 mb-1">Buat Bucket Baru</h2>
            <p class="text-xs text-gray-500 mb-3">Contoh: bucket-akademik, bucket-dosen</p>
            <form method="POST" action="{{ route('buckets.store') }}">
                @csrf
                <input id="inputBucketName" type="text" name="name" required placeholder="bucket-akademik"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-4 focus:outline-none focus:border-blue-600">
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal('modalBucket')"
                        class="px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                    <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white px-4 py-1.5 rounded-lg text-sm font-medium">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL BUAT FOLDER -->
    @if($activeBucket)
    <div id="modalFolder" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-xl max-w-sm w-full p-5 shadow-lg">
            <h2 class="font-bold text-gray-800 mb-1">Buat Folder Baru</h2>
            <p class="text-xs text-gray-500 mb-3">Lokasi: {{ $activeBucket->name }}{{ $activeFolder ? '/' . $activeFolder->name : '' }}</p>
            <form method="POST" action="{{ route('folders.store', $activeBucket) }}">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $activeFolder?->id }}">
                <input id="inputFolderName" type="text" name="name" required placeholder="Data_Mahasiswa"
                    class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm mb-4 focus:outline-none focus:border-blue-600">
                <div class="flex justify-end gap-2">
                    <button type="button" onclick="closeModal('modalFolder')"
                        class="px-3 py-1.5 text-sm text-gray-600 hover:bg-gray-100 rounded-lg">Batal</button>
                    <button type="submit" class="bg-blue-700 hover:bg-blue-800 text-white px-4 py-1.5 rounded-lg text-sm font-medium">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <script>
        function openModal(modalId, inputId) {
            document.getElementById(modalId).classList.remove('hidden');
            setTimeout(() => document.getElementById(inputId)?.focus(), 50);
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.add('hidden');
        }

        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileInput');
        const uploadForm = document.getElementById('uploadForm');

        if (dropZone) {
            ['dragenter', 'dragover'].forEach(evt => {
                dropZone.addEventListener(evt, e => {
                    e.preventDefault();
                    dropZone.classList.add('border-blue-600', 'bg-blue-50');
                });
            });

            ['dragleave', 'drop'].forEach(evt => {
                dropZone.addEventListener(evt, e => {
                    e.preventDefault();
                    dropZone.classList.remove('border-blue-600', 'bg-blue-50');
                });
            });

            dropZone.addEventListener('drop', e => {
                if (e.dataTransfer.files.length) {
                    fileInput.files = e.dataTransfer.files;
                    uploadForm.submit();
                }
            });
        }
    </script>
</body>
</html>