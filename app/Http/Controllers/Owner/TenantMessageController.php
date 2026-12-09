<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMessageRequest;
use App\Models\Kos;
use App\Models\Message;
use App\Models\Penghuni;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;

class TenantMessageController extends Controller
{
    /**
     * Inbox chat tenant: semua thread per kos (penghuni aktif + riwayat
     * tanya/kos lain). Thread terpisah per kos — tidak digabung antar owner.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $penghunis = Penghuni::where('user_id', $user->id)
            ->where('status', 'active')
            ->with(['kos.owner', 'kamar'])
            ->get();

        $threads = $this->threadSummaries($user, $penghunis);

        $kos = null;
        $owner = null;
        $messages = collect();
        $penghuni = null;
        $firstUnreadId = null;

        $requestedKosId = (int) $request->query('kos');
        $activeThread = $requestedKosId
            ? $threads->firstWhere('kos_id', $requestedKosId)
            : null;

        // Kos yang belum punya riwayat tetap bisa dibuka sebagai thread baru
        // (pre-sales) tanpa harus menjadi penghuni aktif. Ini juga menjaga
        // tautan lama /tenant/inquiries/{kos} tetap masuk ke thread yang sama.
        if (! $activeThread && $requestedKosId) {
            $preKos = Kos::with('owner')->whereKey($requestedKosId)->first();

            if ($preKos && $preKos->isPublished() && $preKos->owner && $preKos->owner->isOwner()
                && (int) $preKos->owner->id !== (int) $user->id) {
                $activeThread = [
                    'kos' => $preKos,
                    'owner' => $preKos->owner,
                    'kos_id' => (int) $preKos->id,
                    'last_message' => null,
                    'last_at' => null,
                    'last_sender_id' => null,
                    'unread' => 0,
                    'is_active_stay' => false,
                ];

                // Tampilkan thread baru di daftar kiri agar konteksnya jelas.
                $threads = collect([$activeThread])
                    ->merge($threads)
                    ->unique('kos_id')
                    ->values();
            }
        }

        if (! $activeThread) {
            $activeThread = $threads->firstWhere('is_active_stay', true) ?? $threads->first();
        }

        if ($activeThread) {
            $kos = $activeThread['kos'];
            $owner = $activeThread['owner'];
            $penghuni = $penghunis->firstWhere('kos_id', $kos->id);

            $messages = Message::with('sender')
                ->forKos((int) $kos->id)
                ->forOwner((int) $owner->id)
                ->between((int) $user->id, (int) $owner->id)
                ->orderBy('id')
                ->get();

            // Simpan id pesan masuk pertama yang belum dibaca sebelum
            // ditandai read, agar view bisa menampilkan pemisah "Pesan baru".
            $firstUnreadId = Message::forKos((int) $kos->id)
                ->forOwner((int) $owner->id)
                ->between((int) $user->id, (int) $owner->id)
                ->unread((int) $user->id)
                ->min('id');
            $firstUnreadId = $firstUnreadId ? (int) $firstUnreadId : null;

            // Hanya thread yang benar-benar dibuka yang ditandai read.
            Message::forKos((int) $kos->id)
                ->forOwner((int) $owner->id)
                ->between((int) $user->id, (int) $owner->id)
                ->unread((int) $user->id)
                ->update(['read_at' => now()]);

            // Thread yang baru dibuka tidak lagi menampilkan badge unread
            // di daftar samping pada render yang sama.
            $threads = $threads->map(function (array $thread) use ($kos) {
                if ((int) $thread['kos_id'] === (int) $kos->id) {
                    $thread['unread'] = 0;
                }

                return $thread;
            });
        }

        $preSalesKos = collect();
        if (! $kos) {
            $preSalesKos = Kos::with('owner')->published()->whereHas('owner', fn ($q) => $q->where('role', 'owner'))->where('owner_id', '!=', $user->id)->latest()->take(6)->get();
        }

        $editableIds = collect();
        $threadCategories = collect();

        if ($kos && $owner) {
            // Pertanyaan sendiri masih bisa diubah selama owner belum membalas
            // sesudahnya pada thread kos yang sama.
            $ownerReplyIds = Message::forKos((int) $kos->id)
                ->forOwner((int) $owner->id)
                ->where('sender_id', (int) $owner->id)
                ->pluck('id');

            $editableIds = $messages
                ->filter(fn (Message $message) => (int) $message->sender_id === (int) $user->id
                    && ! $ownerReplyIds->contains(fn ($id) => $id > $message->id))
                ->map(fn (Message $message) => (int) $message->id)
                ->values();

            $threadCategories = $messages->pluck('category')->filter()->unique()->values();
        }

        return view('tenant.messages.index', compact(
            'penghuni',
            'kos',
            'owner',
            'messages',
            'threads',
            'preSalesKos',
            'firstUnreadId',
            'editableIds',
            'threadCategories',
        ));
    }

    /**
     * Ringkasan thread per kos untuk kolom daftar chat tenant.
     */
    private function threadSummaries(User $user, $penghunis)
    {
        $messagedKosIds = Message::whereNotNull('owner_id')
            ->where(function ($q) use ($user) {
                $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
            })->pluck('kos_id')->unique()->filter();

        $kosIds = $penghunis->pluck('kos_id')->merge($messagedKosIds)->unique()->filter()->values();

        if ($kosIds->isEmpty()) {
            return collect();
        }

        $kosList = Kos::with('owner')->whereIn('id', $kosIds)->get()->keyBy('id');

        $messagesByKos = Message::with('owner')
            ->whereIn('kos_id', $kosIds)
            ->whereNotNull('owner_id')
            ->where(function ($q) use ($user) {
                $q->where('sender_id', $user->id)->orWhere('receiver_id', $user->id);
            })
            ->orderBy('id')
            ->get()
            ->groupBy('kos_id');

        return $kosIds
            ->map(function ($kosId) use ($kosList, $messagesByKos, $penghunis, $user) {
                $kosItem = $kosList->get($kosId);
                if (! $kosItem) {
                    return null;
                }

                $group = ($messagesByKos->get($kosId) ?? collect())
                    ->filter(fn (Message $message) => $this->involvesUserAndOwner($message, (int) $user->id, (int) ($message->owner_id ?? 0)));

                // Owner percakapan berasal dari kolom messages.owner_id.
                // Fallback ke pemilik kos hanya untuk hunian aktif tanpa pesan.
                $threadOwner = $group->last()?->owner ?? $kosItem->owner;
                if (! $threadOwner) {
                    return null;
                }

                $isActiveStay = $penghunis->contains('kos_id', $kosItem->id);
                if ($group->isEmpty() && ! $isActiveStay) {
                    return null;
                }

                $latest = $group->last();

                return [
                    'kos' => $kosItem,
                    'owner' => $threadOwner,
                    'kos_id' => (int) $kosItem->id,
                    'last_message' => $latest?->message,
                    'last_at' => $latest?->created_at,
                    'last_sender_id' => $latest?->sender_id,
                    'unread' => $group->filter(fn (Message $message) => (int) $message->receiver_id === (int) $user->id && $message->read_at === null)->count(),
                    'is_active_stay' => $isActiveStay,
                ];
            })
            ->filter()
            ->sortBy([
                fn (array $a, array $b) => ((int) $b['is_active_stay'] <=> (int) $a['is_active_stay']),
                fn (array $a, array $b) => optional($b['last_at'])->timestamp <=> optional($a['last_at'])->timestamp,
            ])
            ->values();
    }

