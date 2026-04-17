<?php

namespace App\Http\Controllers;

use Gemini\Client;
use Gemini\Factory;
use Illuminate\Http\Request;

class GeminiChatController extends Controller
{
    protected Client $client;

    public function __construct()
    {
        $this->client = (new Factory())
            ->withApiKey(config('services.gemini.api_key'))
            ->make();
    }

    public function index()
    {
        return view('chat');
    }

    public function chat(Request $request)
    {
        $request->validate(['message' => 'required|string']);

        try {
            $model = $this->client->generativeModel(config('services.gemini.default_model'));

            $chat = $model->startChat();

            $response = $chat->sendMessage($request->message);

            return response()->json([
                'reply' => $response->text(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'reply' => 'Gemini error: ' . $e->getMessage(),
            ], 500);
        }
    }
}