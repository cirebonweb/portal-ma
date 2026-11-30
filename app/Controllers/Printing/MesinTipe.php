<?php

namespace App\Controllers\Printing;

use App\Models\MesinTipeModel;

/** Kontrak CRUD nama unik sama dengan tipe konsumen; implementasi tetap CORE. */
class MesinTipe extends KonsumenTipe
{
    protected $modelClass = MesinTipeModel::class;
}