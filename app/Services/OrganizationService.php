<?php

namespace App\Services;

use App\Exceptions\InsufficientCreditsException;
use App\Models\JournalRubric;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrganizationService
{
    public function createOrganization(User $owner, string $name, ?string $journalIssn = null, int $initialCredits = 0): Organization
    {
        return DB::transaction(function () use ($owner, $name, $journalIssn, $initialCredits): Organization {
            $lockedOwner = User::whereKey($owner->id)->lockForUpdate()->firstOrFail();
            $transfer = max(0, $initialCredits);

            if ($transfer > 0 && $lockedOwner->review_credits < $transfer) {
                throw new InsufficientCreditsException('Kredit pribadi Anda tidak mencukupi untuk dipindahkan ke pool tim.');
            }

            $baseSlug = Str::slug($name) ?: 'tim-editorial';
            $slug = $baseSlug;
            $suffix = 1;
            while (Organization::where('slug', $slug)->exists()) {
                $suffix++;
                $slug = $baseSlug.'-'.$suffix;
            }

            $org = Organization::create([
                'name' => trim($name),
                'slug' => $slug,
                'journal_issn' => filled($journalIssn) ? trim((string) $journalIssn) : null,
                'shared_credits' => $transfer,
                'owner_id' => $lockedOwner->id,
            ]);

            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id' => $lockedOwner->id,
                'role' => 'chief_editor',
            ]);

            if ($transfer > 0) {
                $lockedOwner->decrement('review_credits', $transfer);
            }

            return $org;
        });
    }

    public function transferCredits(User $actor, Organization $org, int $amount): Organization
    {
        if ($amount < 1) {
            throw new InvalidArgumentException('Jumlah kredit yang dipindahkan minimal 1.');
        }

        if (! $org->hasMember($actor)) {
            throw new InvalidArgumentException('Anda bukan anggota organisasi ini.');
        }

        return DB::transaction(function () use ($actor, $org, $amount): Organization {
            $lockedActor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $lockedOrg = Organization::whereKey($org->id)->lockForUpdate()->firstOrFail();

            if ($lockedActor->review_credits < $amount) {
                throw new InsufficientCreditsException('Kredit pribadi Anda tidak mencukupi untuk transfer sejumlah '.$amount.' kredit.');
            }

            $lockedActor->decrement('review_credits', $amount);
            $lockedOrg->increment('shared_credits', $amount);

            return $lockedOrg->fresh();
        });
    }

    public function addMemberByEmail(User $actor, Organization $org, string $email, string $role): OrganizationMember
    {
        if (! $org->isEditor($actor)) {
            throw new InvalidArgumentException('Hanya Chief Editor atau Section Editor yang dapat mengundang anggota.');
        }

        $allowedRoles = ['chief_editor', 'section_editor', 'reviewer'];
        if (! in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException('Peran anggota tidak valid.');
        }

        if ($role === 'chief_editor' && $org->roleFor($actor) !== 'chief_editor') {
            throw new InvalidArgumentException('Hanya Chief Editor yang dapat menetapkan peran Chief Editor.');
        }

        $user = User::where('email', strtolower(trim($email)))->where('is_active', true)->first();
        if (! $user) {
            throw new InvalidArgumentException('Akun aktif dengan email tersebut tidak ditemukan.');
        }

        if ($org->memberships()->where('user_id', $user->id)->exists()) {
            throw new InvalidArgumentException('Pengguna tersebut sudah menjadi anggota organisasi ini.');
        }

        return OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'role' => $role,
        ]);
    }

    public function removeMember(User $actor, Organization $org, int $targetUserId): void
    {
        if ($org->roleFor($actor) !== 'chief_editor') {
            throw new InvalidArgumentException('Hanya Chief Editor yang dapat menghapus anggota tim.');
        }

        if ($targetUserId === $org->owner_id) {
            throw new InvalidArgumentException('Pemilik organisasi tidak dapat dihapus dari tim.');
        }

        $org->memberships()->where('user_id', $targetUserId)->delete();
    }

    public function createSharedRubric(User $actor, Organization $org, array $data): JournalRubric
    {
        if (! $org->isEditor($actor)) {
            throw new InvalidArgumentException('Hanya editor yang dapat membuat rubrik bersama jurnal.');
        }

        return JournalRubric::create([
            'user_id' => $actor->id,
            'organization_id' => $org->id,
            'name' => trim((string) $data['name']),
            'tier_category' => (string) ($data['tier_category'] ?? 'sinta_1_2'),
            'discipline' => filled($data['discipline'] ?? null) ? trim((string) $data['discipline']) : null,
            'criteria_schema' => [
                ['key' => 'novelty', 'label' => 'Kebaruan & Orisinalitas', 'description' => 'Nilai kontribusi ilmiah naskah.', 'max_score' => 5, 'weight' => 25],
                ['key' => 'methodology', 'label' => 'Ketepatan Metodologi', 'description' => 'Replikabilitas dan validitas desain.', 'max_score' => 5, 'weight' => 25],
                ['key' => 'evidence', 'label' => 'Konsistensi Klaim & Bukti', 'description' => 'Kesesuaian hasil dengan klaim.', 'max_score' => 5, 'weight' => 20],
                ['key' => 'citation', 'label' => 'Kemutakhiran Sitasi', 'description' => 'Proporsi rujukan terbaru dan relevan.', 'max_score' => 5, 'weight' => 15],
                ['key' => 'clarity', 'label' => 'Kejelasan Editorial', 'description' => 'Struktur IMRaD dan ketepatan bahasa.', 'max_score' => 5, 'weight' => 15],
            ],
            'is_system_preset' => false,
        ]);
    }
}
