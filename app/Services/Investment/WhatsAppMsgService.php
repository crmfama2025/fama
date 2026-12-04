<?php

namespace App\Services\Investment;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppMsgService
{
    protected string $baseUrl;
    protected string $apiToken;
    protected string $phoneNumberId;

    public function __construct()
    {
        $this->baseUrl       = rtrim(config('services.whatchimp.base_url', 'https://api.whatchimp.com'), '/');
        $this->apiToken      = config('services.whatchimp.api_key');
        $this->phoneNumberId = config('services.whatchimp.phone_number_id');
    }

    // ******************************** old one before whatchimp change ********************************// 
    // protected string $apiUrl;
    // protected string $apiKey;

    // public function __construct()
    // {
    //     // Correct Whatchimp API endpoint for template messages
    //     $this->apiUrl = "https://app.whatchimp.com/api/v1/whatsapp/send/template";
    //     $this->apiKey = config('services.whatchimp.api_key');
    // }

    /**
     * Send a WhatsApp template message via Whatchimp
     *
     * @param string $phone      Recipient phone with country code (no +)
     * @param string $template   Approved template name
     * @param array  $variables  Ordered array of template variables
     * @param string $language   Template language (default 'en')
     * @return array
     */
    // // public function sendTemplateById(string $phone, string $templateId): array
    // // {
    // //     try {
    // //         // normalize phone
    // //         $phone = preg_replace('/[^0-9]/', '', $phone);

    // //         $payload = [
    // //             'apiToken'        => env('WHATCHIMP_API_KEY'),
    // //             'phone_number_id' => env('WHATSAPP_NUMBER_ID'),
    // //             'template_id'     => $templateId,
    // //             'phone_number'    => $phone,
    // //         ];

    // //         $response = Http::asForm()->post(
    // //             'https://app.whatchimp.com/api/v1/whatsapp/send/template',
    // //             $payload
    // //         );

    // //         $data = $response->json();

    // //         \Log::info('Whatchimp Template Response', [
    // //             'payload' => $payload,
    // //             'response' => $data
    // //         ]);

    // //         return $data;
    // //     } catch (\Exception $e) {
    // //         \Log::error('Whatchimp Template Error', [
    // //             'error' => $e->getMessage()
    // //         ]);

    // //         return [
    // //             'status' => 'error',
    // //             'message' => $e->getMessage()
    // //         ];
    // //     }
    // // }
    // public function sendTemplateById(array $payload): array
    // {
    //     try {
    //         // $phone = preg_replace('/[^0-9]/', '', $phone);
    //         $response = Http::asForm()->post(
    //             'https://app.whatchimp.com/api/v1/whatsapp/send',
    //             $payload
    //         );

    //         $data = $response->json();

    //         \Log::info('Whatchimp Template Response', [
    //             'payload'  => $payload,
    //             'response' => $data
    //         ]);
    //         // dd(
    //         //     $response->status(),
    //         //     $response->body(),
    //         //     $response->json()
    //         // );

    //         return $data;
    //     } catch (\Exception $e) {
    //         \Log::error('Whatchimp Template Error', [
    //             'error' => $e->getMessage()
    //         ]);

    //         return [
    //             'status' => 'error',
    //             'message' => $e->getMessage()
    //         ];
    //     }
    // }

    // ******************************** old one before whatchimp change ********************************// 

    public function buildPayload(string $phone, string $template, array $variables): array
    {
        $payload = [
            'apiToken'        => $this->apiToken,
            'phone_number_id' => $this->phoneNumberId,
            'phone_number'    => preg_replace('/\D/', '', $phone),
            'template_id'     => $template,   // name is accepted
        ];

        $n = 1;
        foreach ($variables as $label => $value) {
            $payload["templateVariable-{$label}-{$n}"] = $value;
            $n++;
        }

        return $payload;
    }

    public function sanitizePayload(array $payload): array
    {
        return Arr::except($payload, ['apiToken']);
    }

    public function send(array $payload): array
    {
        try {
            // $response = Http::asForm()
            //     ->timeout(20)
            //     ->post($this->baseUrl . '/api/v1/whatsapp/send/template', $payload);
            $response = Http::asForm()
                ->timeout(20)
                ->withOptions(['verify' => config('services.whatchimp.ca_bundle') ?: true])
                ->post($this->baseUrl . '/api/v1/whatsapp/send/template', $payload);

            $data = $response->json();

            Log::info('Whatchimp response', [
                'http'     => $response->status(),
                'response' => $data,
                'payload'  => $this->sanitizePayload($payload),
            ]);

            if (! is_array($data)) {
                return ['status' => '0', 'message' => 'HTTP ' . $response->status() . ': ' . $response->body()];
            }

            return $data;   // old shape: status "1"/"0", message, wa_message_id
        } catch (\Throwable $e) {
            Log::error('Whatchimp error', ['error' => $e->getMessage()]);
            return ['status' => '0', 'message' => $e->getMessage()];
        }
    }
}
