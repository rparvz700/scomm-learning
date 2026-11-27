<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\LearningItem;
use App\Models\LearningRecord;
use App\Models\User;

/** Issues one certificate per person and item the first time it is completed; the holder name and title are frozen at that moment. */
class CertificateService
{
    public function issueFor(LearningRecord $record): ?Certificate
    {
        $user = User::find($record->user_id);
        $item = LearningItem::find($record->learning_item_id);

        // live sessions record attendance only; no certificates for them
        if (! $user || ! $item || $item->type === 'session' || $record->status !== LearningRecord::COMPLETED) {
            return null;
        }

        $certificate = Certificate::firstOrCreate(
            ['user_id' => $user->id, 'learning_item_id' => $item->id],
            ['code' => $this->newCode(), 'holder_name' => $user->name, 'title' => $item->title, 'issued_at' => $record->completed_at ?? now()],
        );

        if ($record->certificate_id !== $certificate->code) {
            $record->forceFill(['certificate_id' => $certificate->code])->save();
        }

        return $certificate;
    }

    /** Short, unambiguous code, e.g. "K7M2-QX9D-4PTA" (no 0/O/1/I). */
    private function newCode(): string
    {
        do {
            $raw = '';
            foreach (range(1, 12) as $i) {
                $raw .= 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'[random_int(0, 31)];
            }
            $code = implode('-', str_split($raw, 4));
        } while (Certificate::where('code', $code)->exists());

        return $code;
    }
}
