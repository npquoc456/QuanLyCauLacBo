<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class VerifyOtpPageController extends Controller
{
    public function show(Request $request): View
    {
        $email = (string) $request->query('email', '');

        abort_if($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL), 404);

        return view('auth.verify-otp', ['email' => $email]);
    }
}