    /**
     * Form "Tanya Owner" untuk pencari kos: tenant login TANPA harus
     * menjadi penghuni aktif. Kos tujuan diambil dari route binding.
     */
    public function ask(Kos $kos)
    {
        abort_unless($kos->isPublished(), 404);

        // Tampilkan owner percakapan (messages.owner_id) agar konsisten dengan
        // tujuan pengiriman askStore setelah kepemilikan kos berpindah.
        $owner = $this->conversationOwner($kos, (int) auth()->id());
        abort_unless($owner && $owner->isOwner(), 403, 'Owner kos tidak ditemukan.');

        return view('tenant.messages.ask', compact('kos', 'owner'));
    }

    /**
     * Simpan pertanyaan pencari kos. receiver_id diturunkan server-side
     * dari owner kos — tidak dipercaya dari input client.
     */
    public function askStore(StoreMessageRequest $request, Kos $kos)
    {
        $user = $request->user();

        abort_unless($kos->isPublished(), 404);

        $owner = $this->conversationOwner($kos, (int) $user->id);
        abort_unless($owner && $owner->isOwner(), 403, 'Owner kos tidak ditemukan.');
        abort_if((int) $owner->id === (int) $user->id, 403);

        Message::create([
            'kos_id' => $kos->id,
            'owner_id' => $owner->id,
            'sender_id' => $user->id,
            'receiver_id' => $owner->id,
            'category' => $request->filled('category') ? $request->category : null,
            'message' => $request->message,
            'read_at' => null,
        ]);

        NotificationService::messageSent(
            (int) $owner->id,
            $user->name,
            $kos->name,
            route('owner.messages.show', ['tenant' => $user, 'kos' => $kos->id])
        );

        return redirect()->route('tenant.messages.index', ['kos' => $kos->id])
            ->with('success', 'Balasan owner akan muncul di thread ini. Kamu akan mendapat notifikasi saat owner membalas.')
            ->with('chat_status', 'sent');
    }

