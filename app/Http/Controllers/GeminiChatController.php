<?php

namespace App\Http\Controllers;

use Gemini\Client;
use Gemini\Factory;
use App\Models\Conversation;
use App\Models\ChatMessage;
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
        $conversations = auth()->user()->conversations()->latest()->get();
        return view('chat', compact('conversations'));
    }

    public function show(Conversation $conversation)
    {
        // Ensure user can only access their own conversations
        if ($conversation->user_id !== auth()->id()) {
            abort(403);
        }

        return response()->json([
            'messages' => $conversation->messages()->orderBy('created_at', 'asc')->get()
        ]);
    }

    public function chat(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'conversation_id' => 'nullable|exists:conversations,id'
        ]);

        $user = auth()->user();
        $conversation = null;

        if ($request->conversation_id) {
            $conversation = Conversation::where('id', $request->conversation_id)
                ->where('user_id', $user->id)
                ->first();
        }

        if (!$conversation) {
            $conversation = $user->conversations()->create([
                'title' => substr($request->message, 0, 40) . (strlen($request->message) > 40 ? '...' : '')
            ]);
        }

        // Save user message
        $conversation->messages()->create([
            'role' => 'user',
            'content' => $request->message
        ]);

        try {
            $model = $this->client->generativeModel(config('services.gemini.default_model'));

            // Prepare history for multi-turn by mapping messages to Content objects
            $history = $conversation->messages()
                ->orderBy('created_at', 'asc')
                ->get()
                ->map(fn($msg) => \Gemini\Data\Content::parse(
                    part: $msg->content,
                    role: $msg->role === 'user' ? \Gemini\Enums\Role::USER : \Gemini\Enums\Role::MODEL
                ))
                ->toArray();

            // Note: startChat expects history BEFORE the current message.
            // Since we've already saved the current message to the DB and it's in $history, we pop it.
            array_pop($history); 
            
            $chat = $model->startChat(history: $history); 
            
            $response = $chat->sendMessage($request->message);
            $replyText = $response->text();

            // Save model response
            $conversation->messages()->create([
                'role' => 'model',
                'content' => $replyText
            ]);

            return response()->json([
                'reply' => $replyText,
                'conversation_id' => $conversation->id,
                'conversation_title' => $conversation->title
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'reply' => 'Gemini error: ' . $e->getMessage(),
            ], 500);
        }
    }
}