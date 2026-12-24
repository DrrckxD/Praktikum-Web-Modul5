<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;

class UserController extends Controller
{
    /** GET /api/users (khusus creator) */
    public function index()
    {
        return UserResource::collection(User::orderBy('id')->paginate(10));
    }

    /** GET /api/users/{user} (pemilik akun) */
    public function show(User $user)
    {
        return new UserResource($user->load('media'));
    }
}
