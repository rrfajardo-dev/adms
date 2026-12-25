<?php

namespace App\Services;

use App\Models\Applicant;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Google Authenticator (TOTP) support for applicants.
 *
 * - The secret is encrypted at rest (Applicant cast) and is only ever rendered on the setup page.
 * - Recovery codes are shown once and stored as HMAC-SHA256 hashes, so they cannot be read back.
 * - A used code's time step is remembered so the same code cannot be replayed.
 */
class TwoFactorService
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private Google2FA $google2fa)
    {
        $this->google2fa->setWindow((int) config('dms.applicant_two_factor.window', 1));
    }

    /** Returns the pending secret, creating one if the applicant has none yet. */
    public function beginSetup(Applicant $applicant): string
    {
        if (blank($applicant->google2fa_secret)) {
            $applicant->forceFill([
                'google2fa_secret'  => $this->google2fa->generateSecretKey(32),
                'google2fa_enabled' => false,
            ])->save();
        }

        return $applicant->google2fa_secret;
    }

    public function qrCodeSvg(Applicant $applicant, string $secret): string
    {
        $url = $this->google2fa->getQRCodeUrl(config('app.name'), $applicant->email, $secret);

        return (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd())))->writeString($url);
    }

    /** Space-separated groups of four, easier to type into the app than one long string. */
    public function formatSecret(string $secret): string
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    /** Verifies a code and, on success, remembers its time step to block replays. */
    public function verify(Applicant $applicant, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);

        if (strlen($code) !== 6 || blank($applicant->google2fa_secret)) {
            return false;
        }

        $timestamp = $this->google2fa->verifyKeyNewer(
            $applicant->google2fa_secret,
            $code,
            $applicant->google2fa_last_timestamp,
        );

        if ($timestamp === false) {
            return false;
        }

        $applicant->forceFill(['google2fa_last_timestamp' => $timestamp])->save();

        return true;
    }

    public function enable(Applicant $applicant): void
    {
        $applicant->forceFill([
            'google2fa_enabled'      => true,
            'google2fa_confirmed_at' => now(),
        ])->save();
    }

    /** Wipes the authenticator so the applicant has to enrol again. */
    public function reset(Applicant $applicant): void
    {
        $applicant->forceFill([
            'google2fa_secret'         => null,
            'google2fa_enabled'        => false,
            'google2fa_confirmed_at'   => null,
            'google2fa_last_timestamp' => null,
            'recovery_codes'           => null,
        ])->save();
    }

    /**
     * Replaces all recovery codes. The plain codes are returned for one-time display only.
     *
     * @return list<string>
     */
    public function generateRecoveryCodes(Applicant $applicant): array
    {
        $codes = [];
        for ($i = 0; $i < (int) config('dms.applicant_two_factor.recovery_codes', 8); $i++) {
            $raw = '';
            for ($j = 0; $j < 10; $j++) {
                $raw .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
            $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5);
        }

        $applicant->forceFill([
            'recovery_codes' => array_map(fn (string $code) => $this->hashCode($code), $codes),
        ])->save();

        return $codes;
    }

    /** Consumes a recovery code if it is valid. Each code works once. */
    public function consumeRecoveryCode(Applicant $applicant, string $input): bool
    {
        $hash = $this->hashCode($input);
        $codes = $applicant->recovery_codes ?? [];

        foreach ($codes as $index => $stored) {
            if (hash_equals($stored, $hash)) {
                unset($codes[$index]);
                $applicant->forceFill(['recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public function remainingRecoveryCodes(Applicant $applicant): int
    {
        return count($applicant->recovery_codes ?? []);
    }

    private function hashCode(string $code): string
    {
        $normalized = Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code));

        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }
}
