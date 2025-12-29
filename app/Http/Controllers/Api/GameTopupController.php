<?php

namespace App\Http\Controllers\Api;
use App\Models\Order;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;

class GameTopupController extends Controller
{
    public function createOrder(Request $request)
    {
        try {
            $validated = $request->validate([
                'user_id' => 'required|integer',
                'game_code' => 'required|string|max:32|in:MLBB_5_DM,MLBB_WP,FF_100_DM,PUBG_60_UC',
                'reference_id' => 'required|string',
                'amount' => 'required|numeric',
            ]);

            $duplicate = Order::where('reference_id', $validated['reference_id'])
                ->where('created_at', '>=', Carbon::now()->subSeconds(10))
                ->first();

            if ($duplicate) {
                return response()->json([
                    'status' => 'rejected',
                    'message' => 'Duplicate order detected within 10 seconds',
                    'code' => 409
                ], 409);
            }

            $order = Order::create([
                'user_id' => $validated['user_id'],
                'game_code' => $validated['game_code'],
                'reference_id' => $validated['reference_id'],
                'amount' => $validated['amount'],
                'status' => 'pending'
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Order berhasil dibuat',
                'code' => 200,
                'data' => $order
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid request',
                'code' => 400
            ], 400);
        }
    }

    public function processCallback(Request $request)
    {
        try {
            $validated = $request->validate([
                'order_id' => 'required|integer',
                'reference_id' => 'required|string',
                'status' => 'required|in:success,failed'
            ]);

            $order = Order::where('id', $validated['order_id'])
                ->where('reference_id', $validated['reference_id'])
                ->first();

            if (!$order) {
                return response()->json([
                    'status' => 'rejected',
                    'message' => 'Order tidak valid',
                    'code' => 409
                ], 409);
            }

            $order->update([
                'status' => $validated['status']
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Callback berhasil diproses',
                'code' => 200
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Callback error',
                'code' => 400
            ], 400);
        }
    }

    public function triggerCallback(Request $request)
    {
        $validated = $request->validate([
            'reference_id' => 'required|string',
            'status' => 'required|in:success,failed'
        ]);

        $order = Order::where('reference_id', $validated['reference_id'])->first();

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order tidak ditemukan',
                'code' => 400
            ], 400);
        }

        $payload = [
            'order_id' => $order->id,
            'reference_id' => $order->reference_id,
            'status' => $validated['status']
        ];
        return $this->processCallback(new Request($payload));
    }
}
