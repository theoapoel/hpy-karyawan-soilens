{{-- Notifikasi toast global: dipicu lewat event 'toast' (Livewire atau JS).
     Masuk dengan pegas dari kanan (x-motion="toast"), keluar lebih cepat lewat window.hpyMotion.leave(). --}}
<div x-data="{
        items: [],
        push(detail) {
            const id = Date.now() + Math.random();
            this.items.push({ id, type: detail.type || 'success', message: detail.message || '' });
            setTimeout(() => this.remove(id), 4500);
        },
        async remove(id) {
            const el = document.getElementById('toast-' + id);
            if (el && window.hpyMotion) await window.hpyMotion.leave(el, 'toast');
            this.items = this.items.filter(i => i.id !== id);
        }
     }"
     @toast.window="push($event.detail)"
     class="pointer-events-none fixed bottom-4 right-4 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2"
     role="status" aria-live="polite">

    <template x-for="item in items" :key="item.id">
        <div x-motion="toast" :id="'toast-' + item.id"
             class="pointer-events-auto flex items-start gap-3 rounded-xl border border-edge bg-surface p-4 shadow-xl">
            <span class="mt-0.5 shrink-0"
                  :class="{
                      'text-success': item.type === 'success',
                      'text-danger': item.type === 'error',
                      'text-warning': item.type === 'warning',
                      'text-primary': item.type === 'info'
                  }" aria-hidden="true">
                <svg x-show="item.type === 'success'" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M12 21a9 9 0 110-18 9 9 0 010 18zM8.5 12l2.5 2.5 4.5-5"/>
                </svg>
                <svg x-show="item.type === 'error'" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M12 21a9 9 0 110-18 9 9 0 010 18zM9 9l6 6M15 9l-6 6"/>
                </svg>
                <svg x-show="item.type === 'warning'" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M12 9v4M12 17h.01M10.3 3.9L2.4 18a2 2 0 001.7 3h15.8a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/>
                </svg>
                <svg x-show="item.type === 'info'" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                    <path d="M12 21a9 9 0 110-18 9 9 0 010 18zM12 8h.01M11 12h1v4h1"/>
                </svg>
            </span>
            <p class="flex-1 pt-0.5 text-sm text-bright" x-text="item.message"></p>
            <button type="button" @click="remove(item.id)" class="icon-btn -mr-2 -mt-2 h-8 w-8" aria-label="Tutup notifikasi">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M6 6l12 12M18 6L6 18"></path>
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
