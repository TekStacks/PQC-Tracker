@use(App\Enums\Role)

<p>One person and what they are kept informed about.</p>
<ul>
<li>Assigning a vendor also covers that vendor's items.</li>
<li><strong>Monthly digest:</strong> a summary of the past month's changes and what is coming up. None is sent when there is nothing to say.</li>
</ul>
@if (in_array(auth()->user()->role, [Role::Admin, Role::Editor], true))
<p>Use Preview digest to see what they would get. Assign or remove items and vendors here. <strong>Deactivate</strong> stops their email and keeps their assignments.</p>
<p>If they unsubscribed, only the digest stopped. Alerts still reach them.</p>
@endif
