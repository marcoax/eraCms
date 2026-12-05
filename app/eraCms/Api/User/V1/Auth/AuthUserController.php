<?php

namespace App\eraCms\Api\User\V1\Auth;

use App\eraCms\Api\Support\BaseApiController;
use App\eraCms\Api\Support\JsonApiResponse;
use App\eraCms\Api\User\V1\Auth\Requests\CreateUserRequest;
use App\eraCms\Api\User\V1\Auth\Requests\LoginRequest;
use App\eraCms\Resources\UserResource;
use App\eraCms\Tools\ActiveAccount;
use App\eraCms\Tools\ErrorCodes;
use App\eraCms\Tools\PasswordRules;
use App\Models\User;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

class AuthUserController extends BaseApiController
{
    use AuthenticatesUsers;
    use JsonApiResponse;

    protected $redirectTo;

    /**
     * @return void
     */
    public function __construct()
    {
        $this->legacy = false;
        $this->redirectTo = 'api/v1/auth/login';
    }

    public function redirectTo()
    {
        return $this->redirectTo;
    }

    public function create(CreateUserRequest $request): JsonResponse
    {
        $input = $request->validated();

        $user = DB::transaction(function () use ($input) {
            return User::create([
                'firstname' => $input['firstname'],
                'lastname' => $input['lastname'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);
        });

        return response()->json([
            'status' => true,
            'message' => __('api.messages.user_account_created'),
            'token' => $user->createToken('API TOKEN')->plainTextToken,
        ], 200);
    }

    public function user(Request $request)
    {
        $user = Auth::guard()->user();

        return new UserResource($user);
    }

    /**
     * Revokes the personal access token that authenticated the request: the user's other tokens stay valid.
     * When Sanctum authenticates by the web session instead (it checks the session first), the request
     * carries a TransientToken and nothing is revoked; the session ends through the website logout.
     */
    public function logout(Request $request): JsonResponse
    {
        /** @var PersonalAccessToken|TransientToken $token Sanctum 4.5's default TToken omits the runtime TransientToken. */
        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $this->responseSuccess(__('api.messages.user_logout_ok'))->apiResponse();
    }

    public function login(LoginRequest $request)
    {
        try {
            if (! Auth::attempt(ActiveAccount::credentials($request->safe()->only(['email', 'password'])))) {
                return $this->addValidationError(
                    ErrorCodes::InvalidParameters,
                    'invalid_credentials',
                )
                    ->responseWithValidationError();
            }

            $user = User::where('email', $request->email)->first();

            return $this->addItemToResponseBag('token', $user->createToken('API TOKEN')->plainTextToken)
                ->setMsg(__('api.messages.user_login_ok'))->responseWithSuccess();

        } catch (\Throwable $th) {
            report($th);

            return response()->json([
                'status' => false,
                'message' => __('api.errors.internal_server'),
            ], 500);
        }
    }

    public function validationRules($user_id = ''): array
    {
        $user_id_validation = ','.$user_id;

        return [
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'company' => 'required|string',
            'email' => 'required|Between:3,64|email|unique:user,email'.$user_id_validation,
            'id_country' => 'required|max:2',
            'state' => 'required|string',
            'province' => 'required|string',
            'city' => 'required|string',
            'address' => 'required|string',
            'address_number' => 'required',
            'zip_code' => 'required',
            'area_code' => 'required',
            'telephone' => 'required',
            'lang' => 'required|max:2',
            'password' => ['sometimes', ...PasswordRules::required()],
            'is_private' => 'required',
        ];
    }
}
