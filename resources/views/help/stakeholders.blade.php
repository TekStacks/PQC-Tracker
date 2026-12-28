@use(App\Enums\Role)

<p>People who get email about items and vendors. They do not need a login.</p>
<ul>
<li>They get alerts about expiring certificates, target dates and questionnaires for what they are assigned to, and a monthly digest of changes.</li>
<li><strong>Items and Vendors:</strong> how many each person is assigned to.</li>
<li>The Owner field on an item is only a note. Email goes to stakeholders.</li>
</ul>
@if (in_array(auth()->user()->role, [Role::Admin, Role::Editor], true))
<p>Add people at the bottom of the page. Select a name to assign items and vendors.</p>
@endif
