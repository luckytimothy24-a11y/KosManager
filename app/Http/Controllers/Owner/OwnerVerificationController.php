<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\OwnerVerificationRequest;
use App\Models\OwnerProfile;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Onboarding & verifikasi identitas owner.
 *
 * Kos yang dibuat owner tidak dapat dipublikasikan selama profil owner
 * berstatus pending/rejected. Berkas KTP selalu disimpan di disk privat.
 */
class OwnerVerificationController extends Controller
{
    public function show(Request $request)
    {
        $user = $this->authorizedOwner($request);
        $profile = $this->profileFor($user);

        return view('owner.verification.show', compact('user', 'profile'));
    }

    public function update(OwnerVerificationRequest $request)
    {
        $user = $this->authorizedOwner($request);
        $profile = $this->profileFor($user);

        if ($profile->isVerified()) {
            return redirect()
                ->route('owner.verification.show')
                ->with('info', 'Akun Anda sudah terverifikasi. Data identitas tidak dapat diubah.');
        }

        if (! $profile->id_card_image && ! $request->hasFile('id_card_image')) {
            return back()
                ->withErrors(['id_card_image' => 'Unggah foto KTP untuk mengirim verifikasi.'])
                ->withInput();
        }

        $data = $request->validated();

        if ($request->hasFile('id_card_image')) {
            if ($profile->id_card_image) {
                Storage::disk('private')->delete($profile->id_card_image);
            }

            $data['id_card_image'] = $request->file('id_card_image')->store('owner-ktp', 'private');
        } else {
            unset($data['id_card_image']);
        }

        // Pengajuan ulang (termasuk setelah ditolak) selalu kembali ke pending.
        $data['verification_status'] = OwnerProfile::STATUS_PENDING;
        $data['rejection_reason'] = null;
        $data['verified_at'] = null;
        $data['verified_by'] = null;

        $profile->update($data);

        try {
            AuditLogService::update(
                'Verifikasi Owner',
                "Owner {$user->name} mengirim data verifikasi",
                ['owner_id' => $user->id, 'verification_status' => OwnerProfile::STATUS_PENDING]
            );
        } catch (\Throwable $e) {
            \Log::warning('Owner verification audit failed: '.$e->getMessage());
        }

        try {
            $superAdminIds = User::where('role', 'super_admin')
                ->where('is_active', true)
                ->pluck('id')
                ->all();

            if (! empty($superAdminIds)) {
                NotificationService::ownerVerificationSubmitted(
                    $superAdminIds,
                    $user->name,
                    route('super-admin.owners.show', $user->id)
                );
            }
        } catch (\Throwable $e) {
            \Log::warning('Owner verification notification failed: '.$e->getMessage());
        }

        return redirect()
            ->route('owner.verification.show')
            ->with('success', 'Data verifikasi berhasil dikirim. Mohon tunggu peninjauan Super Admin.');
    }

    /**
     * Hanya owner pemilik berkas yang boleh melihat KTP-nya sendiri.
     * Super Admin memiliki route terpisah di panel owner management.
     */
    public function idCard(Request $request): StreamedResponse
    {
        $user = $this->authorizedOwner($request);
        $profile = $user->ownerProfile()->first();

        abort_unless(
            $profile
            && filled($profile->id_card_image)
            && Storage::disk('private')->exists($profile->id_card_image),
            404
        );

        return Storage::disk('private')->response($profile->id_card_image);
    }

    private function authorizedOwner(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isOwner(), 403);

        return $user;
    }

    private function profileFor(User $user): OwnerProfile
    {
        return OwnerProfile::firstOrCreate(
            ['user_id' => $user->id],
            ['verification_status' => OwnerProfile::STATUS_PENDING]
        );
    }
}
