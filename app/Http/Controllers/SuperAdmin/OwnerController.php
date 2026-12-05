<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\OwnerProfile;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OwnerController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', User::class);

        $query = User::where('role', 'owner')
            ->with('ownerProfile')
            ->withCount('ownedKos', 'penghunis', 'bookings');

        if ($request->user()->isAdmin()) {
            $kosIds = $request->user()->assignedKos()->pluck('kos.id');
            $query->whereHas('ownedKos', fn ($q) => $q->whereIn('id', $kosIds));
        }

        $query->with(['ownedKos' => fn ($q) => $q->select('kos.id', 'kos.name', 'kos.status')]);

        if ($request->filled('search')) {
            $search = addcslashes($request->search, '%_');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%');
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('verification')
            && in_array($request->verification, ['pending', 'verified', 'rejected', 'unverified'], true)) {
            if ($request->verification === 'unverified') {
                $query->where(function ($q) {
                    $q->whereDoesntHave('ownerProfile')
                        ->orWhereHas('ownerProfile', fn ($p) => $p->whereIn('verification_status', [
                            OwnerProfile::STATUS_PENDING,
                            OwnerProfile::STATUS_REJECTED,
                        ]));
                });
            } else {
                $query->whereHas('ownerProfile', fn ($q) => $q->where('verification_status', $request->verification));
            }
        }

        if ($request->filled('has_kos')) {
            $query->has('ownedKos');
        }

        $owners = $query->latest()->paginate(15)->withQueryString();

        return view('super-admin.owners.index', compact('owners'));
    }

    public function show(User $owner)
    {
        $owner = $this->ownerOrAbort($owner);

        $this->authorize('view', $owner);

        $owner->load([
            'ownerProfile.verifiedBy',
            'ownedKos' => fn ($q) => $q->withCount('kamar'),
        ]);

        $kosCount = $owner->ownedKos()->count();
        $kamarCount = $owner->ownedKos->sum(fn ($kos) => $kos->kamar_count);
        $tenantCount = $owner->penghunis()->count();
        $bookingCount = $owner->bookings()->count();

        $kosIds = $owner->ownedKos->pluck('id');
        $totalRevenue = Pembayaran::whereHas('penghuni', fn ($q) => $q->whereIn('kos_id', $kosIds))
            ->where('verification_status', 'approved')
            ->sum('amount');
        $pendingPayments = Pembayaran::whereHas('penghuni', fn ($q) => $q->whereIn('kos_id', $kosIds))
            ->where('verification_status', 'pending')
            ->count();

        return view('super-admin.owners.show', ['user' => $owner, 'kosCount' => $kosCount, 'kamarCount' => $kamarCount, 'tenantCount' => $tenantCount, 'bookingCount' => $bookingCount, 'totalRevenue' => $totalRevenue, 'pendingPayments' => $pendingPayments]);
    }

    public function activate(User $owner)
    {
        $owner = $this->ownerOrAbort($owner);

        $this->authorize('toggleActive', $owner);

        abort_if($owner->is_active, 400, 'Owner sudah aktif.');

        $owner->update(['is_active' => true]);

        AuditLogService::log('Activate', 'Owner', "Owner {$owner->name} diaktifkan", data: ['user_id' => $owner->id]);

        return redirect()->route('super-admin.owners.index')->with('success', "Owner {$owner->name} berhasil diaktifkan.");
    }

    public function deactivate(User $owner)
    {
        $owner = $this->ownerOrAbort($owner);

        $this->authorize('toggleActive', $owner);

        abort_if(! $owner->is_active, 400, 'Owner sudah nonaktif.');

        $owner->update(['is_active' => false]);

        AuditLogService::log('Deactivate', 'Owner', "Owner {$owner->name} dinonaktifkan", data: ['user_id' => $owner->id]);

        return redirect()->route('super-admin.owners.index')->with('success', "Owner {$owner->name} berhasil dinonaktifkan.");
    }

    public function approveVerification(User $owner)
    {
        $owner = $this->ownerOrAbort($owner);

        $this->authorize('verifyOwner', $owner);

        $profile = $owner->ownerProfile()->first();

        if (! $profile) {
            return back()->with('error', "{$owner->name} belum mengirim data verifikasi.");
        }

        if ($profile->isVerified()) {
            return back()->with('info', "{$owner->name} sudah terverifikasi.");
        }

        if (! filled($profile->id_card_number) || ! filled($profile->id_card_image)) {
            return back()->with('error', "{$owner->name} belum melengkapi data identitas (NIK dan foto KTP).");
        }

        $profile->update([
            'verification_status' => OwnerProfile::STATUS_VERIFIED,
            'rejection_reason' => null,
            'verified_at' => now(),
            'verified_by' => auth()->id(),
        ]);

        try {
            AuditLogService::approve(
                'Verifikasi Owner',
                "Verifikasi owner {$owner->name} disetujui",
                ['owner_id' => $owner->id, 'verified_by' => auth()->id()]
            );
        } catch (\Throwable $e) {
            \Log::warning('Owner verification approve audit failed: '.$e->getMessage());
        }

        try {
            NotificationService::ownerVerificationApproved($owner->id);
        } catch (\Throwable $e) {
            \Log::warning('Owner verification approve notification failed: '.$e->getMessage());
        }

        return redirect()
            ->route('super-admin.owners.show', $owner)
            ->with('success', "Verifikasi owner {$owner->name} disetujui.");
    }

    public function rejectVerification(Request $request, User $owner)
    {
        $owner = $this->ownerOrAbort($owner);

        $this->authorize('verifyOwner', $owner);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        $profile = $owner->ownerProfile()->first();

        if (! $profile) {
            return back()->with('error', "{$owner->name} belum mengirim data verifikasi.");
        }

        $profile->update([
            'verification_status' => OwnerProfile::STATUS_REJECTED,
            'rejection_reason' => $validated['reason'],
            'verified_at' => null,
            'verified_by' => null,
        ]);

        try {
            AuditLogService::reject(
                'Verifikasi Owner',
                "Verifikasi owner {$owner->name} ditolak: {$validated['reason']}",
                ['owner_id' => $owner->id, 'reason' => $validated['reason']]
            );
        } catch (\Throwable $e) {
            \Log::warning('Owner verification reject audit failed: '.$e->getMessage());
        }

        try {
            NotificationService::ownerVerificationRejected($owner->id, $validated['reason']);
        } catch (\Throwable $e) {
            \Log::warning('Owner verification reject notification failed: '.$e->getMessage());
        }

        return redirect()
            ->route('super-admin.owners.show', $owner)
            ->with('success', "Verifikasi owner {$owner->name} ditolak.");
    }

    public function idCard(User $owner): StreamedResponse
    {
        $owner = $this->ownerOrAbort($owner);

        $this->authorize('verifyOwner', $owner);

        $profile = $owner->ownerProfile()->first();

        abort_unless(
            $profile
            && filled($profile->id_card_image)
            && Storage::disk('private')->exists($profile->id_card_image),
            404
        );

        return Storage::disk('private')->response($profile->id_card_image);
    }

    private function ownerOrAbort(User $owner): User
    {
        abort_unless($owner->isOwner(), 404);

        return $owner;
    }
}
