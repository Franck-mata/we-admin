<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')
            ->select(['id', 'last_name', 'middle_name', 'first_name', 'created_at'])
            ->where('role', 'student')
            ->whereNotExists(function (Builder $query): void {
                $query->selectRaw('1')
                    ->from('students')
                    ->whereColumn('students.user_id', 'users.id');
            })
            ->orderBy('id')
            ->chunkById(100, function ($users): void {
                $now = now();

                DB::table('students')->insert($users->map(function (object $user) use ($now): array {
                    return [
                        'user_id' => $user->id,
                        'last_name' => $user->last_name,
                        'middle_name' => $user->middle_name,
                        'first_name' => $user->first_name,
                        'name_key' => $this->generateNameKey($user),
                        'enrolled_at' => $user->created_at ?? $now,
                        'created_by_user_id' => null,
                        'created_at' => $user->created_at ?? $now,
                        'updated_at' => $now,
                    ];
                })->all());
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Backfilled student records are retained to avoid deleting user data on rollback.
    }

    private function generateNameKey(object $user): string
    {
        $parts = array_filter([
            $user->last_name,
            $user->middle_name,
            $user->first_name,
        ], fn (?string $name): bool => $name !== null && trim($name) !== '');

        return implode(' ', array_map(function (string $name): string {
            $normalized = mb_strtolower(Str::ascii($name), 'UTF-8');

            return trim((string) preg_replace('/\s+/', ' ', $normalized));
        }, $parts));
    }
};
