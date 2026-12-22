<?php

namespace App\Services\Support\Auth;

use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class MemberAuthService
{
    public function __construct(protected GoogleIdTokenVerifier $google) {}

    /**
     * @return array{member:Member,token:string}
     */
    public function loginWithGoogle(string $idToken, ?string $deviceName = null): array
    {
        $profile = $this->google->verify($idToken);

        try {
            $member = DB::transaction(fn() => $this->findOrCreate($profile));
        } catch (UniqueConstraintViolationException $e) {
            throw new GoogleAuthException('No se pudo vincular tu cuenta de Google. Contacta a soporte.', 0, $e);
        }

        if (!$member->is_active) {
            throw new GoogleAuthException('Tu cuenta está desactivada.', 403);
        }

        $name = $deviceName ? mb_substr(trim($deviceName), 0, 60) : 'mobile';

        // Un solo token activo por dispositivo
        $member->tokens()->where('name', $name)->delete();

        return [
            'member' => $member,
            'token'  => $member->createToken($name)->plainTextToken,
        ];
    }

    protected function findOrCreate(array $profile): Member
    {
        $member = Member::where('google_id', $profile['google_id'])->first()
            ?? Member::where('email', $profile['email'])->whereNull('google_id')->first()
            ?? new Member(['is_active' => true]);

        $member->fill([
            'google_id'         => $profile['google_id'],
            'email'             => $profile['email'],
            'name'              => $profile['name'],
            'avatar_url'        => $profile['avatar_url'],
            'email_verified_at' => $member->email_verified_at ?? now(),
            'last_login_at'     => now(),
        ]);

        $member->save();

        return $member;
    }
}
