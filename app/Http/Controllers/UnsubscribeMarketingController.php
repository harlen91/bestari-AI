<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class UnsubscribeMarketingController extends Controller
{
    public function __invoke(User $user): View
    {
        $user->update(['allow_marketing_emails' => false]);

        return view('emails.unsubscribed', [
            'user' => $user,
        ]);
    }
}