    /**
     * Tautan lama "Pertanyaan Saya" dipertahankan sebagai alias ke inbox chat
     * utama. Daftar ini TIDAK menandai pesan read — read hanya terjadi saat
     * thread yang benar-benar dibuka.
     */
    public function inquiries(Request $request)
    {
        return redirect()->route('tenant.messages.index', array_filter([
            'kos' => $request->query('kos'),
        ]));
    }

    /**
     * Tautan lama thread pertanyaan diarahkan ke thread chat utama.
     */
    public function inquiryShow(Kos $kos)
    {
        abort_unless($kos->isPublished(), 404);

        $owner = $this->conversationOwner($kos, (int) auth()->id());
        abort_unless($owner && $owner->isOwner(), 403, 'Owner kos tidak ditemukan.');

        return redirect()->route('tenant.messages.index', ['kos' => $kos->id]);
    }

    /**
     * Ringkasan thread untuk polling — per kos aktif (query ?kos=).
     */
    public function latest(Request $request)
    {
        [$user, $kos, $owner] = $this->resolvePollThread($request);

        $since = (int) request()->input('since', 0);
        $base = Message::forKos((int) $kos->id)
            ->forOwner((int) $owner->id)
            ->between((int) $user->id, (int) $owner->id);

        return response()->json([
            'data' => [
                'latest_id' => (int) (clone $base)->orderByDesc('id')->value('id'),
                'new_count' => (clone $base)->where('id', '>', $since)->where('sender_id', (int) $owner->id)->count(),
                'unread' => (clone $base)->unread((int) $user->id)->count(),
            ],
        ]);
    }

    /**
     * Feed pesan baru untuk append tanpa reload halaman.
     * Hanya pesan pada thread aktif yang diotorisasi.
     */
    public function feed(Request $request)
    {
        [$user, $kos, $owner] = $this->resolvePollThread($request);

        $since = (int) $request->input('since', 0);
        $base = Message::forKos((int) $kos->id)
            ->forOwner((int) $owner->id)
            ->between((int) $user->id, (int) $owner->id);

        $lastBefore = (clone $base)
            ->where('id', '<=', $since)
            ->latest('id')
            ->first();

        $newMessages = (clone $base)
            ->where('id', '>', $since)
            ->with('sender')
            ->orderBy('id')
            ->get();

        // Saat pesan baru ditampilkan, pesan masuk dianggap sudah dibaca.
        (clone $base)
            ->where('id', '>', $since)
            ->unread((int) $user->id)
            ->update(['read_at' => now()]);

        $html = $newMessages->isEmpty()
            ? ''
            : view('tenant.messages.partials.messages', [
                'messages' => $newMessages,
                'firstUnreadId' => null,
                'lastDate' => $lastBefore?->created_at?->toDateString(),
                'previous' => $lastBefore,
            ])->render();

        return response()->json([
            'data' => [
                'html' => $html,
                'latest_id' => (int) (clone $base)->orderByDesc('id')->value('id'),
                'new_count' => $newMessages->where('sender_id', (int) $owner->id)->count(),
            ],
        ]);
    }

    /**
     * Resolusi thread polling yang sama untuk latest & feed.
     *
     * @return array{0: User, 1: Kos, 2: User}
     */
    private function resolvePollThread(Request $request): array
    {
        $user = $request->user();
        $kosId = $request->query('kos');

        if ($kosId) {
            $kos = Kos::whereKey($kosId)->with('owner')->first();
            abort_unless($kos && $kos->isPublished(), 403);

            // Owner percakapan diambil dari pesan terakhir (kolom owner_id).
            // Fallback ke pemilik kos untuk thread yang belum punya pesan.
            $owner = $this->conversationOwner($kos, (int) $user->id);
            abort_unless($owner && $owner->isOwner(), 403);

            abort_unless($this->canChatWithKos($user, $kos, $owner), 403);
        } else {
            $penghuni = Penghuni::where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            abort_unless($penghuni, 403);

            $kos = Kos::whereKey($penghuni->kos_id)->with('owner')->first();
            abort_unless($kos && $kos->status === 'active', 403);

            // Fallback BC tanpa ?kos=: tetap utamakan owner percakapan.
            $owner = $this->conversationOwner($kos, (int) $user->id);
            abort_unless($owner && $owner->isOwner(), 403);
        }

        return [$user, $kos, $owner];
    }

