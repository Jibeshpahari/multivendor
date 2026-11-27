<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class TaskNoteBackup
{
    public static function path(): string
    {
        return database_path('backups/task_notes.json');
    }

    /** Write DB -> JSON file. Returns number of notes written, or null if skipped. */
    public function export(): ?int
    {
        $users  = DB::table('users')->pluck('email', 'id');
        $topics = DB::table('task_note_topics')->orderBy('id')->get();
        $notes  = DB::table('task_notes')->orderBy('id')->get();

        // Safety: never replace an existing backup with an empty DB.
        if ($notes->isEmpty() && $topics->isEmpty() && File::exists(self::path())) {
            return null;
        }

        $topicNames = $topics->pluck('name', 'id');

        $data = [
            'exported_at' => now()->toDateTimeString(),
            'topics' => $topics->map(fn($t) => [
                'user_email' => $users[$t->user_id] ?? null,
                'name'       => $t->name,
                'created_at' => $t->created_at,
                'updated_at' => $t->updated_at,
            ])->values()->all(),
            'notes' => $notes->map(fn($n) => [
                'user_email'  => $users[$n->user_id] ?? null,
                'topic'       => $topicNames[$n->topic_id] ?? null,
                'title'       => $n->title,
                'content'     => $n->content,
                'status'      => $n->status,
                'priority'    => $n->priority,
                'reminder_at' => $n->reminder_at,
                'created_at'  => $n->created_at,
                'updated_at'  => $n->updated_at,
            ])->values()->all(),
        ];

        File::ensureDirectoryExists(dirname(self::path()));
        File::put(
            self::path(),
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            true // lock
        );

        return count($data['notes']);
    }

    /**
     * Read JSON file -> DB. Only inserts what is missing; never overwrites existing rows.
     * Pass a path to restore from an uploaded file; null = the default server backup.
     * Returns ['topics' => n, 'notes' => n, 'skipped' => n].
     */
    public function import(?string $path = null): array
    {
        $path ??= self::path();

        if (!File::exists($path)) {
            throw new \RuntimeException('No backup file found at ' . $path);
        }

        $data = json_decode(File::get($path), true);
        if (!is_array($data)) {
            throw new \RuntimeException('Backup file is not valid JSON.');
        }

        $users   = DB::table('users')->pluck('id', 'email');
        $onlyOne = $users->count() === 1 ? $users->first() : null; // fallback if emails changed
        $result  = ['topics' => 0, 'notes' => 0, 'skipped' => 0];

        DB::transaction(function () use ($data, $users, $onlyOne, &$result) {
            $resolveUser = fn($email) => $users[$email] ?? $onlyOne;

            // No type on $userId: your user IDs may be strings (UUID/ULID) or ints.
            $ensureTopic = function ($userId, string $name, $created = null, $updated = null) use (&$result) {
                $id = DB::table('task_note_topics')->where('user_id', $userId)->where('name', $name)->value('id');
                if ($id) return $id;

                $result['topics']++;
                return DB::table('task_note_topics')->insertGetId([
                    'user_id'    => $userId,
                    'name'       => $name,
                    'created_at' => $created ?? now(),
                    'updated_at' => $updated ?? now(),
                ]);
            };

            foreach ($data['topics'] ?? [] as $t) {
                $userId = $resolveUser($t['user_email'] ?? null);
                if (!$userId) {
                    $result['skipped']++;
                    continue;
                }
                $ensureTopic($userId, $t['name'], $t['created_at'] ?? null, $t['updated_at'] ?? null);
            }

            foreach ($data['notes'] ?? [] as $n) {
                $userId = $resolveUser($n['user_email'] ?? null);
                if (!$userId) {
                    $result['skipped']++;
                    continue;
                }

                $exists = DB::table('task_notes')
                    ->where('user_id', $userId)->where('title', $n['title'])->exists();
                if ($exists) continue;

                $topicId = $ensureTopic($userId, $n['topic'] ?: 'General');

                DB::table('task_notes')->insert([
                    'user_id'     => $userId,
                    'topic_id'    => $topicId,
                    'title'       => $n['title'],
                    'content'     => $n['content'],
                    'status'      => $n['status'] ?? 'todo',
                    'priority'    => $n['priority'] ?? 'medium',
                    'reminder_at' => $n['reminder_at'] ?? null,
                    'created_at'  => $n['created_at'] ?? now(),
                    'updated_at'  => $n['updated_at'] ?? now(),
                ]);
                $result['notes']++;
            }
        });

        return $result;
    }
}
