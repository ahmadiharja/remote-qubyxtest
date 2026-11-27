@include('common.navigations.header')

<div class="client-preferences-page settings-refinement flex flex-col gap-4 pb-8">
    <x-workstation-settings-editor
        title="Application Settings"
        description="Configure workstation settings for this application."
        :load-ws-id="$load_ws_id"
        :multiple="false"
        workstation-app="ALL"
        leaf="di"
    />
</div>

@include('common.navigations.footer')
