<?php

use Illuminate\\Support\\Facades\\Artisan;

Artisan::command('counterfactual:about', function () {
    $this->comment('Counterfactual scenario workspace is ready.');
})->purpose('Display the Counterfactual platform status');
