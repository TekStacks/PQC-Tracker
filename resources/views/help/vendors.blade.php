@use(App\Enums\Role)

<p>The companies whose systems we depend on. Their readiness is part of ours.</p>
<ul>
<li><strong>Role:</strong> what the vendor does for us, such as core, card or digital banking.</li>
<li><strong>Active items:</strong> how many inventory entries are tied to them.</li>
<li><strong>Check this vendor:</strong> the name was created automatically by an import or a scan review. Confirm it is right and not a duplicate.</li>
</ul>
<p>Select a vendor for its questionnaires, contacts and items. You can export vendors and questionnaires to CSV.</p>
@if (in_array(auth()->user()->role, [Role::Admin, Role::Editor], true))
<p>Add one with <a href="{{ route('vendors.create') }}">New vendor</a>.</p>
@endif
