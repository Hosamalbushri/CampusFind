<?php

namespace CampusFind\LostAndFound\Services\Application;

use CampusFind\LostAndFound\Enums\ClaimStatus;
use CampusFind\LostAndFound\Enums\FoundResponseStatus;
use CampusFind\LostAndFound\Enums\ItemStatus;
use CampusFind\LostAndFound\Models\FoundItem;
use CampusFind\LostAndFound\Models\FoundReportResponse;
use CampusFind\LostAndFound\Models\Handover;
use CampusFind\LostAndFound\Models\LostFoundClaim;
use CampusFind\LostAndFound\Services\ClaimResolutionService;
use CampusFind\LostAndFound\Services\FoundResponseStateService;
use CampusFind\LostAndFound\Services\HandoverService;
use CampusFind\LostAndFound\Services\PublicReference;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Webkul\User\Models\User;

class EmployeeFoundResponseApplicationService
{
    public function __construct(
        private EmployeeReportItemLinkApplicationService $linkService,
        private EmployeeItemApplicationService $itemService,
        private ClaimResolutionService $claimResolutionService,
        private HandoverService $handoverService,
    ) {}

    public function startReview(User $actor, FoundReportResponse $response, ?string $notes = null): FoundReportResponse
    {
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.responses.review');

        return $this->transition($actor, $response, FoundResponseStatus::UNDER_REVIEW, $notes);
    }

