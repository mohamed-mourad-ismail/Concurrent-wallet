<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator as FacadesValidator;
use Illuminate\Validation\Validator;

class UserController extends Controller
{
    public function register(UserRequest $request)
    {
        $validated = $request->validated();
        $hashedPassword = Hash::make($validated['password']);
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $hashedPassword,

        ]);

        $token = $user->createToken('user access token')->plainTextToken;

        return response()->json([
            'message' => 'User created successfully',
            'user' => new UserResource($user),
            'token' => $token,
        ]);

    }
    public function login(Request $request)
    {
         FacadesValidator::make($request->all(), [
            'email' => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);
        $user = User::where('email', $request->email)->first();
        if ($user && Hash::check($request->password, $user->password)) {
            $token = $user->createToken('user access token')->plainTextToken;
            return response()->json([
                'message' => 'User logged in successfully',
                'user' => new UserResource($user),
                'token' => $token,
            ]);
        }
        return response()->json([
            'message' => 'Invalid credentials',
        ], 401);
    }
    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'User logged out successfully']);
    }


}
