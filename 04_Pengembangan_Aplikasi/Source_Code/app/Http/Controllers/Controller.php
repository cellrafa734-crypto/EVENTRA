<?php

namespace App\Http\Controllers;

abstract class Controller
{
    /** ID kampus milik pengguna login — semua query Admin/Mahasiswa WAJIB dibatasi dengan ini. */
    protected function cid(): int
    {
        return (int) auth()->user()->campus_id;
    }
}
