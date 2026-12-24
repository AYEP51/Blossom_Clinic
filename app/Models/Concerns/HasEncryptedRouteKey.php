<?php

namespace App\Models\Concerns;

use App\Support\RouteIdCipher;

trait HasEncryptedRouteKey
{
    public function getRouteKey()
    {
        return RouteIdCipher::encode($this->getTable(), $this->getKey());
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBinding($value, $field);
        }

        $id = RouteIdCipher::decode($this->getTable(), (string) $value);
        if ($id === null) {
            return null;
        }

        return $this->where($this->getKeyName(), $id)->first();
    }
}
