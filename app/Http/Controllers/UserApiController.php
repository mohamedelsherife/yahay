<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class UserApiController extends Controller
{
    public function index()
    {
        try {
            $response = Http::timeout(10)->get(
                'https://jsonplaceholder.typicode.com/users'
            );

            if ($response->successful()) {
                $users = $response->json();
                return view('users', compact('users'));
            }
        } catch (ConnectionException $e) {
            // fall through to the error view below
        }

        return view('users', [
            'users' => [],
            'error' => 'Could not retrieve data from the API',
        ]);
    }
}
