@use(App\Enums\Role)
@use(App\Support\Organization)

<p>A read only summary for sharing inside {{ Organization::name() ?? 'the organization' }}. It lists only the items an Admin has published, with only the fields an Admin has chosen. Anyone here needs a login.</p>
<ul>
<li><strong>PQ hybrid key exchange:</strong> Yes means a post-quantum key exchange is already offered.</li>
<li><strong>Priority:</strong> how urgently it needs work.</li>
<li><strong>Remediation status:</strong> how far along the fix is.</li>
</ul>
<p>Search, sort, or select an item for its details.</p>
@if (auth()->user()->role === Role::Admin)
<p>Publish items from their pages or from <a href="{{ route('items') }}">Items</a>. Choose the fields in <a href="{{ route('settings') }}">Settings</a>.</p>
@endif
