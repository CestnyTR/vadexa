<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Alacak Düzenle</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                <form method="POST" action="{{ route('receivables.update', $receivable) }}">
                    @csrf
                    @method('PUT')
                    @include('receivables._form')
                </form>

                <x-attachments :model="$receivable" type="receivable" />
            </div>
        </div>
    </div>
</x-app-layout>
