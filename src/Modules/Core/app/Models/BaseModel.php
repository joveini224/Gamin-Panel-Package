<?php

namespace Gamino\Panel\Modules\Core\Models;

use Gamino\Panel\Modules\Core\Traits\HasEncodedId;
use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model
{
    use HasEncodedId;
}
