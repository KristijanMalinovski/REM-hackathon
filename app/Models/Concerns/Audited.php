<?php
namespace App\Models\Concerns;
use App\Models\AuditLog;

// Writes one audit_logs row per create, update or delete made by a signed-in user (staff, or an investor on their own plan).
// Visitors' inquiries, seeders and console commands are not logged.
// Hidden attributes (password, remember_token) are never recorded.
// Bulk query updates (Model::where()->update()) bypass model events and are not logged.
trait Audited
{
    public static function bootAudited(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($m) use ($event) {
                if (! auth()->check()) return;
                $changes = null;
                if ($event === 'updated') {
                    $changes = collect($m->getChanges())->except([...$m->getHidden(), 'updated_at'])
                        ->map(fn ($new, $k) => [$m->getOriginal($k), $new])->all();
                    if (! $changes) return;
                }
                AuditLog::create([
                    'user_id' => auth()->id(), 'action' => $event,
                    'subject_type' => class_basename($m), 'subject_id' => (string) $m->getKey(), 'changes' => $changes,
                ]);
            });
        }
    }
}
