@php
    $lastDate = $lastDate ?? null;
    $firstUnreadId = $firstUnreadId ?? null;
    $editableIds = collect($editableIds ?? []);
    $filterable = $filterable ?? false;
    $lastMessage = $previous ?? null;
    $todayDate = now()->toDateString();
    $yesterdayDate = now()->subDay()->toDateString();
@endphp

@foreach($messages as $msg)
    @php
        $mine = (int) $msg->sender_id === (int) auth()->id();
        $msgDate = $msg->created_at->toDateString();
        $dateLabel = $msgDate === $todayDate
            ? 'Hari ini'
            : ($msgDate === $yesterdayDate ? 'Kemarin' : $msg->created_at->translatedFormat('d M Y'));
        $showDate = $lastDate !== $msgDate;
        $showUnread = !is_null($firstUnreadId) && (int) $msg->id === (int) $firstUnreadId;
        $grouped = ! $showDate && ! $showUnread && $lastMessage
            && (int) $lastMessage->sender_id === (int) $msg->sender_id
            && $lastMessage->created_at->toDateString() === $msgDate
            && $lastMessage->created_at->diffInMinutes($msg->created_at) < 5;
        $canEdit = $mine && $editableIds->contains($msg->id);
    @endphp

    <div class="{{ $grouped ? 'mt-1.5' : 'mt-4' }} first:mt-0"
         @if($filterable) x-show="!topicFilter || topicFilter === @js($msg->category)" @endif>
        @if($showDate)
            <div class="mb-3 flex items-center gap-3 py-1">
                <span class="h-px flex-1 bg-slate-200/70 dark:bg-white/10"></span>
                <span class="rounded-full border border-slate-200/70 bg-white/80 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-slate-500 shadow-sm backdrop-blur dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-400">{{ $dateLabel }}</span>
                <span class="h-px flex-1 bg-slate-200/70 dark:bg-white/10"></span>
            </div>
        @endif

        @if($showUnread)
            <div class="mb-3 flex items-center gap-3 py-1" role="separator" aria-label="Pesan baru">
                <span class="h-px flex-1 bg-primary-200 dark:bg-primary-500/30"></span>
                <span class="rounded-full border border-primary-200/70 bg-primary-50 px-3 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-primary-600 dark:border-primary-500/20 dark:bg-primary-500/10 dark:text-primary-300">Pesan baru</span>
                <span class="h-px flex-1 bg-primary-200 dark:bg-primary-500/30"></span>
            </div>
        @endif

        <x-chat-bubble
            :mine="$mine"
            :message="$msg->message"
            :category="$msg->category"
            :time="$msg->created_at->translatedFormat('H:i')"
            :read="$mine ? !is_null($msg->read_at) : null"
            :grouped="$grouped" />

        @if($canEdit)
            <div class="mt-1.5 {{ $mine ? 'ml-auto' : 'mr-auto' }} w-full max-w-[85%] sm:max-w-[78%]" x-data="{ editing: false }">
                <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                    <button type="button" @click="editing = !editing"
                            class="inline-flex items-center gap-1 rounded-full px-2 py-1 text-[10px] font-bold text-slate-400 transition hover:bg-slate-100 hover:text-primary-600 dark:hover:bg-white/5 dark:hover:text-primary-300">
                        <i class="ri-pencil-line"></i>
                        <span x-text="editing ? 'Batal ubah' : 'Ubah pertanyaan'">Ubah pertanyaan</span>
                    </button>
                </div>

                <form x-show="editing" x-cloak method="POST" action="{{ route('tenant.inquiries.update', $msg) }}"
                      class="mt-1.5 rounded-2xl border border-primary-200/80 bg-primary-50/70 p-3 dark:border-primary-500/20 dark:bg-primary-500/10">
                    @csrf
                    @method('PUT')
                    <label for="edit-message-{{ $msg->id }}" class="sr-only">Ubah pertanyaan</label>
                    <textarea id="edit-message-{{ $msg->id }}" name="message" rows="2" required maxlength="2000"
                              class="block w-full resize-none rounded-xl border border-primary-200/80 bg-white px-3 py-2 text-sm leading-relaxed text-slate-900 outline-none transition focus:border-primary-400 focus:ring-4 focus:ring-primary-500/10 dark:border-primary-500/20 dark:bg-surface-elevated dark:text-slate-50">{{ $msg->message }}</textarea>
                    @error('message')
                        <p role="alert" class="mt-1.5 text-[11px] font-medium text-red-500">{{ $message }}</p>
                    @enderror
                    <div class="mt-2 flex items-center justify-between gap-3">
                        <p class="text-[10px] font-medium text-slate-500 dark:text-slate-400">
                            <i class="ri-information-line"></i> Bisa diubah sampai owner membalas.
                        </p>
                        <button type="submit" class="btn-primary px-3 py-1.5 text-xs">Simpan</button>
                    </div>
                </form>
            </div>
        @endif
    </div>

    @php
        $lastDate = $msgDate;
        $lastMessage = $msg;
    @endphp
@endforeach
