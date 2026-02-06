<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('gmail.inbox') }}" class="text-gray-500 hover:text-gray-700">
                ← Back to Inbox
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    
                    <h1 class="text-2xl font-bold text-gray-900 mb-4">
                        {{ $email['subject'] }}
                    </h1>

                    <div class="flex items-center gap-4 mb-6 pb-4 border-b">
                        <div class="w-10 h-10 bg-blue-500 rounded-full flex items-center justify-center text-white font-semibold">
                            {{ strtoupper(substr($email['from']['name'] ?? $email['from']['email'], 0, 1)) }}
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">
                                {{ $email['from']['name'] ?? $email['from']['email'] }}
                            </p>
                            <p class="text-sm text-gray-500">
                                {{ $email['from']['email'] }} • {{ $email['date'] }}
                            </p>
                        </div>
                    </div>

                    <div class="prose max-w-none">
                        {!! $email['body'] !!}
                    </div>

                </div>
            </div>
        </div>
    </div>
</x-app-layout>