    /**
     * Edit pertanyaan milik sendiri selama owner belum membalas
     * sesudahnya pada thread kos yang sama.
     */
    public function inquiryUpdate(Request $request, Message $message)
    {
        $user = $request->user();
        $this->authorize('update', $message);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
            'category' => ['sometimes', 'nullable', 'string', 'in:'.implode(',', array_keys(Message::CATEGORIES))],
        ]);

        $replied = Message::where('kos_id', $message->kos_id)
            ->where('owner_id', $message->owner_id)
            ->where('sender_id', $message->receiver_id)
            ->where('id', '>', $message->id)
            ->exists();
        abort_if($replied, 422, 'Pertanyaan sudah dibalas owner sehingga tidak dapat diubah.');

        $message->update([
            'message' => $validated['message'],
            'category' => $validated['category'] ?? $message->category,
        ]);

        return redirect()->route('tenant.messages.index', ['kos' => $message->kos_id])
            ->with('success', 'Pertanyaan berhasil diubah.')
            ->with('chat_status', 'updated');
    }

    public function store(StoreMessageRequest $request)
    {
        $user = $request->user();
        $kosId = $request->input('kos_id');

        if ($kosId) {
            $kos = Kos::whereKey($kosId)->with('owner')->first();
            abort_unless($kos && $kos->isPublished(), 403, 'Kos tidak ditemukan.');

            // Lanjutkan thread dengan owner percakapan (messages.owner_id),
            // bukan pemilik kos saat ini yang mungkin sudah berpindah.
            $owner = $this->conversationOwner($kos, (int) $user->id);
            abort_unless($owner && $owner->isOwner(), 403, 'Owner kos tidak ditemukan.');
            abort_unless($this->canChatWithKos($user, $kos, $owner), 403, 'Anda tidak memiliki akses chat ke kos ini.');
        } else {
            // BC: fallback ke penghuni aktif pertama (tanpa pemilihan kos).
            $penghuni = Penghuni::where('user_id', $user->id)->where('status', 'active')->first();
            abort_unless($penghuni, 403, 'Anda tidak memiliki hunian aktif.');

            $kos = Kos::whereKey($penghuni->kos_id)->with('owner')->first();
            abort_unless($kos && $kos->status === 'active', 403, 'Kos tidak ditemukan.');

            $owner = $this->conversationOwner($kos, (int) $user->id);
            abort_unless($owner && $owner->isOwner(), 403, 'Owner kos tidak ditemukan.');
        }

        Message::create([
            'kos_id' => $kos->id,
            'owner_id' => $owner->id,
            'sender_id' => $user->id,
            'receiver_id' => $owner->id,
            'category' => $request->filled('category') ? $request->category : null,
            'message' => $request->message,
            'read_at' => null,
        ]);

        NotificationService::messageSent(
            (int) $owner->id,
            $user->name,
            $kos->name,
            route('owner.messages.show', ['tenant' => $user, 'kos' => $kos->id])
        );

        return redirect()->route('tenant.messages.index', ['kos' => $kos->id])
            ->with('success', 'Balasan owner akan muncul di thread ini. Kamu akan mendapat notifikasi saat owner membalas.')
            ->with('chat_status', 'sent');
    }

    /**
     * Owner percakapan untuk pasangan (tenant, kos). Sumber kebenaran adalah
     * kolom `messages.owner_id`; `kos.owner_id` hanya fallback saat thread
     * belum pernah ada. Dengan begitu chat tetap milik owner percakapan
     * meskipun kepemilikan kos sudah berpindah tangan.
     */
    private function conversationOwner(Kos $kos, int $userId): ?User
    {
        $threadOwner = Message::forKos((int) $kos->id)
            ->whereNotNull('owner_id')
            ->where(function ($q) use ($userId) {
                $q->where('sender_id', $userId)->orWhere('receiver_id', $userId);
            })
            ->latest('id')
            ->first()?->owner;

        return $threadOwner ?? $kos->owner;
    }

    private function involvesUserAndOwner(Message $message, int $userId, int $ownerId): bool
    {
        return ((int) $message->sender_id === $userId && (int) $message->receiver_id === $ownerId)
            || ((int) $message->sender_id === $ownerId && (int) $message->receiver_id === $userId);
    }

    /**
     * Pre-sales: tenant boleh chat ke kos aktif dengan owner valid,
     * tanpa harus penghuni aktif atau riwayat pesan. Validasi kos aktif
     * + owner valid tetap wajib (caller memverifikasi sebelum invoke).
     */
    private function canChatWithKos($user, Kos $kos, $owner): bool
    {
        $isPenghuni = Penghuni::where('user_id', $user->id)
            ->where('kos_id', $kos->id)
            ->where('status', 'active')
            ->exists();

        if ($isPenghuni) {
            return true;
        }

        if (Message::where('kos_id', $kos->id)
            ->forOwner((int) $owner->id)
            ->between((int) $user->id, (int) $owner->id)
            ->exists()) {
            return true;
        }

        return $kos->status === 'active'
            && $owner && $owner->isOwner()
            && (int) $owner->id !== (int) $user->id;
    }
}
