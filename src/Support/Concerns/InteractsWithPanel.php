<?php

namespace Gamino\Panel\Support\Concerns;

use Gamino\Panel\Modules\Core\Traits\HasEncodedId;
use Gamino\Panel\Modules\Media\Traits\HasMedia;
use Spatie\Permission\Traits\HasRoles;

trait InteractsWithPanel
{
    use HasEncodedId;
    use HasMedia;
    use HasRoles;

    public function avatarUrl(?string $variant = 'thumb'): ?string
    {
        if (! $this->exists) {
            return null;
        }

        return $this->getFirstMediaUrl('avatar', $variant);
    }
}
