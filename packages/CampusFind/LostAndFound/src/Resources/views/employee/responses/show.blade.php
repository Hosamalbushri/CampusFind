<x-admin::layouts>
    <x-slot:title>
        @lang('lost_found::app.employee.responses.detail_title', ['reference' => $response->public_reference])
    </x-slot>

    @php
        $responseStatusClass = match ($response->status->value) {
            'submitted' => 'badge-warning',
            'under_review' => 'badge-info',
            'verified' => 'badge-success',
            'rejected' => 'badge-danger',
            'cancelled' => 'badge-secondary',
            default => 'badge-secondary',
        };

        $responseState = [
            'id' => $response->id,
            'public_reference' => $response->public_reference,
            'status' => $response->status->value,
            'report_status' => $response->lostReport->status->value,
            'resulting_found_item' => $response->resultingFoundItem ? [
                'id' => $response->resultingFoundItem->id,
                'public_reference' => $response->resultingFoundItem->public_reference,
                'title' => $response->resultingFoundItem->title,
                'status' => $response->resultingFoundItem->status->value,
            ] : null,
        ];
    @endphp

    <div class="flex flex-col gap-4">
        <!-- Top Toolbar -->
        <div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm dark:border-gray-800 dark:bg-gray-900 dark:text-gray-300">
            <div class="flex flex-col gap-2">
                <div class="flex cursor-pointer items-center">
                    <x-admin::breadcrumbs name="admin.lost_found.responses.show" :entity="$response->id" />
                </div>

                <div class="text-xl font-bold dark:text-white">
                    @lang('lost_found::app.employee.responses.detail_title', ['reference' => $response->public_reference])
                </div>
            </div>

            <div class="flex items-center gap-x-2.5">
                <a
                    href="{{ route('admin.lost_found.responses.index') }}"
                    class="transparent-button"
                >
                    @lang('lost_found::app.employee.responses.title')
                </a>
            </div>
        </div>

        @if ($response->lostReport->status->value === 'draft')
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                @lang('lost_found::app.employee.responses.draft_report_warning')
            </div>
        @endif

        <v-response-actions
            :response-data='@json($responseState)'
            review-url="{{ route('admin.lost_found.responses.review', $response->id) }}"
            verify-url="{{ route('admin.lost_found.responses.verify', $response->id) }}"
            reject-url="{{ route('admin.lost_found.responses.reject', $response->id) }}"
            receive-custody-url="{{ $response->resultingFoundItem ? route('admin.lost_found.custody.receive', $response->resultingFoundItem->id) : '' }}"
            handover-url="{{ route('admin.lost_found.responses.handover', $response->id) }}"
        >
            <div class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900 dark:text-white">
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <span class="text-xs text-gray-500 block mb-1">@lang('lost_found::app.employee.responses.status'):</span>
                        <span class="badge badge-sm {{ $responseStatusClass }} font-medium">
                            @lang('lost_found::app.employee.responses.statuses.'.$response->status->value)
                        </span>
                    </div>

                    <div>
                        <span class="text-xs text-gray-500">@lang('lost_found::app.employee.responses.report'):</span>
                        <p class="font-medium mt-1">
                            {{ $response->lostReport->public_reference }} — {{ $response->lostReport->title }}
                            (@lang('lost_found::app.employee.reports.statuses.'.$response->lostReport->status->value))
                        </p>
                    </div>

                    <div>
                        <span class="text-xs text-gray-500">@lang('lost_found::app.employee.responses.responder'):</span>
                        <p class="font-medium mt-1">{{ $response->responder->name }} ({{ $response->responder->university_card_number }})</p>
                    </div>

                    <div>
                        <span class="text-xs text-gray-500">@lang('lost_found::app.employee.responses.found_location'):</span>
                        <p class="font-medium mt-1">{{ $response->found_location }}</p>
                    </div>

                    <div>
                        <span class="text-xs text-gray-500">@lang('lost_found::app.employee.responses.dropoff_location'):</span>
                        <p class="font-medium mt-1">{{ $response->dropoff_location }}</p>
                    </div>

                    <div>
                        <span class="text-xs text-gray-500">@lang('lost_found::app.employee.responses.found_at'):</span>
                        <p class="font-medium mt-1">{{ $response->found_at?->format('Y-m-d H:i') ?: trans('lost_found::app.employee.responses.none') }}</p>
                    </div>

                    @if ($response->resultingFoundItem)
                        <div class="md:col-span-3">
                            <span class="text-xs text-gray-500">@lang('lost_found::app.employee.responses.linked_found_item'):</span>
                            <p class="font-medium mt-1">
                                <a href="{{ route('admin.lost_found.items.claims.index', $response->resultingFoundItem->id) }}" class="text-blue-600 hover:underline">
                                    {{ $response->resultingFoundItem->public_reference }} — {{ $response->resultingFoundItem->title }}
                                </a>
                                (@lang('lost_found::app.employee.items.statuses.'.$response->resultingFoundItem->status->value))
                            </p>
                        </div>
                    @endif

                    <div class="md:col-span-3">
                        <span class="text-xs text-gray-500">@lang('lost_found::app.employee.responses.message'):</span>
                        <p class="mt-1 whitespace-pre-line text-sm">{{ $response->message ?: trans('lost_found::app.employee.responses.none') }}</p>
                    </div>
                </div>

                <!-- Images Section -->
                <div class="mt-2">
                    <h2 class="text-lg font-bold border-b border-gray-200 pb-2 dark:border-gray-800">
                        @lang('lost_found::app.employee.responses.images')
                    </h2>
                    <div class="flex flex-wrap gap-3 pt-3">
                        @forelse ($response->images as $image)
                            <a
                                href="{{ route('admin.lost_found.responses.images.show', [$response->id, $image->id]) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 dark:bg-blue-900/40 dark:text-blue-300"
                            >
                                @lang('lost_found::app.employee.responses.image_number', ['number' => $loop->iteration])
                            </a>
                        @empty
                            <p class="text-sm text-gray-500">@lang('lost_found::app.employee.responses.none')</p>
                        @endforelse
                    </div>
                </div>

                <!-- Review History -->
                <div class="mt-2">
                    <h2 class="text-lg font-bold border-b border-gray-200 pb-2 dark:border-gray-800">
                        @lang('lost_found::app.employee.responses.review_history')
                    </h2>
                    <div class="flex flex-col gap-3 pt-3">
                        @forelse ($response->reviews as $review)
                            <div class="rounded-md border border-gray-100 bg-gray-50 p-3 dark:border-gray-800 dark:bg-gray-800">
                                <div class="flex justify-between text-xs text-gray-500">
                                    <span>
                                        @lang('lost_found::app.employee.responses.statuses.'.$review->from_status->value)
                                        &rarr;
                                        <span class="font-semibold text-gray-700 dark:text-gray-300">
                                            @lang('lost_found::app.employee.responses.statuses.'.$review->to_status->value)
                                        </span>
                                    </span>
                                    <span>{{ $review->reviewed_at?->format('Y-m-d H:i') }} — {{ $review->reviewer->name }}</span>
                                </div>
                                @if ($review->staff_notes)
                                    <p class="mt-2 whitespace-pre-wrap text-sm text-gray-600 dark:text-gray-300">{{ $review->staff_notes }}</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">@lang('lost_found::app.employee.responses.none')</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </v-response-actions>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="response-actions-template"
        >
            <div class="flex flex-col gap-4">
                <!-- Action Buttons Banner -->
                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-800 dark:bg-gray-900">
                    <span class="text-sm font-semibold text-gray-700 dark:text-gray-300">
                        @lang('lost_found::app.employee.items.actions'):
                    </span>

                    @if (bouncer()->hasPermission('lost_found.responses.review'))
                        <button
                            v-if="responseData.status === 'submitted'"
                            type="button"
                            class="secondary-button"
                            @click="$refs.reviewModal.open()"
                        >
                            @lang('lost_found::app.employee.responses.start_review')
                        </button>
                    @endif

                    @if (bouncer()->hasPermission('lost_found.responses.verify') && bouncer()->hasPermission('lost_found.items.edit'))
                        <button
                            v-if="['submitted', 'under_review'].includes(responseData.status)"
                            type="button"
                            class="primary-button"
                            @click="$refs.verifyModal.open()"
                        >
                            @lang('lost_found::app.employee.responses.verify')
                        </button>
                    @endif

                    @if (bouncer()->hasPermission('lost_found.responses.review'))
                        <button
                            v-if="['submitted', 'under_review'].includes(responseData.status)"
                            type="button"
                            class="danger-button"
                            @click="$refs.rejectModal.open()"
                        >
                            @lang('lost_found::app.employee.responses.reject')
                        </button>
                    @endif

                    @if (bouncer()->hasPermission('lost_found.custody.manage'))
                        <button
                            v-if="responseData.status === 'verified' && responseData.resulting_found_item && ['draft', 'reported'].includes(responseData.resulting_found_item.status)"
                            type="button"
                            class="secondary-button"
                            @click="$refs.receiveCustodyModal.open()"
                        >
                            @lang('lost_found::app.employee.items.receive_custody')
                        </button>
                    @endif

                    @if (bouncer()->hasPermission('lost_found.handover.complete') && bouncer()->hasPermission('lost_found.claims.approve'))
                        <button
                            v-if="responseData.status === 'verified' && responseData.resulting_found_item && responseData.resulting_found_item.status === 'in_custody'"
                            type="button"
                            class="primary-button"
                            @click="$refs.handoverModal.open()"
                        >
                            @lang('lost_found::app.employee.handover_complete')
                        </button>
                    @endif
                </div>

                <slot></slot>

                <!-- Start Review Modal -->
                <x-admin::form v-slot="{ handleSubmit }" as="div">
                    <form @submit="handleSubmit($event, performReview)" ref="reviewForm">
                        <x-admin::modal ref="reviewModal">
                            <x-slot:header>
                                <p class="text-lg font-bold text-gray-800 dark:text-white">
                                    @lang('lost_found::app.employee.responses.start_review')
                                </p>
                            </x-slot>

                            <x-slot:content>
                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label>
                                        @lang('lost_found::app.employee.responses.notes')
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="textarea"
                                        name="notes"
                                        :label="trans('lost_found::app.employee.responses.notes')"
                                        rows="3"
                                    />

                                    <x-admin::form.control-group.error control-name="notes" />
                                </x-admin::form.control-group>
                            </x-slot>

                            <x-slot:footer>
                                <x-admin::button
                                    button-type="submit"
                                    class="primary-button justify-center"
                                    :title="trans('lost_found::app.employee.responses.start_review')"
                                    ::loading="isProcessing"
                                    ::disabled="isProcessing"
                                />
                            </x-slot>
                        </x-admin::modal>
                    </form>
                </x-admin::form>

                <!-- Verify & Accept Modal -->
                <x-admin::form v-slot="{ handleSubmit }" as="div">
                    <form @submit="handleSubmit($event, performVerify)" ref="verifyForm">
                        <x-admin::modal ref="verifyModal">
                            <x-slot:header>
                                <p class="text-lg font-bold text-gray-800 dark:text-white">
                                    @lang('lost_found::app.employee.responses.verify')
                                </p>
                            </x-slot>

                            <x-slot:content>
                                <div class="grid gap-4">
                                    @if (bouncer()->hasPermission('lost_found.items.create'))
                                        <label class="flex items-center gap-2 text-sm font-semibold text-gray-700 dark:text-gray-300">
                                            <input
                                                type="checkbox"
                                                name="create_found_item"
                                                value="1"
                                                v-model="createFoundItem"
                                            />
                                            <span>@lang('lost_found::app.employee.responses.create_new_found_item')</span>
                                        </label>
                                    @endif

                                    <div v-if="!createFoundItem" class="grid gap-4">
                                        @if (($availableFoundItems ?? collect())->isNotEmpty())
                                            <x-admin::form.control-group>
                                                <x-admin::form.control-group.label>
                                                    @lang('lost_found::app.employee.responses.select_found_item')
                                                </x-admin::form.control-group.label>

                                                <select
                                                    class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                                                    @change="selectedReference = $event.target.value"
                                                >
                                                    <option value="">@lang('lost_found::app.employee.responses.select_found_item')</option>
                                                    @foreach ($availableFoundItems as $item)
                                                        <option value="{{ $item->public_reference }}">
                                                            {{ $item->public_reference }} — {{ $item->title }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </x-admin::form.control-group>
                                        @endif

                                        <x-admin::form.control-group>
                                            <x-admin::form.control-group.label class="required">
                                                @lang('lost_found::app.employee.responses.found_item_reference')
                                            </x-admin::form.control-group.label>

                                            <x-admin::form.control-group.control
                                                type="text"
                                                name="found_item_reference"
                                                v-model="selectedReference"
                                                ::rules="createFoundItem ? '' : 'required|max:64'"
                                                :label="trans('lost_found::app.employee.responses.found_item_reference')"
                                            />

                                            <x-admin::form.control-group.error control-name="found_item_reference" />
                                        </x-admin::form.control-group>
                                    </div>

                                    <x-admin::form.control-group>
                                        <x-admin::form.control-group.label class="required">
                                            @lang('lost_found::app.employee.responses.verification_evidence')
                                        </x-admin::form.control-group.label>

                                        <x-admin::form.control-group.control
                                            type="textarea"
                                            name="verification_evidence"
                                            rules="required|max:2000"
                                            :label="trans('lost_found::app.employee.responses.verification_evidence')"
                                            rows="3"
                                        />

                                        <x-admin::form.control-group.error control-name="verification_evidence" />
                                    </x-admin::form.control-group>
                                </div>
                            </x-slot>

                            <x-slot:footer>
                                <x-admin::button
                                    button-type="submit"
                                    class="primary-button justify-center"
                                    :title="trans('lost_found::app.employee.responses.verify')"
                                    ::loading="isProcessing"
                                    ::disabled="isProcessing"
                                />
                            </x-slot>
                        </x-admin::modal>
                    </form>
                </x-admin::form>

                <!-- Reject Modal -->
                <x-admin::form v-slot="{ handleSubmit }" as="div">
                    <form @submit="handleSubmit($event, performReject)" ref="rejectForm">
                        <x-admin::modal ref="rejectModal">
                            <x-slot:header>
                                <p class="text-lg font-bold text-gray-800 dark:text-white">
                                    @lang('lost_found::app.employee.responses.reject')
                                </p>
                            </x-slot>

                            <x-slot:content>
                                <x-admin::form.control-group>
                                    <x-admin::form.control-group.label class="required">
                                        @lang('lost_found::app.employee.responses.rejection_reason')
                                    </x-admin::form.control-group.label>

                                    <x-admin::form.control-group.control
                                        type="textarea"
                                        name="notes"
                                        rules="required|max:2000"
                                        :label="trans('lost_found::app.employee.responses.rejection_reason')"
                                        rows="3"
                                    />

                                    <x-admin::form.control-group.error control-name="notes" />
                                </x-admin::form.control-group>
                            </x-slot>

                            <x-slot:footer>
                                <x-admin::button
                                    button-type="submit"
                                    class="danger-button justify-center"
                                    :title="trans('lost_found::app.employee.responses.reject')"
                                    ::loading="isProcessing"
                                    ::disabled="isProcessing"
                                />
                            </x-slot>
                        </x-admin::modal>
                    </form>
                </x-admin::form>

                <!-- Receive Custody Modal -->
                <x-admin::form v-slot="{ handleSubmit }" as="div">
                    <form @submit="handleSubmit($event, performReceiveCustody)" ref="receiveCustodyForm">
                        <x-admin::modal ref="receiveCustodyModal">
                            <x-slot:header>
                                <p class="text-lg font-bold text-gray-800 dark:text-white">
                                    @lang('lost_found::app.employee.items.receive_custody_title')
                                </p>
                            </x-slot>

                            <x-slot:content>
                                <div class="grid gap-4">
                                    <x-admin::form.control-group>
                                        <x-admin::form.control-group.label class="required">
                                            @lang('lost_found::app.employee.items.form.storage_location')
                                        </x-admin::form.control-group.label>

                                        <x-admin::form.control-group.control
                                            type="text"
                                            name="storage_location"
                                            rules="required|max:255"
                                            :label="trans('lost_found::app.employee.items.form.storage_location')"
                                        />

                                        <x-admin::form.control-group.error control-name="storage_location" />
                                    </x-admin::form.control-group>

                                    <x-admin::form.control-group>
                                        <x-admin::form.control-group.label>
                                            @lang('lost_found::app.employee.items.form.notes')
                                        </x-admin::form.control-group.label>

                                        <x-admin::form.control-group.control
                                            type="textarea"
                                            name="notes"
                                            :label="trans('lost_found::app.employee.items.form.notes')"
                                            rows="3"
                                        />

                                        <x-admin::form.control-group.error control-name="notes" />
                                    </x-admin::form.control-group>
                                </div>
                            </x-slot>

                            <x-slot:footer>
                                <x-admin::button
                                    button-type="submit"
                                    class="primary-button justify-center"
                                    :title="trans('lost_found::app.employee.items.receive_custody')"
                                    ::loading="isProcessing"
                                    ::disabled="isProcessing"
                                />
                            </x-slot>
                        </x-admin::modal>
                    </form>
                </x-admin::form>

                <!-- Complete Owner Handover Modal -->
                <x-admin::form v-slot="{ handleSubmit }" as="div">
                    <form @submit="handleSubmit($event, performHandover)" ref="handoverForm">
                        <x-admin::modal ref="handoverModal">
                            <x-slot:header>
                                <p class="text-lg font-bold text-gray-800 dark:text-white">
                                    @lang('lost_found::app.employee.items.complete_handover_title')
                                </p>
                            </x-slot>

                            <x-slot:content>
                                <div class="grid gap-4">
                                    <x-admin::form.control-group>
                                        <x-admin::form.control-group.label class="required">
                                            @lang('lost_found::app.employee.items.form.identity_verification_ref')
                                        </x-admin::form.control-group.label>

                                        <x-admin::form.control-group.control
                                            type="text"
                                            name="verification_method"
                                            rules="required|max:255"
                                            :label="trans('lost_found::app.employee.items.form.identity_verification_ref')"
                                        />

                                        <x-admin::form.control-group.error control-name="verification_method" />
                                    </x-admin::form.control-group>

                                    <x-admin::form.control-group>
                                        <x-admin::form.control-group.label>
                                            @lang('lost_found::app.employee.items.form.notes')
                                        </x-admin::form.control-group.label>

                                        <x-admin::form.control-group.control
                                            type="textarea"
                                            name="verification_note"
                                            :label="trans('lost_found::app.employee.items.form.notes')"
                                            rows="3"
                                        />

                                        <x-admin::form.control-group.error control-name="verification_note" />
                                    </x-admin::form.control-group>
                                </div>
                            </x-slot>

                            <x-slot:footer>
                                <x-admin::button
                                    button-type="submit"
                                    class="primary-button justify-center"
                                    :title="trans('lost_found::app.employee.items.complete_handover')"
                                    ::loading="isProcessing"
                                    ::disabled="isProcessing"
                                />
                            </x-slot>
                        </x-admin::modal>
                    </form>
                </x-admin::form>
            </div>
        </script>

        <script type="module">
            app.component('v-response-actions', {
                template: '#response-actions-template',

                props: {
                    responseData: { type: Object, required: true },
                    reviewUrl: String,
                    verifyUrl: String,
                    rejectUrl: String,
                    receiveCustodyUrl: String,
                    handoverUrl: String,
                },

                data() {
                    return {
                        isProcessing: false,
                        createFoundItem: false,
                        selectedReference: '',
                    };
                },

                methods: {
                    performReview(params, { resetForm, setErrors }) {
                        this.executeAction(this.reviewUrl, new FormData(this.$refs.reviewForm), this.$refs.reviewModal, resetForm, setErrors);
                    },

                    performVerify(params, { resetForm, setErrors }) {
                        this.executeAction(this.verifyUrl, new FormData(this.$refs.verifyForm), this.$refs.verifyModal, resetForm, setErrors);
                    },

                    performReject(params, { resetForm, setErrors }) {
                        this.executeAction(this.rejectUrl, new FormData(this.$refs.rejectForm), this.$refs.rejectModal, resetForm, setErrors);
                    },

                    performReceiveCustody(params, { resetForm, setErrors }) {
                        this.executeAction(this.receiveCustodyUrl, new FormData(this.$refs.receiveCustodyForm), this.$refs.receiveCustodyModal, resetForm, setErrors);
                    },

                    performHandover(params, { resetForm, setErrors }) {
                        this.executeAction(this.handoverUrl, new FormData(this.$refs.handoverForm), this.$refs.handoverModal, resetForm, setErrors);
                    },

                    executeAction(url, formData, modalRef, resetForm, setErrors) {
                        this.isProcessing = true;

                        this.$axios.post(url, formData)
                            .then(response => {
                                this.isProcessing = false;
                                modalRef.close();
                                this.$emitter.emit('add-flash', {
                                    type: 'success',
                                    message: response.data.message
                                });
                                resetForm();
                                setTimeout(() => window.location.reload(), 500);
                            })
                            .catch(error => {
                                this.isProcessing = false;
                                if (error.response && error.response.status === 422 && error.response.data.errors) {
                                    setErrors(error.response.data.errors);
                                } else {
                                    this.$emitter.emit('add-flash', {
                                        type: 'error',
                                        message: error.response?.data?.message || 'Action failed'
                                    });
                                }
                            });
                    }
                }
            });
        </script>
    @endPushOnce
</x-admin::layouts>
