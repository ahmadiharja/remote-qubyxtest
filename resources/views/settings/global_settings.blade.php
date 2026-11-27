@include('common.navigations.header')

<div class="client-preferences-page settings-refinement flex flex-col gap-4 pb-8">
    <x-workstation-settings-editor
        title="Client Preferences"
        description="Choose facilities, workgroups, or workstations to configure client preferences in bulk."
        :multiple="true"
        workstation-app="ALL"
        leaf="di"
        :tree-data="$treeData ?? []"
        :option-catalog="$optionCatalog ?? []"
    />
</div>

@include('common.navigations.footer')
