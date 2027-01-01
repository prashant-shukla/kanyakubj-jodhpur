<?php

namespace App\Models\Concerns;

use Illuminate\Validation\ValidationException;

/** For entries of members that the committee reads before others see them: status, note, reviewed_by, reviewed_at. */
trait NeedsApproval
{
    /** Tells the member about the decision. */
    abstract protected function announceDecision(): void;

    /** Changes with the content, so that an admin never approves something other than what they read. */
    public function version(): string
    {
        return md5(json_encode([$this->only([...$this->fillable, 'photo', 'status'])]));
    }

    public function decide(string $status, string $seen, ?string $note = null): void
    {
        $this->getConnection()->transaction(function () use ($status, $seen, $note) {
            $row = self::lockForUpdate()->find($this->id);
            if (! $row || $row->version() !== $seen) {
                throw ValidationException::withMessages(['status' => 'The member changed this while you were reading. Open it again.']);
            }
            $row->forceFill(['status' => $status, 'note' => $note, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()])->save();
        });
        $this->refresh();
        $this->announceDecision();
    }
}
