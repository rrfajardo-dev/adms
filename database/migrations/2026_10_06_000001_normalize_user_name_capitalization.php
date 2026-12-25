<?php

use App\Support\PersonName;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Brings names saved before PersonName normalization into title case. The original values are
 * saved to storage/app/private/backups/ so that `migrate:rollback` can restore them.
 */
return new class extends Migration
{
    protected array $fields = ['fname', 'mname', 'lname', 'qual'];

    protected string $backupFile = 'backups/2026_10_06_user_names.json';

    public function up(): void
    {
        $users = DB::table('users')->orderBy('id')->get(['id', ...$this->fields]);

        Storage::disk('local')->put($this->backupFile, $users->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        foreach ($users as $user) {
            $changes = [];
            foreach ($this->fields as $field) {
                $normalized = PersonName::normalize($user->$field);
                if ($normalized !== $user->$field) {
                    $changes[$field] = $normalized;
                }
            }

            if ($changes) {
                DB::table('users')->where('id', $user->id)->update($changes);
            }
        }
    }

    public function down(): void
    {
        if (!Storage::disk('local')->exists($this->backupFile)) {
            return;
        }

        foreach (json_decode(Storage::disk('local')->get($this->backupFile), true) as $user) {
            DB::table('users')->where('id', $user['id'])->update(array_intersect_key($user, array_flip($this->fields)));
        }
    }
};