    public function reject(User $actor, FoundReportResponse $response, string $notes): FoundReportResponse
    {
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.responses.review');

        if (trim($notes) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        return $this->transition($actor, $response, FoundResponseStatus::REJECTED, $notes);
    }

    public function verify(
        User $actor,
        FoundReportResponse $response,
        string $foundItemReference,
        string $verificationEvidence,
    ): FoundReportResponse {
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.responses.verify');
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.items.edit');

        $foundItemKey = PublicReference::normalize($foundItemReference);
        $verificationEvidence = trim($verificationEvidence);

        if ($verificationEvidence === '') {
            throw new InvalidArgumentException('Verification evidence is required.');
        }

        return DB::transaction(function () use ($actor, $response, $foundItemKey, $verificationEvidence): FoundReportResponse {
            $locked = FoundReportResponse::query()->lockForUpdate()->findOrFail($response->getKey());
            $lockedActor = User::query()->with('role')->lockForUpdate()->find($actor->getKey());

            if (! $lockedActor || ! (bool) $lockedActor->status) {
                throw new DomainException('Found-response verification requires an active employee.');
            }

            LostAndFoundAuthorization::authorizeUser($lockedActor, 'lost_found.responses.verify');
            LostAndFoundAuthorization::authorizeUser($lockedActor, 'lost_found.items.edit');

            if (! in_array($locked->status, [FoundResponseStatus::SUBMITTED, FoundResponseStatus::UNDER_REVIEW], true)) {
                throw new DomainException('Only a submitted or under-review response can be verified.');
            }

            $item = FoundItem::query()->where('public_reference_key', $foundItemKey)->firstOrFail();

            return $this->finalizeVerification($locked, $lockedActor, $item, $verificationEvidence);
        });
    }

    public function verifyWithNewFoundItem(
        User $actor,
        FoundReportResponse $response,
        string $verificationEvidence,
    ): FoundReportResponse {
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.responses.verify');
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.items.edit');
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.items.create');

        $verificationEvidence = trim($verificationEvidence);

        if ($verificationEvidence === '') {
            throw new InvalidArgumentException('Verification evidence is required.');
        }

        return DB::transaction(function () use ($actor, $response, $verificationEvidence): FoundReportResponse {
            $locked = FoundReportResponse::query()->with('lostReport')->lockForUpdate()->findOrFail($response->getKey());
            $lockedActor = User::query()->with('role')->lockForUpdate()->find($actor->getKey());

            if (! $lockedActor || ! (bool) $lockedActor->status) {
                throw new DomainException('Found-response verification requires an active employee.');
            }

            if (! in_array($locked->status, [FoundResponseStatus::SUBMITTED, FoundResponseStatus::UNDER_REVIEW], true)) {
                throw new DomainException('Only a submitted or under-review response can be verified.');
            }

            $report = $locked->lostReport;

            $item = $this->itemService->createFoundItem($lockedActor, [
                'category_id' => $report->category_id,
                'title' => $report->title,
                'found_location' => $locked->found_location,
                'found_at' => $locked->found_at ?? $locked->submitted_at ?? now(),
                'status' => ItemStatus::REPORTED->value,
                'staff_notes' => 'Created from found response '.$locked->public_reference.' (drop-off: '.$locked->dropoff_location.').',
            ]);

            return $this->finalizeVerification($locked, $lockedActor, $item, $verificationEvidence);
        });
    }

    public function completeOwnerHandover(
        User $actor,
        FoundReportResponse $response,
        string $verificationMethod,
        ?string $verificationNote = null,
    ): Handover {
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.handover.complete');
        LostAndFoundAuthorization::authorizeUser($actor, 'lost_found.claims.approve');

        return DB::transaction(function () use ($actor, $response, $verificationMethod, $verificationNote): Handover {
            $locked = FoundReportResponse::query()->with(['lostReport', 'resultingFoundItem'])->lockForUpdate()->findOrFail($response->getKey());

            if ($locked->status !== FoundResponseStatus::VERIFIED || ! $locked->resultingFoundItem) {
                throw new DomainException('Handover requires a verified response linked to a found item.');
            }

            $item = FoundItem::query()->lockForUpdate()->findOrFail($locked->resulting_found_item_id);
            $ownerStudentId = (int) $locked->lostReport->student_id;

            if ($item->approved_claim_id === null) {
                $claim = LostFoundClaim::query()
                    ->where('found_item_id', $item->getKey())
                    ->where('claimant_student_id', $ownerStudentId)
                    ->first();

                if (! $claim) {
                    $claim = LostFoundClaim::query()->create([
                        'found_item_id' => $item->getKey(),
                        'claimant_student_id' => $ownerStudentId,
                        'status' => ClaimStatus::SUBMITTED,
                        'submitted_at' => now(),
                    ]);
                }

                $this->claimResolutionService->approve(
                    $item->getKey(),
                    $claim->getKey(),
                    $actor->getKey(),
                    null,
                    'Approved automatically for verified lost report owner handover ('.$locked->public_reference.').',
                );

                $item->refresh();
            }

            return $this->handoverService->complete(
                $item->getKey(),
                (int) $item->approved_claim_id,
                $ownerStudentId,
                $actor->getKey(),
                $verificationMethod,
                $verificationNote,
            );
        });
    }

    private function finalizeVerification(
        FoundReportResponse $locked,
        User $lockedActor,
        FoundItem $item,
        string $verificationEvidence,
    ): FoundReportResponse {
        if ($locked->status === FoundResponseStatus::SUBMITTED) {
            $from = $locked->status;
            $locked->status = FoundResponseStateService::transition($from, FoundResponseStatus::UNDER_REVIEW);
            $locked->review_started_at = now();
            $locked->reviewer_user_id = $lockedActor->getKey();
            $locked->save();
            $this->appendReview($locked, $lockedActor, $from, FoundResponseStatus::UNDER_REVIEW, null);
        }

        $this->linkService->verifyReportItemPair(
            $lockedActor,
            $locked->lost_report_id,
            $item->getKey(),
            $verificationEvidence,
        );

        $from = $locked->status;
        $locked->status = FoundResponseStateService::transition($from, FoundResponseStatus::VERIFIED);
        $locked->reviewer_user_id = $lockedActor->getKey();
        $locked->resulting_found_item_id = $item->getKey();
        $locked->verified_at = now();
        $locked->save();
        $this->appendReview($locked, $lockedActor, $from, FoundResponseStatus::VERIFIED, $verificationEvidence);

        return $locked->refresh();
    }

    private function transition(
        User $actor,
        FoundReportResponse $response,
        FoundResponseStatus $to,
        ?string $notes,
    ): FoundReportResponse {
        return DB::transaction(function () use ($actor, $response, $to, $notes): FoundReportResponse {
            $locked = FoundReportResponse::query()->lockForUpdate()->findOrFail($response->getKey());
            $lockedActor = User::query()->with('role')->lockForUpdate()->find($actor->getKey());

            if (! $lockedActor || ! (bool) $lockedActor->status) {
                throw new DomainException('Found-response review requires an active employee.');
            }

            LostAndFoundAuthorization::authorizeUser($lockedActor, 'lost_found.responses.review');
            $from = $locked->status;
            $locked->status = FoundResponseStateService::transition($from, $to);
            $locked->reviewer_user_id = $lockedActor->getKey();

            if ($to === FoundResponseStatus::UNDER_REVIEW) {
                $locked->review_started_at = now();
            } elseif ($to === FoundResponseStatus::REJECTED) {
                $locked->rejected_at = now();
            }

            $locked->save();
            $this->appendReview($locked, $lockedActor, $from, $to, $notes);

            return $locked->refresh();
        });
    }

    private function appendReview(
        FoundReportResponse $response,
        User $actor,
        FoundResponseStatus $from,
        FoundResponseStatus $to,
        ?string $notes,
    ): void {
        $response->reviews()->create([
            'reviewer_user_id' => $actor->getKey(),
            'from_status' => $from,
            'to_status' => $to,
            'staff_notes' => $notes,
            'reviewed_at' => now(),
        ]);
    }
}
