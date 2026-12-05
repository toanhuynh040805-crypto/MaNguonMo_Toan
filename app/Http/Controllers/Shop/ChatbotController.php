<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Services\ShoppingAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __invoke(Request $request, ShoppingAssistant $assistant): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:500']]);
        $message = trim($data['message']);
        if ($message === '') {
            return response()->json(['message' => 'Bạn hãy nhập câu hỏi.'], 422);
        }
        // The assistant never receives credentials, addresses or other customers' orders.
        $scope = (string) ($request->user()?->id ?? 'guest');
        if ($request->session()->get('shop_assistant.scope') !== $scope) {
            $request->session()->forget('shop_assistant');
        }
        $request->session()->put('shop_assistant.scope', $scope);
        $answer = $assistant->answer($message, $request);
        return response()->json($answer)->header('Cache-Control', 'no-store');
    }

    public function reset(Request $request): JsonResponse
    {
        $request->session()->forget('shop_assistant');
        return response()->json(['ok' => true])->header('Cache-Control', 'no-store');
    }
}
