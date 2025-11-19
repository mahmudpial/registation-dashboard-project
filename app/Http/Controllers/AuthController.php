<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    private $usersFile = 'users.json';
    private $sessionsFile = 'sessions.json';

    // user registration
    public function register(Request $request)
    {
        $data =  $request->only(['username', 'email', 'password']);
        if (!($data['username']) || !($data['email']) || !($data['password'])) {
            return response()->json([
                'status' => false,
                'message' => 'All fields are required'
            ], 400);
        }

        $users = $this->readUsers();
        foreach ($users as $user) {
            if (strtolower($user['email']) === strtolower($data['email'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'Email already exists'
                ], 400);
            }
        }
        $data['password'] = Hash::make($data['password']);

        $users[] = $data;
        $this->writeUsers($users);
        return response()->json([
            'status' => true,
            'message' => 'User registered successfully'
        ], 201);
    }

    // read all users in users.json file 
    public function users(Request $request)
    {
        $users = $this->readUsers();
        $userList = array_map(function ($user) {
            return [
                'username' => $user['username'],
                'email' => $user['email'],
            ];
        }, $users);
        return response()->json([
            'status' => true,
            'message' => 'User list fetched successfully',
            'data' => $userList
        ], 200);
    }


    // user login
    public function login(Request $request)
    {
        $data =  $request->only(['email', 'password']);
        if (!($data['email']) || !($data['password'])) {
            return response()->json([
                'status' => false,
                'message' => 'email and password fields are required'
            ], 400);
        }

        $users = $this->readUsers();
        foreach ($users as $user) {
            if (strtolower($user['email']) === strtolower($data['email']) && Hash::check($data['password'], $user['password'])) {
                //create session
                $sessions = $this->readSessions();
                $token = bin2hex(random_bytes(16));
                $sessions[$token] = $user['email'];
                $this->writeSessions($sessions);

                return response()->json([
                    'status' => true,
                    'message' => 'Login successful',
                    'token' => $token
                ], 200)->cookie('session_token', $token, 120);
            }
        }
        return response()->json([
            'status' => false,
            'message' => 'Invalid email or password'
        ], 401);
    }

    // user dashboard
    public function dashboard(Request $request)
    {
        $token = $request->cookie('session_token');
        $sessions = $this->readSessions();
        if (!$token && !isset($sessions[$token])) {
            return response()->json([
                'status' => false,
                'message' => 'Unauthorized'
            ], 401);
        }
        $email = $sessions[$token];
        $users = $this->readUsers();
        $user = null;
        foreach ($users as $userData) {
            if (strtolower($userData['email']) === strtolower($email)) {
                $user = $userData;
                break;
            }
        }
        return response()->json([
            'status' => true,
            'message' => 'Dashboard data',
            'data' => [
                'username' => $user['username'],
                'email' => $user['email'],
            ]
        ], 200);
    }


    // logout user
    public function logout(Request $request)
    {
        $token = $request->cookie('session_token');
        if ($token) {
            $sessions = $this->readSessions();
            if (isset($sessions[$token])) {
                unset($sessions[$token]);
                $this->writeSessions($sessions);
            }
        }
        return response()->json([
            'status' => true,
            'message' => 'Logged out successfully'
        ], 200)->withoutCookie('session_token');
    }

    //helper

    private function readUsers()
    {
        return json_decode(file_get_contents(base_path($this->usersFile)), true) ?? [];
    }

    private function writeUsers($data)
    {
        file_put_contents(base_path($this->usersFile), json_encode($data, JSON_PRETTY_PRINT));
    }

    private function readSessions()
    {
        return   json_decode(file_get_contents(base_path($this->sessionsFile)), true) ?? [];
    }
    private function writeSessions($data)
    {
        file_put_contents(base_path($this->sessionsFile), json_encode($data, JSON_PRETTY_PRINT));
    }
}
