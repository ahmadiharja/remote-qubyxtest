@php
    $isAlertFormSuper = \App\Services\Operations\ScopeAccess::fromRequest(request())->isSuper();
    $isEditingAlert = (int)($alert->id ?? 0) > 0;
@endphp
<form method="post" class="alert-pane-form" data-alert-rule-form>
    {{ csrf_field() }}
    <input type="hidden" name="id" value="{{ $alert->id }}">
    <div class="sp-scroll alert-pane-field-scroll">
        <div class="alert-pane-fields">
            <div class="alert-pane-field">
                <label for="alert-recipient-email">{{ __('Recipient email') }}</label>
                {{ Form::email('email', $alert->email, ['id' => 'alert-recipient-email', 'required' => true, 'class' => 'alert-pane-input', 'placeholder' => 'name@example.com']) }}
            </div>
            <label class="alert-pane-option">
                <input type="checkbox" value="1" name="actived" @if ($alert->actived == 1) checked @endif>
                <span>
                    <strong>{{ __('Enable alert') }}</strong>
                    <span>{{ __('Disabled rules remain saved but stop receiving notifications.') }}</span>
                </span>
            </label>
            <label class="alert-pane-option">
                <input type="checkbox" value="1" name="daily_report" @if ($alert->daily_report == 1) checked @endif>
                <span>
                    <strong>{{ __('Send daily report') }}</strong>
                    <span>{{ __('Include this recipient in the scheduled daily summary email.') }}</span>
                </span>
            </label>
            @if(!$isAlertFormSuper)
                <div hidden aria-hidden="true" class="alert-pane-fixed-facility">
                    <x-facility-field :facilities="$facilities" :selected="$alert->facility_id" />
                </div>
            @else
                <div class="alert-pane-field">
                    <label id="alert-facility-label">{{ __('Select Facility') }}</label>
                    <div class="alert-pane-facility" data-searchable-select="facility">
                        <input type="hidden" name="facility_id" value="{{ $alert->facility_id }}">
                        <button type="button" data-role="trigger" class="alert-pane-input alert-pane-facility-trigger" aria-labelledby="alert-facility-label" aria-expanded="false" aria-controls="alert-facility-options">
                            <span data-role="label">{{ __('All facilities') }}</span>
                            <img src="{{ asset('images/settings-panes/636be93a-c683-49e1-bb86-82494b207401.svg') }}" alt="" aria-hidden="true">
                        </button>
                        <div id="alert-facility-options" data-role="panel" class="hidden alert-pane-facility-panel">
                            <input data-role="search" type="search" aria-label="{{ __('Search facilities') }}" placeholder="{{ __('Search facilities...') }}" class="alert-pane-input">
                            <div class="alert-pane-facility-options">
                                <button type="button" data-role="option" data-value="" data-label="{{ __('All facilities') }}">{{ __('All facilities') }}</button>
                                @foreach($facilities as $facilityId => $facilityName)
                                    <button type="button" data-role="option" data-value="{{ $facilityId }}" data-label="{{ $facilityName }}">{{ $facilityName }}</button>
                                @endforeach
                                <div data-role="empty" class="hidden alert-pane-facility-empty">{{ __('No facilities found.') }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            <div data-alert-submit-error data-feedback-error role="alert" class="hidden"></div>
        </div>
    </div>
    <footer class="sp-footer alert-pane-footer">
        <button type="button" onclick="window.closeAlertPanel && window.closeAlertPanel()">{{ __('Cancel') }}</button>
        <button class="sp-primary" type="submit">{{ $isEditingAlert ? __('Save') : __('Submit') }}</button>
    </footer>
</form>
