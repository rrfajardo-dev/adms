<?php

namespace App\Services;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Writes append-only audit rows. Callers pass only safe metadata; this service still strips
 * secrets, tokens, checksums and storage paths before insert.
 */
class AuditLogger
{
    /** @var list<string> */
    private const FORBIDDEN_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'token',
        '_token',
        'remember_token',
        'google2fa_secret',
        'google2fa_last_timestamp',
        'recovery_codes',
        'checksum',
        'stored_name',
        'path',
        'contents',
        'file',
        'disk',
    ];

    public function __construct(private Request $request)
    {
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $event,
        string $description,
        array $properties = [],
        ?Model $auditable = null,
        ?int $applicantId = null,
        ?int $applicationId = null,
        mixed $actor = null,
        ?string $actorType = null,
        ?string $actorName = null,
        ?int $actorId = null,
    ): ?AuditLog {
        if (! config('dms.audit_logs.enabled')) {
            return null;
        }

        [$resolvedType, $resolvedId, $resolvedName] = $this->resolveActor($actor, $actorType, $actorId, $actorName);

        return AuditLog::create([
            'actor_type'     => $resolvedType,
            'actor_id'       => $resolvedId,
            'actor_name'     => $resolvedName,
            'event'          => $event,
            'auditable_type' => $auditable?->getMorphClass(),
            'auditable_id'   => $auditable?->getKey(),
            'applicant_id'   => $applicantId,
            'application_id' => $applicationId,
            'description'    => Str::limit($description, 250, ''),
            'properties'     => $this->sanitize($properties) ?: null,
            'ip_address'     => $this->request->ip(),
            'user_agent'     => Str::limit((string) $this->request->userAgent(), 500, ''),
        ]);
    }

    /** @return array<string, mixed> */
    public function documentProperties(ApplicantDocument $document): array
    {
        $document->loadMissing('documentType');

        return [
            'document_id'    => $document->id,
            'document_type'  => $document->documentType?->name,
            'original_name'  => $document->original_name,
            'application_id' => $document->application_id,
        ];
    }

    /**
     * @return array{0: string, 1: int|null, 2: string}
     */
    private function resolveActor(mixed $actor, ?string $actorType, ?int $actorId, ?string $actorName): array
    {
        if ($actor instanceof User) {
            return ['user', $actor->id, $actorName ?: ($actor->display_name ?: $actor->email)];
        }

        if ($actor instanceof Applicant) {
            return ['applicant', $actor->id, $actorName ?: ($actor->display_name ?: $actor->email)];
        }

        if ($actorType) {
            return [$actorType, $actorId, $actorName ?: 'Unknown'];
        }

        if ($user = $this->request->user('web')) {
            return ['user', $user->id, $user->display_name ?: $user->email];
        }

        if ($applicant = $this->request->user('applicant')) {
            return ['applicant', $applicant->id, $applicant->display_name ?: $applicant->email];
        }

        return ['user', null, $actorName ?: 'Guest'];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    private function sanitize(array $properties): array
    {
        $clean = [];

        foreach ($properties as $key => $value) {
            if ($this->isForbidden((string) $key)) {
                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitize($value);
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }

    private function isForbidden(string $key): bool
    {
        $normalized = Str::lower($key);

        foreach (self::FORBIDDEN_KEYS as $forbidden) {
            if ($normalized === $forbidden || str_contains($normalized, $forbidden)) {
                return true;
            }
        }

        return false;
    }
}
