<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Inbox - {{ $account->email }}
            </h2>
            <div class="flex gap-4">
                <a href="{{ route('gmail.compose') }}" 
                   class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg">
                    Compose
                </a>
                <form action="{{ route('gmail.disconnect') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-700 rounded-lg">
                        Disconnect
                    </button>
                </form>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            
            @if(session('success'))
                <div class="mb-4 p-4 bg-green-100 text-green-700 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="divide-y divide-gray-200">
                    
                    @forelse($emails as $email)
                        <a href="{{ route('gmail.show', $email['id']) }}" 
                           class="block p-4 hover:bg-gray-50 transition {{ $email['is_read'] ? '' : 'bg-blue-50' }}">
                            <div class="flex items-start gap-4">
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="font-semibold text-gray-900 truncate {{ $email['is_read'] ? 'font-normal' : '' }}">
                                            {{ $email['from']['name'] ?? $email['from']['email'] }}
                                        </span>
                                        <span class="text-sm text-gray-500">
                                            {{ $email['date'] }}
                                        </span>
                                    </div>
                                    <p class="text-sm font-medium text-gray-900 truncate {{ $email['is_read'] ? 'font-normal' : '' }}">
                                        {{ $email['subject'] }}
                                    </p>
                                    <p class="text-sm text-gray-500 truncate">
                                        {{ $email['snippet'] }}
                                    </p>
                                </div>
                            </div>
                        </a>
                    @empty
                        <div class="p-8 text-center text-gray-500">
                            No emails found in your inbox.
                        </div>
                    @endforelse

                </div>

                @if($nextPageToken)
                    <div class="p-4 border-t">
                        <a href="{{ route('gmail.inbox', ['page' => $nextPageToken]) }}" 
                           class="text-blue-600 hover:text-blue-800">
                            Load more emails →
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>