@use(App\Enums\Role)

<p>The inventory: one row for each certificate or use of encryption. Select a row to see its details.</p>
<ul>
<li>Search by system, host or certificate name. Filters narrow the list, and column headings sort it.</li>
<li><strong>PQ hybrid:</strong> Yes means it already offers post-quantum key exchange.</li>
<li><strong>Days to expiry:</strong> days left on the certificate. A red negative number means it has expired.</li>
<li><strong>Export CSV</strong> downloads the list for a spreadsheet.</li>
</ul>
@if (in_array(auth()->user()->role, [Role::Admin, Role::Editor], true))
<p>Add one with <a href="{{ route('items.create') }}">New item</a>, or many with <a href="{{ route('items.import') }}">Import</a>. Tick rows to set priority, status, target date or stakeholders on all of them, or to retire them.</p>
@endif
@if (auth()->user()->role === Role::Admin)
<p>Ticked rows can also be published or unpublished.</p>
@endif
