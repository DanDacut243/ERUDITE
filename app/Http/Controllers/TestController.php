<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class TestController extends Controller
{
    public function index()
    {
        return response()->json([
            'message' => 'ERUDITE Learner API is working!',
            'status' => 'success',
            'timestamp' => now()->toISOString()
        ]);
    }
}
