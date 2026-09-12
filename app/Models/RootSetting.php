<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['key', 'value'])]
class RootSetting extends Model
{
    public $timestamps = true;

    protected $fillable = ['key', 'value'];
}
