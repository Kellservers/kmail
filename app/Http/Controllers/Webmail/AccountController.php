<?php

namespace App\Http\Controllers\Webmail;

use App\Application\Identity\ServerIdentity;
use App\Domain\Identity\AccountStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\MailAccountResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AccountController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return MailAccountResource::collection($request->user()->mailAccounts()
            ->where('server_fingerprint', ServerIdentity::current())
            ->where('status', '!=', AccountStatus::Disconnected->value)->orderBy('id')->paginate(25));
    }
}
