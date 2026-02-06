<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Connect Outlook
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-center">

                    @if(session('error'))
                        <div class="mb-4 p-4 bg-red-100 text-red-700 rounded">
                            {{ session('error') }}
                        </div>
                    @endif

                    <div class="mb-6">
                        <svg class="mx-auto h-16 w-16 text-blue-600" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M2 4.5A1.5 1.5 0 0 1 3.5 3h7A1.5 1.5 0 0 1 12 4.5v15A1.5 1.5 0 0 1 10.5 21h-7A1.5 1.5 0 0 1 2 19.5v-15zm11 0A1.5 1.5 0 0 1 14.5 3h6A1.5 1.5 0 0 1 22 4.5v10A1.5 1.5 0 0 1 20.5 16h-6A1.5 1.5 0 0 1 13 14.5v-10z"/>
                        </svg>
                    </div>

                    <h3 class="text-lg font-medium text-gray-900 mb-2">
                        Connect your Outlook Account
                    </h3>

                    <p class="text-gray-600 mb-6">
                        Click the button below to connect your Outlook and access your inbox.
                    </p>

                    <a href="{{ route('outlook.redirect') }}"
                       class="inline-flex items-center px-6 py-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg shadow-md transition">
                        Connect with Microsoft
                    </a>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>
