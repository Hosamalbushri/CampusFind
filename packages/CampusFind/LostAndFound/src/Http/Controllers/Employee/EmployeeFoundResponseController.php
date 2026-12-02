<?php

namespace CampusFind\LostAndFound\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use CampusFind\LostAndFound\DataGrids\Employee\FoundResponseDataGrid;
use CampusFind\LostAndFound\Enums\ItemStatus;
use CampusFind\LostAndFound\Http\Requests\Employee\CompleteHandoverRequest;
use CampusFind\LostAndFound\Http\Requests\Employee\RejectFoundResponseRequest;
use CampusFind\LostAndFound\Http\Requests\Employee\ReviewFoundResponseRequest;
use CampusFind\LostAndFound\Http\Requests\Employee\VerifyFoundResponseRequest;
use CampusFind\LostAndFound\Models\FoundItem;
use CampusFind\LostAndFound\Models\FoundReportResponse;
use CampusFind\LostAndFound\Models\FoundReportResponseImage;
use CampusFind\LostAndFound\Services\Application\EmployeeFoundResponseApplicationService;
use CampusFind\LostAndFound\Services\Application\LostAndFoundAuthorization;
use CampusFind\LostAndFound\Services\FoundResponseImageService;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\Response;

class EmployeeFoundResponseController extends Controller
{
    public function __construct(private EmployeeFoundResponseApplicationService $service) {}

    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeRead();

        if ($request->ajax()) {
            return datagrid(FoundResponseDataGrid::class)->process();
        }

        return view('lost_found::employee.responses.index');
    }

    public function show(int $id): View
    {
        $this->authorizeRead();
        $response = FoundReportResponse::query()
            ->with([
                'lostReport:id,public_reference,title,status',
                'responder:id,name,university_card_number',
                'reviewer:id,name',
                'resultingFoundItem:id,public_reference,title,status',
                'images:id,response_id,mime_type,byte_size,submitted_at',
                'reviews.reviewer:id,name',
            ])
            ->findOrFail($id);

        $availableFoundItems = FoundItem::query()
            ->whereIn('status', [ItemStatus::REPORTED->value, ItemStatus::IN_CUSTODY->value])
            ->whereDoesntHave('verifiedReportLink')
            ->latest('id')
            ->limit(50)
            ->get(['id', 'public_reference', 'title', 'status']);

        return view('lost_found::employee.responses.show', compact('response', 'availableFoundItems'));
    }

    public function image(int $id, int $imageId): Response
    {
        $this->authorizeRead();
        $image = FoundReportResponseImage::query()
            ->where('response_id', $id)
            ->where('id', $imageId)
            ->firstOrFail();
        $disk = Storage::disk(app(FoundResponseImageService::class)->diskName());
        abort_unless($disk->exists($image->storage_key), 404);

        return $disk->response($image->storage_key, 'found-response-image', [
            'Content-Type' => $image->mime_type,
            'Content-Disposition' => 'inline',
        ]);
    }

    public function review(ReviewFoundResponseRequest $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->service->startReview(
                auth('user')->user(),
                FoundReportResponse::findOrFail($id),
                $request->validated('notes'),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($request, $e->getMessage());
        }

        return $this->success($request, $updated, 'lost_found::app.admin.responses.reviewed_success');
    }

    public function reject(RejectFoundResponseRequest $request, int $id): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->service->reject(
                auth('user')->user(),
                FoundReportResponse::findOrFail($id),
                $request->validated('notes'),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($request, $e->getMessage());
        }

        return $this->success($request, $updated, 'lost_found::app.admin.responses.rejected_success');
    }

    public function verify(VerifyFoundResponseRequest $request, int $id): JsonResponse|RedirectResponse
    {
        $response = FoundReportResponse::findOrFail($id);

        try {
            $updated = $request->boolean('create_found_item')
                ? $this->service->verifyWithNewFoundItem(
                    auth('user')->user(),
                    $response,
                    $request->validated('verification_evidence'),
                )
                : $this->service->verify(
                    auth('user')->user(),
                    $response,
                    (string) $request->validated('found_item_reference'),
                    $request->validated('verification_evidence'),
                );
        } catch (DomainException|InvalidArgumentException|ModelNotFoundException $e) {
            return $this->failure($request, $e instanceof ModelNotFoundException
                ? trans('lost_found::app.employee.responses.found_item_not_found')
                : $e->getMessage());
        }

        return $this->success($request, $updated, 'lost_found::app.admin.responses.verified_success');
    }

    public function handover(CompleteHandoverRequest $request, int $id): JsonResponse|RedirectResponse
    {
        $response = FoundReportResponse::findOrFail($id);

        try {
            $this->service->completeOwnerHandover(
                auth('user')->user(),
                $response,
                $request->validated('verification_method'),
                $request->validated('verification_note'),
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->failure($request, $e->getMessage());
        }

        return $this->success($request, $response->refresh(), 'lost_found::app.employee.handover_complete');
    }

    private function authorizeRead(): void
    {
        LostAndFoundAuthorization::authorizeUser(auth('user')->user(), 'lost_found.responses.view');
    }

    private function success($request, FoundReportResponse $response, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => trans($message),
                'data' => ['reference' => $response->public_reference, 'status' => $response->status->value],
            ]);
        }

        return redirect()->route('admin.lost_found.responses.show', $response->id)->with('success', trans($message));
    }

    private function failure($request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()->back()->withErrors(['error' => $message])->withInput();
    }
}
