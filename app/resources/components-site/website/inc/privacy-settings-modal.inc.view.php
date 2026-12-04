<x-webkernel-platform::modal
    id="nm-privacy-settings-modal"
    heading="Privacy and accessibility settings"
    description="Manage browser storage and how this site appears on your device."
    icon="heroicon-o-adjustments-horizontal"
    width="lg"
    :close-button="true"
    :close-by-escaping="true"
>
    @include('global::website.inc.privacy-settings.inc', ['surface' => 'modal'])
</x-webkernel-platform::modal>
