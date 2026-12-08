<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\WebhookAlert;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    public function webhook(Request $request)
    {
        $request->validate([
            'event_id' => ['required'],
            'event_type' => ['required'],
            'payload.message_id' => ['required', 'integer'],
            'payload.text' => ['required', 'string'],
        ]);

        $this->createAlert($request);

        $lock = Cache::lock('webhook_'. $request->event_id, WebhookEvent::TIMEOUT_PROCESSING_SECONDS);
        if ($lock->get()) {
            $event = $this->createEvent($request);

            if ($request->event_type === 'message.created') {
                $this->createMessage($event);
                $event->markAsCompleted($request->event_type);
                $response = $this->webhookResponse($request->event_id, WebhookEvent::STATUS_COMPLETED);
            } else {
                $event->markAsFailed("Undefined Event Type");
                $response = $this->webhookResponse($request->event_id, WebhookEvent::STATUS_FAILED);
            }

            $lock->release();
        } else {
            $event = WebhookEvent::where('event_id', $request->event_id)->first();
            $response = $this->webhookResponse($request->event_id, $event ? $event->status : WebhookEvent::STATUS_PENDING);
        }

        DB::transaction(function () use ($request) {
            $event = WebhookEvent::query()
                ->where('event_id', $request->event_id)
                ->lockForUpdate()
                ->first();
            $event->attempts += 1;
            $event->save();
        });

        return $response;
    }

    private function createAlert(Request $request)
    {
        WebhookAlert::create([
            'description' => 'Webhook ' . $request->event_id . ' received',
        ]);
    }

    private function createEvent(Request $request)
    {
        $webhookEvent = null;
        $key = 'create_event_'. $request->event_id;

        Cache::lock($key, 60)->get(function () use ($request, &$webhookEvent) {
            $webhookEvent = WebhookEvent::where('event_id', $request->event_id)->first();
            if (!$webhookEvent) {
                $webhookEvent = WebhookEvent::create([
                    'event_id' => $request->event_id,
                    'event_type' => $request->event_type,
                    'payload' => $request->payload,
                    'started_at' => now(),
                    'status' => WebhookEvent::STATUS_PENDING,
                ]);

                $webhookEvent->markAsProcessing();
            }
        });

        return $webhookEvent;
    }

    private function createMessage(WebhookEvent $webhookEvent)
    {
        $key = 'create_msg_'. $webhookEvent->event_id;

        Cache::lock($key, 60)->get(function () use ($webhookEvent) {
            $message = Message::where('event_id', $webhookEvent->event_id)->first();
            if (!$message) {
                Message::create([
                    'event_id' => $webhookEvent->event_id,
                    'message_id' => $webhookEvent->payload->message_id,
                    'body' => $webhookEvent->payload->text,
                ]);
            }
        });
    }

    private function webhookResponse($eventId, $status)
    {
        return response()->json([
           'event_id' => $eventId,
           'status' => $status,
        ]);
    }
}
