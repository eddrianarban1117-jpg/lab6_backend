<?php
defined('PREVENT_DIRECT_ACCESS') OR exit('No direct script access allowed');

class ApiAuthController extends Controller
{
    public function __construct()
    {
        parent::__construct();

        $this->call->library('api');
        $this->call->model('UsersModel');
    }

    public function login()
    {
        $this->api->require_method('POST');
        $this->api->rate_limit();

        $input = $this->api->body(false);

        $username = is_string($input['username'] ?? null)
            ? trim($input['username'])
            : '';
        $password = is_string($input['password'] ?? null)
            ? $input['password']
            : '';
        $user = $username !== ''
            ? $this->UsersModel->find_by('username', $username)
            : null;
        $password_hash = is_array($user) ? ($user['password'] ?? '') : '';

        if (
            !is_string($password_hash) ||
            $password_hash === '' ||
            !password_verify($password, $password_hash)
        ) {
            $this->api->respond_error(
                'Invalid username or password.',
                401
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | Generate JWT Access + Refresh Tokens
        |--------------------------------------------------------------------------
        |
        | The API library requires a user ID.
        | User ID 1 is used for the Lab 6 admin account.
        |
        */

        $tokens = $this->api->issue_tokens([
            'id' => (int) $user['id'],
            'role' => 'admin',
            'scopes' => [
                'read',
                'write'
            ]
        ]);

        $this->api->respond([
            'status' => true,
            'message' => 'Login successful.',
            'user' => [
                'id' => (int) $user['id'],
                'username' => $user['username'],
                'role' => 'admin'
            ],
            'tokens' => $tokens
        ]);
    }

    public function refresh()
    {
        $this->api->require_method('POST');
        $this->api->rate_limit();

        $input = $this->api->body();
        $refresh_token = $input['refresh_token'] ?? '';

        if (!is_string($refresh_token) || $refresh_token === '') {
            $this->api->respond_error('Refresh token is required.', 400);
            return;
        }

        $this->api->refresh_access_token($refresh_token);
    }

    public function logout()
    {
        $this->api->require_method('POST');

        $input = $this->api->body();
        $refresh_token = $input['refresh_token'] ?? '';
        $payload = is_string($refresh_token)
            ? $this->api->validate_jwt($refresh_token)
            : null;

        if (!$payload || ($payload['type'] ?? '') !== 'refresh') {
            $this->api->respond_error('Invalid refresh token.', 401);
            return;
        }

        $this->api->revoke_refresh_token($refresh_token);

        $this->api->respond([
            'status' => true,
            'message' => 'Logout successful.'
        ]);
    }
}
?>