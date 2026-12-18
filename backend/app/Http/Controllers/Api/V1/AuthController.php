<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PortalLoginRequest;
use App\Http\Resources\Portal\PortalCustomerResource;
use App\Models\CustomerAccount;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    public function login(PortalLoginRequest $request): JsonResponse
    {
        $data = $request->validated();

        [$account, $token] = DB::transaction(function () use ($data): array {
            /** @var CustomerAccount|null $account */
            $account = CustomerAccount::query()
                ->with('customer')
                ->where('phone', $data['phone'])
                ->lockForUpdate()
                ->first();

            if (
                $account === null
                || ! $account->is_active
                || $account->customer === null
                || ! $account->customer->is_active
                || ! Hash::check((string) $data['password'], (string) $account->password)
            ) {
                throw ValidationException::withMessages([
                    'phone' => [__('api.invalid_credentials')],
                ]);
            }

            $account->forceFill(['last_login_at' => now()])->save();

            return [$account, $account->createToken('portal', ['portal'])->plainTextToken];
        });

        return ApiResponse::success([
            'customer' => (new PortalCustomerResource($account))->resolve($request),
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return ApiResponse::success(null, __('api.logged_out'));
    }
}
