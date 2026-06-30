<?php

namespace App\Support;

use App\Models\DocumentRequest;
use App\Models\Inquiry;
use App\Models\Negotiation;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Model;

class NotificationDispatcher
{
    public static function notify(User $user, string $type, string $title, ?string $body = null, ?Model $related = null): UserNotification
    {
        return UserNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'related_type' => $related?->getMorphClass(),
            'related_id' => $related?->getKey(),
        ]);
    }

    public static function notifyAdmins(string $type, string $title, ?string $body = null, ?Model $related = null): void
    {
        User::query()->where('is_admin', true)->get()->each(
            fn (User $admin) => self::notify($admin, $type, $title, $body, $related),
        );
    }

    public static function inquiryCreated(Inquiry $inquiry): void
    {
        $projectTitle = $inquiry->project?->title ?? '案件';
        self::notifyAdmins(
            'inquiry.created',
            "新しい問い合わせ: {$projectTitle}",
            "{$inquiry->name} 様から問い合わせがありました。",
            $inquiry,
        );
    }

    public static function inquiryStatusChanged(Inquiry $inquiry, string $previousStatus): void
    {
        if (! $inquiry->user) {
            return;
        }

        self::notify(
            $inquiry->user,
            'inquiry.status_updated',
            '問い合わせステータスが更新されました',
            "ステータスが「{$previousStatus}」から「{$inquiry->status}」に変更されました。",
            $inquiry,
        );
    }

    public static function negotiationStatusChanged(Negotiation $negotiation, string $previousStatus): void
    {
        if (! $negotiation->buyer) {
            return;
        }

        self::notify(
            $negotiation->buyer,
            'negotiation.status_updated',
            '商談ステータスが更新されました',
            "ステータスが「{$previousStatus}」から「{$negotiation->status}」に変更されました。",
            $negotiation,
        );
    }

    public static function documentRequestCreated(DocumentRequest $documentRequest): void
    {
        $projectTitle = $documentRequest->project?->title ?? '案件';
        self::notifyAdmins(
            'document_request.created',
            "新しい資料請求: {$projectTitle}",
            "{$documentRequest->name} 様から資料請求が届いています。",
            $documentRequest,
        );
    }

    public static function documentRequestStatusChanged(DocumentRequest $documentRequest, string $previousStatus): void
    {
        if (! $documentRequest->user) {
            return;
        }

        self::notify(
            $documentRequest->user,
            'document_request.status_updated',
            '資料請求ステータスが更新されました',
            "ステータスが「{$previousStatus}」から「{$documentRequest->status}」に変更されました。",
            $documentRequest,
        );
    }
}
