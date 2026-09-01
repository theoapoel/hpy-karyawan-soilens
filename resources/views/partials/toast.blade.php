{{-- Notifikasi toast global: dipicu lewat event 'toast' (Livewire atau JS) --}}
<div x-data="{
        items: [],
        push(detail) {
            const id = Date.now() + Math.random();
            this.items.push({ id, type: detail.type || 'success', message: detail.message || '' });
            setTimeout(() => this.remove(id), 4000);
        },
        remove(id) { this.items = this.items.filter(i => i.id !== id); }
     }"
     @toast.window="push($event.detail)"
     class="fixed bottom-4 right-4 z-50 flex w-80 flex-col gap-2">

    <template x-for="item in items" :key="item.id">
        <div x-transition
             class="flex items-start gap-3 rounded-lg border-l-4 bg-white p-4 shadow-lg"
             :class="{
                'border-success': item.type === 'success',
                'border-danger': item.type === 'error',
                'border-warning': item.type === 'warning',
                'border-secondary': item.type === 'info'
             }">
            <p class="flex-1 text-sm text-dark" x-text="item.message"></p>
            <button type="button" @click="remove(item.id)" class="text-slate-400 hover:text-dark" aria-label="Tutup">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"></path>
                </svg>
            </button>
        </div>
    </template>
</div>

@php
    $flashMap = ['success' => 'success', 'error' => 'error', 'warning' => 'warning', 'info' => 'info'];
@endphp

@foreach ($flashMap as $key => $type)
    @if (session()->has($key))
        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    window.hpyToast(@json($type), @json(session($key)));
                });
            </script>
        @endpush
    @endif
@endforeach
