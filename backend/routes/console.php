<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('manda:hello', function () {
    $this->comment('Manda MVP backend is ready.');
});
