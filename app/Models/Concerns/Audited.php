<?php

namespace App\Models\Concerns;

use App\Support\Audit;

trait Audited
{
    public static function bootAudited(): void
    {
        static::created(function (self $model) {
            Audit::record('created', $model, [], $model->withoutTimestampFields($model->getAttributes()));
        });

        static::updated(function (self $model) {
            $new = $model->withoutTimestampFields($model->getChanges());
            $new = array_diff_key($new, array_flip(Audit::HIDDEN));

            if ($new === []) {
                return;
            }

            $old = array_intersect_key($model->getOriginal(), $new);

            Audit::record('updated', $model, $old, $new);
        });

        static::deleted(function (self $model) {
            Audit::record('deleted', $model, $model->withoutTimestampFields($model->getAttributes()));
        });

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (self $model) => Audit::record('restored', $model));
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function withoutTimestampFields(array $values): array
    {
        unset($values['created_at'], $values['updated_at']);

        return $values;
    }
}
