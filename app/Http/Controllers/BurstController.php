<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class BurstController extends Controller
{
    public function burst()
    {
        $data = [];
        for ($i = 1; $i <= 50; $i++) {
            $data[] = [
                "event_id" => "evt_$i",
                "event_type" => "message.created",
                "payload" => [
                    "message_id" => 1000+$i,
                    "text" => "lurem ipsum",
                ]
            ];
        }

        //duplicate events
        for ($i = 1; $i <= 10; $i++) {
            $data[] = [
                "event_id" => "evt_duplicate",
                "event_type" => "message.created",
                "payload" => [
                    "message_id" => 2000,
                    "text" => "salam"
                ]
            ];
        }

        $url = env('APP_URL') . '/webhook';

        $responses = Http::pool(function ($pool) use ($url, $data) {
            return collect($data)->map(function ($datum) use ($pool, $url) {
                return $pool->post($url, $datum);
            })->all();
        });

        return response()->json(["message" => count($data) . " Request Has Been Sent"]);
    }
}
