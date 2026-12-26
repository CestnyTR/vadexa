@props(['model', 'type'])

@php($files = $model->attachments)

<div class="mt-8 pt-6 border-t border-gray-200 dark:border-gray-700">
    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Dosyalar & Resimler</h3>
    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Dekont, senet, fatura, WhatsApp'tan gelen görseller… (en fazla 5 MB)</p>

    @if($files->isNotEmpty())
        <ul class="mt-3 space-y-2">
            @foreach($files as $file)
                <li class="flex items-center gap-3 p-2 rounded-lg border border-gray-200 dark:border-gray-700">
                    <a href="{{ route('attachments.show', $file) }}" target="_blank" class="shrink-0">
                        @if($file->isImage())
                            <img src="{{ route('attachments.show', $file) }}" alt="{{ $file->original_name }}" class="h-12 w-12 rounded object-cover">
                        @else
                            <span class="flex h-12 w-12 items-center justify-center rounded bg-gray-100 dark:bg-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase">{{ pathinfo($file->original_name, PATHINFO_EXTENSION) ?: 'dosya' }}</span>
                        @endif
                    </a>
                    <div class="min-w-0 flex-1">
                        <a href="{{ route('attachments.show', $file) }}" target="_blank" class="block truncate text-sm text-indigo-600 dark:text-indigo-400 hover:underline">{{ $file->original_name }}</a>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $file->humanSize() }} · {{ $file->created_at->format('d.m.Y') }}</span>
                    </div>
                    <a href="{{ route('attachments.show', [$file, 'download' => 1]) }}" class="text-xs text-gray-600 dark:text-gray-400 hover:underline">İndir</a>
                    <form method="POST" action="{{ route('attachments.destroy', $file) }}" onsubmit="return confirm('Bu dosya silinsin mi?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs text-red-600 dark:text-red-400 hover:underline">Sil</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif

    <form method="POST" action="{{ route('attachments.store') }}" enctype="multipart/form-data" class="mt-3 space-y-2">
        @csrf
        <input type="hidden" name="attachable_type" value="{{ $type }}">
        <input type="hidden" name="attachable_id" value="{{ $model->id }}">
        <input type="file" name="files[]" multiple required
               accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.txt"
               class="block w-full text-sm text-gray-700 dark:text-gray-300 file:mr-3 file:rounded-lg file:border-0 file:bg-gray-100 dark:file:bg-gray-700 file:px-3 file:py-2 file:text-sm file:font-medium file:text-gray-700 dark:file:text-gray-200 hover:file:bg-gray-200">
        <x-input-error :messages="array_merge($errors->get('files'), $errors->get('files.*'), $errors->get('files.0'))" />
        <x-secondary-button type="submit">Yükle</x-secondary-button>
    </form>
</div>
