<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Payment;
use App\Models\MaintenanceRecord;

class PaymobController extends Controller
{
    private $apiKey;
    private $integrationId;
    private $iframeId;

    public function __construct()
    {
        $this->apiKey = env('PAYMOB_API_KEY');
        $this->integrationId = env('PAYMOB_INTEGRATION_ID');
        $this->iframeId = env('PAYMOB_IFRAME_ID');
    }

    public function createPayment(Request $request)
    {
        Log::info('Payment request received', $request->all());

        $validated = $request->validate([
            'amount' => 'required|numeric|min:0',
            'email' => 'required|email',
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'phone' => 'required|string',
            'maintenance_id' => 'nullable|integer',
            'maintenance_ids' => 'nullable|array',
        ]);

        try {
            // Step 1: Authentication - Get Token
            Log::info('Step 1: Getting auth token');
            
            $authResponse = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post('https://accept.paymob.com/api/auth/tokens', [
                'api_key' => $this->apiKey
            ]);

            Log::info('Auth response status: ' . $authResponse->status());
            Log::info('Auth response body: ' . $authResponse->body());

            $responseData = $authResponse->json();
            
            // FIXED: Check for token OR check for error detail
            if (isset($responseData['detail'])) {
                // This is an error response
                Log::error('Paymob auth failed - error detail', [
                    'detail' => $responseData['detail']
                ]);
                throw new \Exception('Paymob authentication failed: ' . $responseData['detail']);
            }
            
            // Check if we got a token
            if (!isset($responseData['token'])) {
                Log::error('No token in response', ['response' => $responseData]);
                throw new \Exception('Failed to get authentication token from Paymob');
            }

            $authToken = $responseData['token'];
            Log::info('Auth token obtained successfully');

            // Step 2: Create Order
            Log::info('Step 2: Creating order');
            
            $amountCents = intval($validated['amount'] * 100);
            
            $orderResponse = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post('https://accept.paymob.com/api/ecommerce/orders', [
                'auth_token' => $authToken,
                'delivery_needed' => false,
                'amount_cents' => $amountCents,
                'currency' => 'EGP',
                'items' => []
            ]);

            Log::info('Order response status: ' . $orderResponse->status());
            Log::info('Order response body: ' . $orderResponse->body());

            $orderData = $orderResponse->json();
            
            // Check for errors
            if (isset($orderData['detail'])) {
                Log::error('Order creation failed', ['detail' => $orderData['detail']]);
                throw new \Exception('Failed to create order: ' . $orderData['detail']);
            }
            
            if (!isset($orderData['id'])) {
                Log::error('No order ID in response', ['response' => $orderData]);
                throw new \Exception('Failed to create order - no ID returned');
            }

            $orderId = $orderData['id'];
            Log::info('Order created successfully', ['order_id' => $orderId]);

            // Step 3: Get Payment Key
            Log::info('Step 3: Getting payment key');
            
            $paymentKeyResponse = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->post('https://accept.paymob.com/api/acceptance/payment_keys', [
                'auth_token' => $authToken,
                'amount_cents' => $amountCents,
                'expiration' => 3600,
                'order_id' => $orderId,
                'billing_data' => [
                    'email' => $validated['email'],
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'phone_number' => $validated['phone'],
                    'apartment' => 'NA',
                    'floor' => 'NA',
                    'street' => 'NA',
                    'building' => 'NA',
                    'shipping_method' => 'NA',
                    'postal_code' => 'NA',
                    'city' => 'Cairo',
                    'country' => 'EG',
                    'state' => 'Cairo'
                ],
                'currency' => 'EGP',
                'integration_id' => intval($this->integrationId)
            ]);

            Log::info('Payment key response status: ' . $paymentKeyResponse->status());
            Log::info('Payment key response body: ' . $paymentKeyResponse->body());

            $paymentKeyData = $paymentKeyResponse->json();
            
            // Check for errors
            if (isset($paymentKeyData['detail'])) {
                Log::error('Payment key creation failed', ['detail' => $paymentKeyData['detail']]);
                throw new \Exception('Failed to get payment key: ' . $paymentKeyData['detail']);
            }
            
            if (!isset($paymentKeyData['token'])) {
                Log::error('No payment token in response', ['response' => $paymentKeyData]);
                throw new \Exception('Failed to get payment key - no token returned');
            }

            $paymentToken = $paymentKeyData['token'];
            Log::info('Payment token obtained successfully');

            // Step 4: Save to Database
            $payment = Payment::create([
                'amount_cents' => $amountCents,
                'currency' => 'EGP',
                'paymob_order_id' => $orderId,
                'paymob_payment_token' => $paymentToken,
                'iframe_id' => $this->iframeId,
                'status' => 'pending',
                'maintenance_id' => $validated['maintenance_id'] ?? null,
                'raw_response' => json_encode($paymentKeyData)
            ]);

            if (isset($validated['maintenance_ids'])) {
                $payment->update([
                    'maintenance_ids' => json_encode($validated['maintenance_ids'])
                ]);
            }

            Log::info('Payment saved successfully', ['payment_id' => $payment->id]);

            return response()->json([
                'iframe_id' => $this->iframeId,
                'payment_token' => $paymentToken,
                'payment_id' => $payment->id
            ]);

        } catch (\Exception $e) {
            Log::error('Payment creation failed', [
                'error' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => $e->getFile()
            ]);

            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function callback(Request $request)
    {
        Log::info('Paymob callback received', $request->all());

        try {
            $hmac = env('PAYMOB_HMAC');
            
            // Build HMAC string
            $hmacString = 
                $request->amount_cents .
                $request->created_at .
                $request->currency .
                $request->error_occured .
                $request->has_parent_transaction .
                $request->id .
                $request->integration_id .
                $request->is_3d_secure .
                $request->is_auth .
                $request->is_capture .
                $request->is_refunded .
                $request->is_standalone_payment .
                $request->is_voided .
                $request->order .
                $request->owner .
                $request->pending .
                $request->source_data_pan .
                $request->source_data_sub_type .
                $request->source_data_type .
                $request->success;

            $calculatedHmac = hash_hmac('sha512', $hmacString, $hmac);

            if ($calculatedHmac !== $request->hmac) {
                Log::error('HMAC verification failed');
                return response()->json(['error' => 'Invalid HMAC'], 400);
            }

            // Update payment status
            $payment = Payment::where('paymob_order_id', $request->order)->first();
            
            if ($payment && $request->success == 'true') {
                $payment->update(['status' => 'paid']);

                // Update maintenance records
                if ($payment->maintenance_id) {
                    MaintenanceRecord::where('id', $payment->maintenance_id)
                        ->update(['payment_status' => 'paid']);
                }

                if ($payment->maintenance_ids) {
                    $ids = json_decode($payment->maintenance_ids);
                    MaintenanceRecord::whereIn('id', $ids)
                        ->update(['payment_status' => 'paid']);
                }

                Log::info('Payment completed successfully', ['payment_id' => $payment->id]);
            }

            return response()->json(['success' => true]);

        } catch (\Exception $e) {
            Log::error('Callback processing failed', [
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}