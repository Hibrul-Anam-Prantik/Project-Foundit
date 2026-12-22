<?php

use App\Http\Controllers\BountyPledgeController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Module R10: Bounty Pledges (Actor: Student)
|--------------------------------------------------------------------------
|
| Isolated route group for R10, auto-loaded by routes/web.php.
|
*/

Route::middleware(['auth', 'role:student'])->group(function () {
    Route::resource('bounties', BountyPledgeController::class);
    Route::patch('bounties/{bounty}/withdraw', [BountyPledgeController::class, 'withdraw'])
        ->name('bounties.withdraw');
});
