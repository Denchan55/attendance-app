<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Illuminate\Http\RedirectResponse;
class LoginResponse implements LoginResponseContract
{
    /**
     * ログイン成功後の移動先を決める
     */
    public function toResponse($request): RedirectResponse
    {
        if ($request->user()->admin_status) {
            return redirect('/admin/attendance/list');
        }

        return redirect()->intended(config('fortify.home'));
    }
}
