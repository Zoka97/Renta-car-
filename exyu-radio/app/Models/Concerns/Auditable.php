<?php

namespace App\Models\Concerns;

use App\Support\Audit;

/** Automatically records create/update/delete events in the audit log. */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($m) => Audit::model('created', $m, [], $m->auditValues($m->getAttributes())));
        static::updated(function ($m) {
            $changes = $m->getChanges();
            unset($changes['updated_at']);
            if ($changes === []) {
                return;
            }
            $old = array_intersect_key($m->getOriginal(), $changes);
            Audit::model('updated', $m, $m->auditValues($old), $m->auditValues($changes));
        });
        static::deleted(fn ($m) => Audit::model('deleted', $m, $m->auditValues($m->getAttributes()), []));
    }

    public function auditValues(array $values): array
    {
        $hidden = array_merge(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes', 'automation_token_hash'], $this->auditExclude ?? []);
        foreach ($hidden as $h) {
            if (array_key_exists($h, $values)) {
                $values[$h] = '••••';
            }
        }
        foreach ($values as $k => $v) {
            if (is_string($v) && mb_strlen($v) > 2000) {
                $values[$k] = mb_substr($v, 0, 2000).'…';
            }
        }

        return $values;
    }
}
