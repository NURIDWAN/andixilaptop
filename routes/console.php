<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('orders:expire-unpaid')->everyFiveMinutes();
Schedule::command('payments:reconcile')->everyFiveSeconds()->withoutOverlapping();
Schedule::command('posts:publish-scheduled')->everyMinute();
Schedule::command('shipments:refresh-tracking')->hourly();
Schedule::command('marketing:sync-publications')->everyFiveMinutes();
