<?php

namespace AnourValar\ConfigHelper\Tests;

use Illuminate\Database\Eloquent\Model;

/**
 * Lightweight Eloquent model used to exercise the Model branch of buildSelect().
 * It is never persisted, so no database connection is required.
 */
class FakeModel extends Model
{
    protected $guarded = [];

    public $timestamps = false;
}
